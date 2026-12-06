<?php

namespace Syntadox\Docs\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Syntadox\Docs\Models\DocArea;
use Syntadox\Docs\Models\DocAreaProduct;
use Syntadox\Docs\Models\DocPage;
use Syntadox\Docs\Models\DocProduct;
use Syntadox\Docs\Models\DocVersion;
use Syntadox\Docs\Services\DocumentationAccess;
use Syntadox\Docs\Services\DocumentationAuth;
use Syntadox\Docs\Services\DocumentationTranslationResolver;
use Syntadox\Docs\Services\DocumentationTree;
use Syntadox\Docs\Services\DocumentRenderer;

class DocumentationController extends Controller
{
    public function index(Request $request, DocumentationAccess $access)
    {
        $locale = $this->preferredContentLocale();

        foreach ($access->areas() as $area) {
            $product = $access->productsForArea($area)->first();

            if ($product) {
                return redirect()->route('syntadox.area', [$area->slug, $locale]);
            }
        }

        return response()->view('syntadox::empty', status: 404);
    }

    public function area(Request $request, string $area, string $locale, DocumentationAccess $access)
    {
        $this->assertLocale($locale);
        $areaModel = $this->resolveArea($request, $area, $access);
        $product = $access->productsForArea($areaModel)->firstOrFail();

        return redirect()->route('syntadox.product', [
            $areaModel->slug, $product->slug, $locale,
        ]);
    }

    public function product(
        Request $request,
        string $area,
        string $product,
        string $locale,
        DocumentationAccess $access,
    ): RedirectResponse {
        [$areaModel, $productModel, $areaProduct] =
            $this->resolveAreaProduct($request, $area, $product, $access);

        if (! $this->isConfiguredLocale($locale)) {
            return $this->redirectToCanonicalPage(
                $request,
                $areaModel,
                $productModel,
                $areaProduct,
                $locale,
                null,
                $access,
            );
        }

        $version = $this->currentPublicVersion($areaProduct);

        return redirect()->route('syntadox.version', [
            $areaModel->slug, $productModel->slug, $version->slug, $locale,
        ]);
    }

    public function version(
        Request $request,
        string $area,
        string $product,
        string $version,
        string $locale,
        DocumentationAccess $access,
    ): RedirectResponse {
        [$areaModel, $productModel, $areaProduct] =
            $this->resolveAreaProduct($request, $area, $product, $access);

        if (! $this->isConfiguredLocale($locale)) {
            return $this->redirectToCanonicalPage(
                $request,
                $areaModel,
                $productModel,
                $areaProduct,
                $locale,
                $version,
                $access,
            );
        }

        $draftView = $request->boolean('draft');

        $versionModel = $this->resolveVersion(
            $areaProduct,
            $version,
            $draftView,
            $request,
            $access
        );

        $page = DocPage::query()
            ->where('version_id', $versionModel->id)
            ->where('is_listed', true)
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->first()
            ?? DocPage::query()
                ->where('version_id', $versionModel->id)
                ->where('is_listed', true)
                ->orderBy('sort_order')
                ->firstOrFail();

        return redirect()->route('syntadox.show', [
            $areaModel->slug,
            $productModel->slug,
            $versionModel->slug,
            $locale,
            $page->key,
            ...($draftView ? ['draft' => 1] : []),
        ]);
    }

    public function show(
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
    ) {
        $this->assertLocale($locale);
        [$areaModel, $productModel, $areaProduct] =
            $this->resolveAreaProduct($request, $area, $product, $access);

        $draftView = $request->boolean('draft');

        $versionModel = $this->resolveVersion(
            $areaProduct,
            $version,
            $draftView,
            $request,
            $access
        );

        $pageModel = DocPage::query()
            ->where('version_id', $versionModel->id)
            ->where('key', $page)
            ->with('translations')
            ->firstOrFail();

        $isDraftPage = false;

        if ($draftView) {
            $resolvedDraft =
                $resolver->resolveForDraftView(
                    $pageModel,
                    $locale
                );

            abort_unless($resolvedDraft, 404);

            $translation = $resolvedDraft['translation'];
            $isDraftPage = $resolvedDraft['is_draft'];
            $isFallback = $resolvedDraft['is_fallback'];
        } else {
            $translation = $resolver->resolve(
                $pageModel,
                $locale
            );
            abort_unless($translation, 404);

            $isFallback =
                $resolver->isFallback(
                    $translation,
                    $locale
                );
        }

        $rendered = $renderer->render(
            $translation->content
        );

        $navigation = $tree->forVersion(
            $versionModel,
            $locale,
            false,
            $draftView
        );

        [$previousPage, $nextPage] = $this->adjacentPages(
            $navigation,
            $pageModel
        );

        return view('syntadox::show', [
            'area' => $areaModel,
            'product' => $productModel,
            'version' => $versionModel,
            'page' => $pageModel,
            'locale' => $locale,
            'translation' => $translation,
            'isFallback' => $isFallback,
            'isDraftView' => $draftView,
            'isDraftPage' => $isDraftPage,
            'navigation' => $navigation,
            'previousPage' => $previousPage,
            'nextPage' => $nextPage,
            'documentHtml' => $rendered->html,
            'toc' => $rendered->toc,
            'areas' => $access->areas(),
            'products' => $access->productsForArea($areaModel),
            'versions' => $draftView
                ? $areaProduct->versions()
                    ->orderByDesc('is_current')
                    ->orderByDesc('id')
                    ->get()
                    ->filter(
                        fn (DocVersion $candidate) => $access->canViewDraftVersion(
                            $request->user(),
                            $candidate
                        )
                    )
                    ->values()
                : $areaProduct->versions()
                    ->where('is_public', true)
                    ->orderByDesc('is_current')
                    ->orderByDesc('id')
                    ->get(),
            'versionHasDrafts' => $access->versionHasDrafts($versionModel),
            'canViewDraftVersion' => $access->canViewDraftVersion(
                $request->user(),
                $versionModel
            ),
            'canEdit' => $access->canEdit($request->user()),
            'canManageUsers' => app(DocumentationAuth::class)->managesUsers(),
        ]);
    }

    private function adjacentPages(
        $navigation,
        DocPage $currentPage,
    ): array {
        $flat = collect();

        $walk = function ($items) use (&$walk, $flat): void {
            foreach ($items as $item) {
                $flat->push($item);

                if ($item['children']->isNotEmpty()) {
                    $walk($item['children']);
                }
            }
        };

        $walk($navigation);

        $index = $flat->search(
            fn (array $item) => $item['page']->id === $currentPage->id
        );

        if ($index === false) {
            return [null, null];
        }

        return [
            $index > 0 ? $flat->get($index - 1) : null,
            $index < $flat->count() - 1
                ? $flat->get($index + 1)
                : null,
        ];
    }

    private function assertLocale(string $locale): void
    {
        abort_unless($this->isConfiguredLocale($locale), 404);
    }

    private function isConfiguredLocale(string $value): bool
    {
        return array_key_exists($value, config('syntadox.locales', []));
    }

    private function preferredContentLocale(): string
    {
        $locales = config('syntadox.locales', []);

        foreach ([
            app()->getLocale(),
            config('syntadox.default_locale'),
            config('syntadox.fallback_locale'),
        ] as $candidate) {
            if (is_string($candidate) && $candidate !== '' && array_key_exists($candidate, $locales)) {
                return $candidate;
            }
        }

        $first = array_key_first($locales);

        return is_string($first) ? $first : 'en';
    }

    private function currentPublicVersion(DocAreaProduct $areaProduct): DocVersion
    {
        return $areaProduct->versions()
            ->where('is_public', true)
            ->orderByDesc('is_current')
            ->orderByDesc('id')
            ->firstOrFail();
    }

    private function redirectToCanonicalPage(
        Request $request,
        DocArea $area,
        DocProduct $product,
        DocAreaProduct $areaProduct,
        string $pageKey,
        ?string $versionSlug,
        DocumentationAccess $access,
    ): RedirectResponse {
        $draftView = $request->boolean('draft');

        $versionModel = $versionSlug === null
            ? $this->currentPublicVersion($areaProduct)
            : $this->resolveVersion(
                $areaProduct,
                $versionSlug,
                $draftView,
                $request,
                $access,
            );

        abort_unless(
            DocPage::query()
                ->where('version_id', $versionModel->id)
                ->where('key', $pageKey)
                ->exists(),
            404
        );

        return redirect()->route('syntadox.show', [
            $area->slug,
            $product->slug,
            $versionModel->slug,
            $this->preferredContentLocale(),
            $pageKey,
            ...($draftView ? ['draft' => 1] : []),
        ]);
    }

    private function resolveArea(Request $request, string $area, DocumentationAccess $access): DocArea
    {
        return DocArea::query()
            ->where('slug', $area)
            ->firstOrFail();
    }

    private function resolveAreaProduct(
        Request $request,
        string $area,
        string $product,
        DocumentationAccess $access,
    ): array {
        $areaModel = $this->resolveArea($request, $area, $access);
        $productModel = DocProduct::query()->where('slug', $product)->firstOrFail();

        $areaProduct = DocAreaProduct::query()
            ->where('area_id', $areaModel->id)
            ->where('product_id', $productModel->id)
            ->firstOrFail();

        return [$areaModel, $productModel, $areaProduct];
    }

    private function resolveVersion(
        DocAreaProduct $areaProduct,
        string $version,
        bool $draftView = false,
        ?Request $request = null,
        ?DocumentationAccess $access = null,
    ): DocVersion {
        $versionModel = DocVersion::query()
            ->where('area_product_id', $areaProduct->id)
            ->where('slug', $version)
            ->firstOrFail();

        if ($draftView) {
            abort_unless(
                $request
                && $access
                && $access->canViewDraftVersion(
                    $request->user(),
                    $versionModel
                ),
                403
            );

            return $versionModel;
        }

        abort_unless($versionModel->is_public, 404);

        return $versionModel;
    }
}
