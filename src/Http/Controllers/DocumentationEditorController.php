<?php

namespace Syntadox\Docs\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Syntadox\Docs\Models\DocArea;
use Syntadox\Docs\Models\DocAreaProduct;
use Syntadox\Docs\Models\DocPage;
use Syntadox\Docs\Models\DocPageLog;
use Syntadox\Docs\Models\DocPageTranslation;
use Syntadox\Docs\Models\DocProduct;
use Syntadox\Docs\Models\DocVersion;
use Syntadox\Docs\Services\DocumentationAccess;
use Syntadox\Docs\Services\DocumentationAuditLogger;
use Syntadox\Docs\Services\DocumentationAuth;
use Syntadox\Docs\Services\DocumentationImages;
use Syntadox\Docs\Services\DocumentationSearch;
use Syntadox\Docs\Services\DocumentationTranslationResolver;
use Syntadox\Docs\Services\DocumentationTree;
use Syntadox\Docs\Services\DocumentationVersionCopier;
use Syntadox\Docs\Services\DocumentRenderer;

class DocumentationEditorController extends Controller
{
    public function __construct(
        private readonly DocumentationImages $images,
        private readonly DocumentationVersionCopier $versionCopier,
        private readonly DocumentationSearch $search,
    ) {}

    public function index(Request $request, DocumentationAccess $access): RedirectResponse|View
    {
        $this->authorizeEditor($request, $access);

        $locale = config('syntadox.default_locale', 'en');

        foreach ($access->areas() as $area) {
            foreach ($access->productsForArea($area) as $product) {
                $areaProduct = $this->areaProduct($area, $product);

                $version = $areaProduct->versions()
                    ->orderByDesc('is_current')
                    ->orderByDesc('id')
                    ->first();

                $page = $version?->pages()
                    ->whereNull('parent_id')
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->first();

                if ($version && $page) {
                    return redirect()->route('syntadox.editor.edit', [
                        $area->slug,
                        $product->slug,
                        $version->slug,
                        $locale,
                        $page->key,
                    ]);
                }
            }
        }

        return view('syntadox::editor.start', [
            'locale' => $locale,
            'canEdit' => $access->canEdit($request->user()),
            'canManageUsers' => app(DocumentationAuth::class)->managesUsers(),
            'openDialog' => $this->openEditorDialog(),
        ]);
    }

    public function updateViewMode(
        Request $request,
        DocumentationAccess $access,
    ): JsonResponse {
        $this->authorizeEditor($request, $access);

        $validated = $request->validate([
            'mode' => ['required', 'string', 'in:editor,split,preview'],
        ]);

        $request->session()->put(
            config('syntadox.editor.view_session_key', 'syntadox.editor.view_mode'),
            $validated['mode']
        );

        return response()->json([
            'mode' => $validated['mode'],
        ]);
    }

    public function edit(
        Request $request,
        string $area,
        string $product,
        string $version,
        string $locale,
        string $page,
        DocumentationAccess $access,
        DocumentationTranslationResolver $resolver,
        DocumentationTree $tree,
    ): View {
        $this->authorizeEditor($request, $access);
        $this->assertLocale($locale);

        [$areaModel, $productModel, $areaProduct, $versionModel, $pageModel] =
            $this->resolveContext(
                $request,
                $area,
                $product,
                $version,
                $page,
                $access
            );

        $translation = $pageModel->translations->firstWhere('locale', $locale);
        $fallback = $translation ? null : $resolver->resolve($pageModel, $locale);

        $defaultEditorViewMode =
            config('syntadox.preview.mode', 'split') === 'split'
            && (bool) config('syntadox.preview.split.open_side_by_side', true)
                ? 'split'
                : 'editor';

        $editorViewMode = $request->session()->get(
            config('syntadox.editor.view_session_key', 'syntadox.editor.view_mode'),
            $defaultEditorViewMode
        );

        if (! in_array($editorViewMode, ['editor', 'split', 'preview'], true)) {
            $editorViewMode = $defaultEditorViewMode;
        }

        if (config('syntadox.preview.mode', 'split') !== 'split') {
            $editorViewMode = 'editor';
        }

        $editorHistory = collect();

        if (config('syntadox.logging.level', 'actions') !== 'off' && $translation) {
            $editorHistory = $translation->logs()
                ->limit(max(
                    1,
                    (int) config('syntadox.logging.editor_history_limit', 12)
                ))
                ->get();
        }

        $editorState = 'published';

        if ($translation) {
            if ($translation->content === null) {
                $editorState = 'new_draft';
            } elseif (
                $translation->draft_content !== null
                || $translation->draft_title !== null
            ) {
                $editorState = 'continuing_draft';
            } else {
                $editorState = 'editing_published';
            }
        }

        return view('syntadox::editor.edit', [
            'area' => $areaModel,
            'product' => $productModel,
            'version' => $versionModel,
            'page' => $pageModel,
            'locale' => $locale,
            'translation' => $translation,
            'fallback' => $fallback,
            'navigation' => $tree->forVersion($versionModel, $locale, true),
            'pageOptions' => $this->pageOptions($versionModel, $locale, $resolver),
            'versions' => $areaProduct->versions()->orderByDesc('is_current')->orderByDesc('id')->get(),
            'previewMode' => config('syntadox.preview.mode', 'split'),
            'editorViewMode' => $editorViewMode,
            'previewToken' => Str::random(48),
            'editorState' => $editorState,
            'editorHistory' => $editorHistory,
            'lastEditorLog' => $editorHistory->first(),
            'versionHasDrafts' => $access->versionHasDrafts($versionModel),
            'canViewDraftVersion' => $access->canViewDraftVersion(
                $request->user(),
                $versionModel
            ),
            'canEdit' => $access->canEdit($request->user()),
            'canManageUsers' => app(DocumentationAuth::class)->managesUsers(),
            'access' => $access,
        ]);
    }

    public function update(
        Request $request,
        string $area,
        string $product,
        string $version,
        string $locale,
        string $page,
        DocumentationAccess $access,
        DocumentationAuditLogger $audit,
    ): RedirectResponse {
        $this->authorizeEditor($request, $access);
        $this->assertLocale($locale);

        [$areaModel, $productModel, , $versionModel, $pageModel] =
            $this->resolveContext(
                $request,
                $area,
                $product,
                $version,
                $page,
                $access
            );

        $translation = $pageModel->translations()
            ->where('locale', $locale)
            ->firstOrFail();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
        ]);

        $draftContent = $this->saveDraftImages(
            $request,
            $pageModel,
            $locale,
            $validated['content'] ?? ''
        );

        $draftTitle = $validated['title'];

        if (
            $translation->content !== null
            && $translation->title === $draftTitle
            && ($translation->content ?? '') === $draftContent
        ) {
            $this->deleteDraftImages($pageModel, $locale);

            $translation->update([
                'draft_title' => null,
                'draft_content' => null,
                'status' => 'published',
            ]);

            $audit->log(
                $request->user(),
                $translation,
                'draft_saved',
                ['result' => 'matches_published'],
                $draftTitle,
                $draftContent
            );

            return back()->with('docs_saved', true);
        }

        $translation->update([
            'draft_title' => $draftTitle,
            'draft_content' => $draftContent,
            'status' => 'draft',
        ]);

        $audit->log(
            $request->user(),
            $translation,
            'draft_saved',
            [],
            $draftTitle,
            $draftContent
        );

        return back()->with('docs_saved', true);
    }

    public function publish(
        Request $request,
        string $area,
        string $product,
        string $version,
        string $locale,
        string $page,
        DocumentationAccess $access,
        DocumentationAuditLogger $audit,
    ): RedirectResponse {
        $this->authorizeEditor($request, $access);
        $this->assertLocale($locale);

        [$areaModel, $productModel, , $versionModel, $pageModel] =
            $this->resolveContext(
                $request,
                $area,
                $product,
                $version,
                $page,
                $access
            );

        $translation = $pageModel->translations()
            ->where('locale', $locale)
            ->firstOrFail();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
        ]);

        /*
         * The form itself is the newest draft state. Save any current
         * temporary uploads into the persistent draft area first.
         */
        $draftContent = $this->saveDraftImages(
            $request,
            $pageModel,
            $locale,
            $validated['content'] ?? ''
        );

        $publishedContent = $this->publishDraftImages(
            $areaModel,
            $productModel,
            $versionModel,
            $pageModel,
            $locale,
            $draftContent
        );

        $translation->update([
            'title' => $validated['title'],
            'draft_title' => null,
            'content' => $publishedContent,
            'draft_content' => null,
            'status' => 'published',
        ]);

        $this->search->sync($translation);

        $audit->log(
            $request->user(),
            $translation,
            'published',
            [],
            $translation->title,
            $translation->content
        );

        $this->prunePublishedImages(
            $areaModel,
            $productModel,
            $versionModel,
            $pageModel,
            $publishedContent
        );

        $this->deleteDraftImages($pageModel, $locale);
        $this->deleteTemporaryImages($request, $pageModel, $locale);

        return back()->with('docs_published', true);
    }

    public function discardDraft(
        Request $request,
        string $area,
        string $product,
        string $version,
        string $locale,
        string $page,
        DocumentationAccess $access,
        DocumentationAuditLogger $audit,
    ): RedirectResponse {
        $this->authorizeEditor($request, $access);
        $this->assertLocale($locale);

        [, , , , $pageModel] =
            $this->resolveContext(
                $request,
                $area,
                $product,
                $version,
                $page,
                $access
            );

        $translation = $pageModel->translations()
            ->where('locale', $locale)
            ->firstOrFail();

        $this->deleteDraftImages($pageModel, $locale);
        $this->deleteTemporaryImages($request, $pageModel, $locale);

        /*
         * A translation that has never been published consists only of its
         * draft. Discarding that draft removes the translation completely.
         */
        if ($translation->content === null) {
            $audit->log(
                $request->user(),
                $translation,
                'draft_discarded',
                ['translation_deleted' => true],
                $translation->draft_title,
                $translation->draft_content
            );

            $translation->delete();

            return back()->with('docs_draft_discarded', true);
        }

        $discardedTitle = $translation->draft_title;
        $discardedContent = $translation->draft_content;

        $translation->update([
            'draft_title' => null,
            'draft_content' => null,
            'status' => 'published',
        ]);

        $audit->log(
            $request->user(),
            $translation,
            'draft_discarded',
            [],
            $discardedTitle,
            $discardedContent
        );

        return back()->with('docs_draft_discarded', true);
    }

    public function createTranslation(
        Request $request,
        string $area,
        string $product,
        string $version,
        string $locale,
        string $page,
        DocumentationAccess $access,
        DocumentationTranslationResolver $resolver,
    ): RedirectResponse {
        $this->authorizeEditor($request, $access);
        $this->assertLocale($locale);

        [, , , , $pageModel] =
            $this->resolveContext($request, $area, $product, $version, $page, $access);

        if ($pageModel->translations()->where('locale', $locale)->exists()) {
            return back();
        }

        $fallback = $resolver->resolve($pageModel, $locale);

        DocPageTranslation::create([
            'page_id' => $pageModel->id,
            'locale' => $locale,
            'title' => $fallback?->title ?? $pageModel->key,
            'draft_title' => $fallback?->title ?? $pageModel->key,
            'content' => null,
            'draft_content' => $fallback?->content ?? '',
            'status' => 'draft',
        ]);

        return back()->with('docs_translation_created', true);
    }

    public function storeProject(
        Request $request,
        DocumentationAccess $access,
    ): RedirectResponse {
        $this->authorizeEditor($request, $access);

        abort_if(
            DocAreaProduct::query()->exists(),
            403,
            'Syntadox hosts a single documentation project.'
        );

        $locale = (string) $request->input('locale', config('syntadox.default_locale', 'en'));
        $this->assertLocale($locale);

        $validated = $request->validate([
            'product_name' => ['required', 'string', 'max:255'],
            'product_slug' => ['nullable', 'string', 'max:255', 'alpha_dash', 'unique:doc_products,slug'],
            'version_name' => ['required', 'string', 'max:255'],
            'version_slug' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9._-]+$/'],
            'page_title' => ['required', 'string', 'max:255'],
        ]);

        [$area, $product, $version, $page] = DB::transaction(function () use ($validated, $locale): array {
            $area = $this->documentationArea();

            [$product, $version, $page] = $this->createProductWithStarterPage($area, $locale, [
                'name' => $validated['product_name'],
                'slug' => $validated['product_slug'] ?? null,
                'version_name' => $validated['version_name'],
                'version_slug' => $validated['version_slug'] ?? null,
                'page_title' => $validated['page_title'],
            ]);

            return [$area, $product, $version, $page];
        });

        return redirect()->route('syntadox.editor.edit', [
            $area->slug,
            $product->slug,
            $version->slug,
            $locale,
            $page->key,
        ])->with('docs_page_saved', __('syntadox::ui.flash.project_created'));
    }

    public function destroyProject(
        Request $request,
        string $area,
        string $locale,
        DocumentationAccess $access,
    ): RedirectResponse {
        $this->authorizeEditor($request, $access);
        $this->assertLocale($locale);

        $areaModel = DocArea::query()
            ->where('slug', $area)
            ->firstOrFail();

        $this->deleteArea($areaModel);

        return $this->redirectAfterStructureDeletion(
            $request,
            $access,
            __('syntadox::ui.flash.project_deleted'),
        );
    }

    /**
     * The single area that holds the documentation project, created from
     * config on first use.
     */
    private function documentationArea(): DocArea
    {
        $slug = Str::slug((string) config('syntadox.area.slug', 'public')) ?: 'public';

        return DocArea::query()->firstOrCreate(
            ['slug' => $slug],
            [
                'name' => (string) config('syntadox.area.name', 'Documentation'),
                'sort_order' => 1,
            ],
        );
    }

    public function storeVersion(
        Request $request,
        string $area,
        string $product,
        string $locale,
        DocumentationAccess $access,
    ): RedirectResponse {
        $this->authorizeEditor($request, $access);
        $this->assertLocale($locale);

        $areaModel = DocArea::query()
            ->where('slug', $area)
            ->firstOrFail();

        $productModel = DocProduct::query()
            ->where('slug', $product)
            ->firstOrFail();

        $areaProduct = $this->areaProduct($areaModel, $productModel);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9._-]+$/'],
            'copy_from_version_id' => ['nullable', 'integer'],
            'open_page_key' => ['nullable', 'string', 'max:255'],
            'page_title' => ['required_without:copy_from_version_id', 'nullable', 'string', 'max:255'],
            'is_current' => ['nullable', 'boolean'],
            'is_public' => ['nullable', 'boolean'],
        ]);

        $versionSlug = ($validated['slug'] ?? null) ?: $this->makeVersionSlug($validated['name']);

        abort_if($versionSlug === '', 422, 'A valid version slug could not be generated.');

        abort_if(
            $areaProduct->versions()->where('slug', $versionSlug)->exists(),
            422,
            'This version slug already exists for the selected product.'
        );

        $source = null;
        $copyFromId = $validated['copy_from_version_id'] ?? null;

        if (filled($copyFromId)) {
            $source = $areaProduct->versions()
                ->where('id', $copyFromId)
                ->first();

            abort_unless($source, 422, 'The selected version cannot be copied.');
        }

        [$version, $page] = DB::transaction(function () use (
            $areaProduct,
            $locale,
            $validated,
            $versionSlug,
            $source,
        ): array {
            $isCurrent = (bool) ($validated['is_current'] ?? false);

            if ($isCurrent) {
                $areaProduct->versions()->update(['is_current' => false]);
            }

            $version = DocVersion::create([
                'area_product_id' => $areaProduct->id,
                'name' => $validated['name'],
                'slug' => $versionSlug,
                'is_current' => $isCurrent,
                'is_public' => (bool) ($validated['is_public'] ?? false),
            ]);

            if ($source) {
                $page = $this->versionCopier->copyPages($source, $version);
                $preferredKey = $validated['open_page_key'] ?? null;

                if (filled($preferredKey)) {
                    $preferred = $version->pages()
                        ->where('key', $preferredKey)
                        ->first();

                    if ($preferred) {
                        $page = $preferred;
                    }
                }

                return [$version, $page];
            }

            $pageTitle = $validated['page_title'] ?? __('syntadox::ui.default_page_title');

            $page = DocPage::create([
                'version_id' => $version->id,
                'parent_id' => null,
                'key' => $this->uniquePageKey($version, $pageTitle),
                'sort_order' => 1,
            ]);

            DocPageTranslation::create([
                'page_id' => $page->id,
                'locale' => $locale,
                'title' => $pageTitle,
                'draft_title' => $pageTitle,
                'content' => null,
                'draft_content' => '',
                'status' => 'draft',
            ]);

            return [$version, $page];
        });

        if ($version->is_current) {
            $this->search->syncVersion($version);
        }

        return redirect()->route('syntadox.editor.edit', [
            $areaModel->slug,
            $productModel->slug,
            $version->slug,
            $locale,
            $page->key,
        ])->with(
            'docs_page_saved',
            $source
                ? __('syntadox::ui.flash.version_copied', ['name' => $source->name])
                : __('syntadox::ui.flash.version_created')
        );
    }

    public function updateProduct(
        Request $request,
        string $area,
        string $product,
        string $locale,
        DocumentationAccess $access,
    ): RedirectResponse {
        $this->authorizeEditor($request, $access);
        $this->assertLocale($locale);

        $areaModel = DocArea::query()
            ->where('slug', $area)
            ->firstOrFail();

        $productModel = DocProduct::query()
            ->where('slug', $product)
            ->firstOrFail();

        $areaProduct = $this->areaProduct($areaModel, $productModel);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash'],
        ]);

        abort_if(
            DocProduct::query()
                ->where('slug', $validated['slug'])
                ->where('id', '!=', $productModel->id)
                ->exists(),
            422,
            'This product slug already exists.'
        );

        $productModel->update($validated);

        $version = $areaProduct->versions()
            ->orderByDesc('is_current')
            ->orderByDesc('id')
            ->firstOrFail();

        $page = $version->pages()
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->firstOrFail();

        return redirect()->route('syntadox.editor.edit', [
            $areaModel->slug,
            $productModel->fresh()->slug,
            $version->slug,
            $locale,
            $page->key,
        ])->with('docs_page_saved', __('syntadox::ui.flash.product_updated'));
    }

    public function updateVersion(
        Request $request,
        string $area,
        string $product,
        string $version,
        string $locale,
        DocumentationAccess $access,
    ): RedirectResponse {
        $this->authorizeEditor($request, $access);
        $this->assertLocale($locale);

        [$areaModel, $productModel, $areaProduct, $versionModel] =
            $this->resolveVersionContext($request, $area, $product, $version, $access);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9._-]+$/'],
            'is_current' => ['nullable', 'boolean'],
            'is_public' => ['nullable', 'boolean'],
        ]);

        abort_if(
            $areaProduct->versions()
                ->where('slug', $validated['slug'])
                ->where('id', '!=', $versionModel->id)
                ->exists(),
            422,
            'This version slug already exists for the selected product.'
        );

        $wasCurrent = $versionModel->is_current;
        $previousSlug = $versionModel->slug;
        $previousName = $versionModel->name;
        $isCurrent = (bool) ($validated['is_current'] ?? false);

        DB::transaction(function () use ($areaProduct, $versionModel, $validated, $isCurrent): void {
            if ($isCurrent) {
                $areaProduct->versions()
                    ->where('id', '!=', $versionModel->id)
                    ->update(['is_current' => false]);
            }

            $versionModel->update([
                'name' => $validated['name'],
                'slug' => $validated['slug'],
                'is_current' => $isCurrent,
                'is_public' => (bool) ($validated['is_public'] ?? false),
            ]);
        });

        $versionModel->refresh();

        if (
            $versionModel->is_current
            && (
                ! $wasCurrent
                || $previousSlug !== $versionModel->slug
                || $previousName !== $versionModel->name
            )
        ) {
            $this->search->syncVersion($versionModel);
        }

        $page = $versionModel->pages()
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->firstOrFail();

        return redirect()->route('syntadox.editor.edit', [
            $areaModel->slug,
            $productModel->slug,
            $versionModel->fresh()->slug,
            $locale,
            $page->key,
        ])->with('docs_page_saved', __('syntadox::ui.flash.version_updated'));
    }

    public function updatePageKey(
        Request $request,
        string $area,
        string $product,
        string $version,
        string $locale,
        string $page,
        DocumentationAccess $access,
    ): RedirectResponse {
        $this->authorizeEditor($request, $access);
        $this->assertLocale($locale);

        [$areaModel, $productModel, , $versionModel, $pageModel] =
            $this->resolveContext($request, $area, $product, $version, $page, $access);

        $validated = $request->validate([
            'key' => ['required', 'string', 'max:255', 'alpha_dash'],
        ]);

        abort_if(
            $versionModel->pages()
                ->where('key', $validated['key'])
                ->where('id', '!=', $pageModel->id)
                ->exists(),
            422,
            'This page key already exists in the selected version.'
        );

        $pageModel->update([
            'key' => $validated['key'],
        ]);

        return redirect()->route('syntadox.editor.edit', [
            $areaModel->slug,
            $productModel->slug,
            $versionModel->slug,
            $locale,
            $pageModel->fresh()->key,
        ])->with('docs_page_saved', __('syntadox::ui.flash.page_key_updated'));
    }

    public function storePage(
        Request $request,
        string $area,
        string $product,
        string $version,
        string $locale,
        DocumentationAccess $access,
    ): RedirectResponse {
        $this->authorizeEditor($request, $access);
        $this->assertLocale($locale);

        [$areaModel, $productModel, , $versionModel] =
            $this->resolveVersionContext($request, $area, $product, $version, $access);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer'],
            'position' => ['nullable', 'integer', 'min:1'],
        ]);

        $parentId = $validated['parent_id'] ?? null;

        if ($parentId !== null) {
            $parent = DocPage::query()
                ->where('version_id', $versionModel->id)
                ->findOrFail($parentId);

            $parentId = $parent->id;
        }

        $key = $this->uniquePageKey($versionModel, $validated['title']);
        $position = isset($validated['position']) && $validated['position'] !== null
            ? (int) $validated['position']
            : PHP_INT_MAX;

        $page = DB::transaction(function () use (
            $versionModel,
            $parentId,
            $key,
            $locale,
            $validated,
            $position,
        ): DocPage {
            $page = DocPage::create([
                'version_id' => $versionModel->id,
                'parent_id' => $parentId,
                'key' => $key,
                'sort_order' => 0,
            ]);

            DocPageTranslation::create([
                'page_id' => $page->id,
                'locale' => $locale,
                'title' => $validated['title'],
                'draft_title' => $validated['title'],
                'content' => null,
                'draft_content' => '',
                'status' => 'draft',
            ]);

            $this->placePage($page, $parentId, $position);

            return $page;
        });

        return redirect()->route('syntadox.editor.edit', [
            $areaModel->slug,
            $productModel->slug,
            $versionModel->slug,
            $locale,
            $page->key,
        ])->with('docs_page_saved', __('syntadox::ui.flash.page_created'));
    }

    public function updatePageStructure(
        Request $request,
        string $area,
        string $product,
        string $version,
        string $locale,
        string $page,
        DocumentationAccess $access,
    ): RedirectResponse {
        $this->authorizeEditor($request, $access);
        $this->assertLocale($locale);

        [, , , $versionModel, $pageModel] =
            $this->resolveContext($request, $area, $product, $version, $page, $access);

        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer'],
            'position' => ['required', 'integer', 'min:1'],
        ]);

        $parentId = $validated['parent_id'] ?? null;

        if ($parentId !== null) {
            $parent = DocPage::query()
                ->where('version_id', $versionModel->id)
                ->findOrFail($parentId);

            abort_if($parent->id === $pageModel->id, 422, 'A page cannot be its own parent.');
            abort_if(
                $this->isDescendantOf($parent, $pageModel),
                422,
                'A page cannot be moved below one of its descendants.'
            );

            $parentId = $parent->id;
        }

        DB::transaction(function () use ($pageModel, $parentId, $validated): void {
            $this->placePage($pageModel, $parentId, (int) $validated['position']);
        });

        return back()->with('docs_page_saved', __('syntadox::ui.flash.page_moved'));
    }

    public function updatePageListing(
        Request $request,
        string $area,
        string $product,
        string $version,
        string $locale,
        string $page,
        DocumentationAccess $access,
    ): RedirectResponse {
        $this->authorizeEditor($request, $access);
        $this->assertLocale($locale);

        [, , , , $pageModel] =
            $this->resolveContext($request, $area, $product, $version, $page, $access);

        $validated = $request->validate([
            'is_listed' => ['required', 'boolean'],
        ]);

        $pageModel->update([
            'is_listed' => (bool) $validated['is_listed'],
        ]);

        return back()->with(
            'docs_page_saved',
            $pageModel->is_listed
                ? __('syntadox::ui.flash.page_shown')
                : __('syntadox::ui.flash.page_hidden')
        );
    }

    public function destroyPage(
        Request $request,
        string $area,
        string $product,
        string $version,
        string $locale,
        string $page,
        DocumentationAccess $access,
    ): RedirectResponse {
        $this->authorizeEditor($request, $access);
        $this->assertLocale($locale);

        [$areaModel, $productModel, , $versionModel, $pageModel] =
            $this->resolveContext(
                $request,
                $area,
                $product,
                $version,
                $page,
                $access
            );

        if ($pageModel->children()->exists()) {
            return back()->withErrors([
                'page' => 'This page still has child pages. Move or delete them first.',
            ]);
        }

        if ($versionModel->pages()->count() <= 1) {
            return back()->withErrors([
                'page' => 'The last page of a version cannot be deleted.',
            ]);
        }

        /*
         * Assets are package-owned and scoped to this page, so delete them
         * before the database row disappears.
         */
        $this->deleteAllPageImages(
            $areaModel,
            $productModel,
            $versionModel,
            $pageModel
        );

        DB::transaction(function () use ($pageModel, $versionModel): void {
            $oldParentId = $pageModel->parent_id;

            DocPageLog::query()
                ->where('page_id', $pageModel->id)
                ->delete();

            $pageModel->delete();

            $this->normalizeSiblings(
                $versionModel,
                $oldParentId
            );
        });

        $nextPage = $versionModel->pages()
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first()
            ?? $versionModel->pages()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->firstOrFail();

        return redirect()->route('syntadox.editor.edit', [
            $areaModel->slug,
            $productModel->slug,
            $versionModel->slug,
            $locale,
            $nextPage->key,
        ])->with('docs_page_saved', __('syntadox::ui.flash.page_deleted'));
    }

    public function preview(
        Request $request,
        string $area,
        string $product,
        string $version,
        string $locale,
        string $page,
        DocumentationAccess $access,
        DocumentationTranslationResolver $resolver,
        DocumentationTree $tree,
        DocumentRenderer $renderer,
    ): View {
        $this->authorizeEditor($request, $access);
        $this->assertLocale($locale);

        [$areaModel, $productModel, , $versionModel, $pageModel] =
            $this->resolveContext($request, $area, $product, $version, $page, $access);

        $translation = $pageModel->translations->firstWhere('locale', $locale)
            ?? $resolver->resolve($pageModel, $locale);

        abort_unless($translation, 404);

        $content = $translation->draft_content ?? $translation->content;
        $rendered = $renderer->render($content);

        return view('syntadox::editor.preview', [
            'area' => $areaModel,
            'product' => $productModel,
            'version' => $versionModel,
            'page' => $pageModel,
            'locale' => $locale,
            'translation' => $translation,
            'isFallback' => $translation->locale !== $locale,
            'navigation' => $tree->forVersion($versionModel, $locale, true),
            'documentHtml' => $rendered->html,
            'toc' => $rendered->toc,
            'previewMode' => config('syntadox.preview.mode', 'split'),
            'previewToken' => (string) $request->query('preview_token', ''),
        ]);
    }

    public function uploadImage(
        Request $request,
        string $area,
        string $product,
        string $version,
        string $locale,
        string $page,
        DocumentationAccess $access,
    ): JsonResponse {
        $this->authorizeEditor($request, $access);
        $this->assertLocale($locale);

        [$areaModel, $productModel, , $versionModel, $pageModel] =
            $this->resolveContext(
                $request,
                $area,
                $product,
                $version,
                $page,
                $access
            );

        abort_unless(config('syntadox.images.enabled', true), 404);

        $allowedExtensions = array_values(
            array_filter(
                (array) config(
                    'syntadox.images.allowed_extensions',
                    ['jpg', 'jpeg', 'png', 'webp', 'gif']
                )
            )
        );

        $maxSizeKb = max(
            1,
            (int) config('syntadox.images.max_size_kb', 5120)
        );

        $validated = $request->validate([
            'image' => [
                'required',
                'file',
                'image',
                'max:'.$maxSizeKb,
                'mimes:'.implode(',', $allowedExtensions),
            ],
        ]);

        $file = $validated['image'];
        $extension = strtolower(
            $file->guessExtension()
                ?: $file->getClientOriginalExtension()
                ?: 'png'
        );

        $disk = (string) config('syntadox.images.disk', 'public');
        $basePath = trim(
            (string) config('syntadox.images.path', 'syntadox'),
            '/'
        );

        $path = $this->temporaryImagePath(
            $request,
            $pageModel,
            $locale
        );

        $filename = Str::uuid()->toString().'.'.$extension;

        $storedPath = Storage::disk($disk)->putFileAs(
            $path,
            $file,
            $filename
        );

        abort_unless($storedPath !== false, 500);

        return response()->json([
            'url' => $this->images->url($storedPath),
            'path' => $storedPath,
            'filename' => $file->getClientOriginalName(),
        ]);
    }

    public function discardTemporaryImages(
        Request $request,
        string $area,
        string $product,
        string $version,
        string $locale,
        string $page,
        DocumentationAccess $access,
    ): JsonResponse {
        $this->authorizeEditor($request, $access);
        $this->assertLocale($locale);

        [, , , , $pageModel] =
            $this->resolveContext(
                $request,
                $area,
                $product,
                $version,
                $page,
                $access
            );

        $this->deleteTemporaryImages($request, $pageModel, $locale);

        return response()->json(['ok' => true]);
    }

    public function renderPreview(
        Request $request,
        string $area,
        string $product,
        string $version,
        string $locale,
        string $page,
        DocumentationAccess $access,
        DocumentRenderer $renderer,
    ): JsonResponse {
        $this->authorizeEditor($request, $access);
        $this->assertLocale($locale);

        $this->resolveContext($request, $area, $product, $version, $page, $access);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
        ]);

        $rendered = $renderer->render($validated['content'] ?? '');

        return response()->json([
            'title' => $validated['title'],
            'html' => $rendered->html,
            'toc' => $rendered->toc,
        ]);
    }

    private function deleteArea(DocArea $area): void
    {
        $area->load([
            'areaProducts.product',
            'areaProducts.versions.pages',
        ]);

        foreach ($area->areaProducts as $areaProduct) {
            $this->deleteAreaProductImages($area, $areaProduct);
        }

        $this->deleteAreaImageRoot($area);

        DB::transaction(function () use ($area): void {
            foreach ($area->areaProducts as $areaProduct) {
                $this->deleteAreaProductRecords($areaProduct);
            }

            $area->delete();
        });
    }

    private function deleteAreaProductImages(DocArea $area, DocAreaProduct $areaProduct): void
    {
        $product = $areaProduct->product;

        if (! $product) {
            return;
        }

        foreach ($areaProduct->versions as $version) {
            foreach ($version->pages as $page) {
                $this->deleteAllPageImages($area, $product, $version, $page);
            }
        }
    }

    private function deleteAreaImageRoot(DocArea $area): void
    {
        if (! config('syntadox.images.enabled', true)) {
            return;
        }

        $this->images->deleteDirectoryAndPrune(
            $this->images->rootPath().'/'.Str::slug($area->slug),
            $this->images->rootPath(),
        );
    }

    private function deleteAreaProductRecords(DocAreaProduct $areaProduct): void
    {
        $product = $areaProduct->product;

        foreach ($areaProduct->versions as $version) {
            $pageIds = $version->pages->pluck('id');

            if ($pageIds->isNotEmpty()) {
                DocPageLog::query()->whereIn('page_id', $pageIds)->delete();
            }

            foreach ($version->pages as $page) {
                $page->delete();
            }

            $version->delete();
        }

        $areaProduct->delete();

        if ($product && ! $product->areaProducts()->exists()) {
            $product->delete();
        }
    }

    private function redirectAfterStructureDeletion(
        Request $request,
        DocumentationAccess $access,
        string $message,
    ): RedirectResponse {
        $locale = (string) config('syntadox.default_locale', 'en');

        foreach ($access->areas() as $area) {
            foreach ($access->productsForArea($area) as $product) {
                $version = $this->areaProduct($area, $product)
                    ->versions()
                    ->orderByDesc('is_current')
                    ->orderByDesc('id')
                    ->first();

                $page = $version?->pages()
                    ->whereNull('parent_id')
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->first();

                if ($version && $page) {
                    return redirect()->route('syntadox.editor.edit', [
                        $area->slug,
                        $product->slug,
                        $version->slug,
                        $locale,
                        $page->key,
                    ])->with('docs_page_saved', $message);
                }
            }
        }

        return redirect()
            ->route('syntadox.editor.index')
            ->with('docs_page_saved', $message);
    }

    private function temporaryImagePath(
        Request $request,
        DocPage $page,
        string $locale,
    ): string {
        $basePath = trim(
            (string) config('syntadox.images.path', 'syntadox'),
            '/'
        );

        $session = substr(
            hash('sha256', $request->session()->getId()),
            0,
            32
        );

        return implode('/', array_filter([
            $basePath,
            '_tmp',
            $session,
            (string) $page->id,
            Str::slug($locale),
        ]));
    }

    private function finalImagePath(
        DocArea $area,
        DocProduct $product,
        DocVersion $version,
        DocPage $page,
    ): string {
        $basePath = trim(
            (string) config('syntadox.images.path', 'syntadox'),
            '/'
        );

        return implode('/', array_filter([
            $basePath,
            Str::slug($area->slug),
            Str::slug($product->slug),
            Str::slug($version->slug),
            Str::slug($page->key),
        ]));
    }

    private function draftImagePath(
        DocPage $page,
        string $locale,
    ): string {
        $basePath = trim(
            (string) config('syntadox.images.path', 'syntadox'),
            '/'
        );

        return implode('/', array_filter([
            $basePath,
            '_drafts',
            (string) $page->id,
            Str::slug($locale),
        ]));
    }

    private function saveDraftImages(
        Request $request,
        DocPage $page,
        string $locale,
        string $content,
    ): string {
        if (! config('syntadox.images.enabled', true)) {
            return $content;
        }

        $disk = Storage::disk(
            (string) config('syntadox.images.disk', 'public')
        );

        $temporaryPath = $this->temporaryImagePath(
            $request,
            $page,
            $locale
        );
        $draftPath = $this->draftImagePath(
            $page,
            $locale
        );

        foreach ($this->images->files($temporaryPath) as $temporaryFile) {
            if (! $this->images->contentContainsFile($content, $temporaryFile)) {
                continue;
            }

            $draftFile = $draftPath.'/'.basename($temporaryFile);

            if (! $disk->copy($temporaryFile, $draftFile)) {
                throw new \RuntimeException(
                    'A documentation image could not be saved to the draft.'
                );
            }

            $content = $this->images->replaceFileUrl(
                $content,
                $temporaryFile,
                $draftFile
            );
        }

        $this->images->deleteDirectoryAndPrune(
            $temporaryPath,
            $this->images->rootPath().'/_tmp'
        );

        /*
         * A later Save may remove an image that belonged to an earlier saved
         * draft. Remove every draft asset no longer referenced by the current
         * draft Markdown.
         */
        foreach ($this->images->files($draftPath) as $draftFile) {
            if (! $this->images->contentContainsFile($content, $draftFile)) {
                $disk->delete($draftFile);
            }
        }

        $this->images->removeEmptyDirectories(
            $draftPath,
            $this->images->rootPath().'/_drafts'
        );

        return $this->images->rewriteLegacyUrls($content);
    }

    private function publishDraftImages(
        DocArea $area,
        DocProduct $product,
        DocVersion $version,
        DocPage $page,
        string $locale,
        string $content,
    ): string {
        if (! config('syntadox.images.enabled', true)) {
            return $content;
        }

        $disk = Storage::disk(
            (string) config('syntadox.images.disk', 'public')
        );

        $draftPath = $this->draftImagePath($page, $locale);
        $finalPath = $this->finalImagePath(
            $area,
            $product,
            $version,
            $page
        );

        foreach ($this->images->files($draftPath) as $draftFile) {
            if (! $this->images->contentContainsFile($content, $draftFile)) {
                continue;
            }

            $finalFile = $finalPath.'/'.basename($draftFile);

            if (! $disk->copy($draftFile, $finalFile)) {
                throw new \RuntimeException(
                    'A draft image could not be published.'
                );
            }

            $content = $this->images->replaceFileUrl(
                $content,
                $draftFile,
                $finalFile
            );
        }

        return $this->images->rewriteLegacyUrls($content);
    }

    private function prunePublishedImages(
        DocArea $area,
        DocProduct $product,
        DocVersion $version,
        DocPage $page,
        string $publishedContent,
    ): void {
        if (! config('syntadox.images.enabled', true)) {
            return;
        }

        $disk = Storage::disk(
            (string) config('syntadox.images.disk', 'public')
        );

        $finalPath = $this->finalImagePath(
            $area,
            $product,
            $version,
            $page
        );

        foreach ($this->images->files($finalPath) as $file) {
            if (! $this->images->contentContainsFile($publishedContent, $file)) {
                $disk->delete($file);
            }
        }

        /*
         * If publishing removed the final image from this page, also remove
         * the now-empty page/version/product directory chain. Keep the area
         * root itself (for example syntadox/public).
         */
        $this->images->removeEmptyDirectories(
            $finalPath,
            $this->images->rootPath().'/'.Str::slug($area->slug)
        );
    }

    private function deleteDraftImages(
        DocPage $page,
        string $locale,
    ): void {
        $this->images->deleteDirectoryAndPrune(
            $this->draftImagePath($page, $locale),
            $this->images->rootPath().'/_drafts'
        );
    }

    private function deleteTemporaryImages(
        Request $request,
        DocPage $page,
        string $locale,
    ): void {
        $this->images->deleteDirectoryAndPrune(
            $this->temporaryImagePath($request, $page, $locale),
            $this->images->rootPath().'/_tmp'
        );
    }

    private function deleteAllPageImages(
        DocArea $area,
        DocProduct $product,
        DocVersion $version,
        DocPage $page,
    ): void {
        if (! config('syntadox.images.enabled', true)) {
            return;
        }

        $basePath = trim(
            (string) config('syntadox.images.path', 'syntadox'),
            '/'
        );

        // Published images.
        $finalPath = $this->finalImagePath(
            $area,
            $product,
            $version,
            $page
        );

        $this->images->deleteDirectoryAndPrune(
            $finalPath,
            $basePath.'/'.Str::slug($area->slug)
        );

        $this->images->deleteDirectoryAndPrune(
            $basePath.'/_drafts/'.$page->id,
            $basePath.'/_drafts'
        );

        $temporaryRoot = $basePath.'/_tmp';

        foreach ($this->images->directories($temporaryRoot) as $sessionPath) {
            $this->images->deleteDirectoryAndPrune(
                $sessionPath.'/'.$page->id,
                $temporaryRoot
            );
        }
    }

    private function authorizeEditor(Request $request, DocumentationAccess $access): void
    {
        if (! $request->user()) {
            app(DocumentationAuth::class)->unauthenticated();
        }

        abort_unless($access->canEdit($request->user()), 403);
    }

    /**
     * @param  array{
     *     name: string,
     *     slug?: string|null,
     *     version_name: string,
     *     version_slug?: string|null,
     *     page_title: string
     * }  $validated
     * @return array{0: DocProduct, 1: DocVersion, 2: DocPage}
     */
    private function createProductWithStarterPage(
        DocArea $area,
        string $locale,
        array $validated,
    ): array {
        $productSlug = ($validated['slug'] ?? null) ?: Str::slug($validated['name']);
        abort_if($productSlug === '', 422, 'A valid product slug could not be generated.');
        abort_if(
            DocProduct::query()->where('slug', $productSlug)->exists(),
            422,
            'This product slug already exists.'
        );

        $versionSlug = ($validated['version_slug'] ?? null) ?: $this->makeVersionSlug($validated['version_name']);
        abort_if($versionSlug === '', 422, 'A valid version slug could not be generated.');

        $product = DocProduct::create([
            'name' => $validated['name'],
            'slug' => $productSlug,
        ]);

        $areaProduct = DocAreaProduct::create([
            'area_id' => $area->id,
            'product_id' => $product->id,
            'sort_order' => (int) DocAreaProduct::query()
                ->where('area_id', $area->id)
                ->max('sort_order') + 1,
        ]);

        $version = DocVersion::create([
            'area_product_id' => $areaProduct->id,
            'name' => $validated['version_name'],
            'slug' => $versionSlug,
            'is_current' => true,
            'is_public' => true,
        ]);

        $page = DocPage::create([
            'version_id' => $version->id,
            'parent_id' => null,
            'key' => $this->uniquePageKey($version, $validated['page_title']),
            'sort_order' => 1,
        ]);

        DocPageTranslation::create([
            'page_id' => $page->id,
            'locale' => $locale,
            'title' => $validated['page_title'],
            'draft_title' => $validated['page_title'],
            'content' => null,
            'draft_content' => '',
            'status' => 'draft',
        ]);

        return [$product, $version, $page];
    }

    private function openEditorDialog(): ?string
    {
        $dialog = old('_access_dialog');

        if (! is_string($dialog) || $dialog === '') {
            return null;
        }

        if (! preg_match('/^docs-new-project-dialog$/', $dialog)) {
            return null;
        }

        return $dialog;
    }

    private function assertLocale(string $locale): void
    {
        abort_unless(array_key_exists($locale, config('syntadox.locales', [])), 404);
    }

    private function resolveVersionContext(
        Request $request,
        string $area,
        string $product,
        string $version,
        DocumentationAccess $access,
    ): array {
        $areaModel = DocArea::query()
            ->where('slug', $area)
            ->firstOrFail();

        $productModel = DocProduct::query()->where('slug', $product)->firstOrFail();
        $areaProduct = $this->areaProduct($areaModel, $productModel);

        $versionModel = DocVersion::query()
            ->where('area_product_id', $areaProduct->id)
            ->where('slug', $version)
            ->firstOrFail();

        return [$areaModel, $productModel, $areaProduct, $versionModel];
    }

    private function resolveContext(
        Request $request,
        string $area,
        string $product,
        string $version,
        string $page,
        DocumentationAccess $access,
    ): array {
        [$areaModel, $productModel, $areaProduct, $versionModel] =
            $this->resolveVersionContext($request, $area, $product, $version, $access);

        $pageModel = DocPage::query()
            ->where('version_id', $versionModel->id)
            ->where('key', $page)
            ->with('translations')
            ->firstOrFail();

        return [$areaModel, $productModel, $areaProduct, $versionModel, $pageModel];
    }

    private function areaProduct(DocArea $area, DocProduct $product): DocAreaProduct
    {
        return DocAreaProduct::query()
            ->where('area_id', $area->id)
            ->where('product_id', $product->id)
            ->firstOrFail();
    }

    private function pageOptions(
        DocVersion $version,
        string $locale,
        DocumentationTranslationResolver $resolver,
    ): array {
        $pages = DocPage::query()
            ->where('version_id', $version->id)
            ->with('translations')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $result = [];

        $walk = function (?int $parentId, int $depth) use (&$walk, &$result, $pages, $locale, $resolver): void {
            foreach (
                $pages
                    ->where('parent_id', $parentId)
                    ->sortBy(fn (DocPage $item) => [$item->sort_order, $item->id]) as $item
            ) {
                $translation = $resolver->resolve($item, $locale);

                $result[] = [
                    'page' => $item,
                    'title' => $translation?->title ?? $item->key,
                    'depth' => $depth,
                ];

                $walk($item->id, $depth + 1);
            }
        };

        $walk(null, 0);

        return $result;
    }

    private function makeVersionSlug(string $name): string
    {
        $slug = strtolower(trim($name));
        $slug = preg_replace('/\s+/', '-', $slug) ?? '';
        $slug = preg_replace('/[^a-z0-9._-]+/', '', $slug) ?? '';

        return trim($slug, '-_');
    }

    private function uniquePageKey(DocVersion $version, string $title): string
    {
        $base = Str::slug($title) ?: 'page';
        $key = $base;
        $suffix = 2;

        while ($version->pages()->where('key', $key)->exists()) {
            $key = $base.'-'.$suffix++;
        }

        return $key;
    }

    private function placePage(DocPage $page, ?int $parentId, int $position): void
    {
        $version = $page->version()->firstOrFail();
        $oldParentId = $page->parent_id;

        $siblings = DocPage::query()
            ->where('version_id', $version->id)
            ->where('id', '!=', $page->id)
            ->where('parent_id', $parentId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->values();

        $index = max(0, min($position - 1, $siblings->count()));
        $siblings->splice($index, 0, [$page]);

        $page->parent_id = $parentId;
        $page->save();

        foreach ($siblings as $i => $sibling) {
            $sibling->update(['sort_order' => $i + 1]);
        }

        if ($oldParentId !== $parentId) {
            $this->normalizeSiblings($version, $oldParentId);
        }
    }

    private function normalizeSiblings(DocVersion $version, ?int $parentId): void
    {
        $siblings = DocPage::query()
            ->where('version_id', $version->id)
            ->where('parent_id', $parentId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        foreach ($siblings as $i => $sibling) {
            if ($sibling->sort_order !== $i + 1) {
                $sibling->update(['sort_order' => $i + 1]);
            }
        }
    }

    private function isDescendantOf(DocPage $candidate, DocPage $ancestor): bool
    {
        $current = $candidate;

        while ($current->parent_id !== null) {
            if ($current->parent_id === $ancestor->id) {
                return true;
            }

            $current = DocPage::query()->find($current->parent_id);

            if (! $current) {
                return false;
            }
        }

        return false;
    }
}
