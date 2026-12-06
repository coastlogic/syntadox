<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Syntadox\Docs\Contracts\DocumentationSearchDriver;
use Syntadox\Docs\Models\DocArea;
use Syntadox\Docs\Models\DocAreaProduct;
use Syntadox\Docs\Models\DocPage;
use Syntadox\Docs\Models\DocPageTranslation;
use Syntadox\Docs\Models\DocProduct;
use Syntadox\Docs\Models\DocVersion;
use Syntadox\Docs\Search\DocumentationSearchDocument;
use Syntadox\Docs\Search\DocumentationSearchQuery;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    FakeDocumentationSearchDriver::$queries = [];
    FakeDocumentationSearchDriver::$indexed = [];
    FakeDocumentationSearchDriver::$removed = [];
});

it('finds published pages with the default sql search driver', function () {
    [, $area, $product, $version, $page] = editorContext();

    $this->get(route('syntadox.search', [
        $area->slug,
        $version->slug,
        'en',
        'q' => 'Hello',
    ]))
        ->assertSuccessful()
        ->assertJsonPath('results.0.title', 'Intro')
        ->assertJsonPath('results.0.product', $product->name)
        ->assertJsonPath('results.0.url', route('syntadox.show', [
            $area->slug,
            $product->slug,
            $version->slug,
            'en',
            $page->key,
        ]));
});

it('keeps public search on the published snapshot when a draft is saved', function () {
    [$user, $area, , $version, $page] = editorContext();

    $this->actingAs($user)
        ->put(route('syntadox.editor.update', [
            $area->slug,
            'product',
            $version->slug,
            'en',
            $page->key,
        ]), [
            'title' => 'Intro',
            'content' => 'Unpublished pineapple draft',
        ])
        ->assertRedirect();

    $this->get(route('syntadox.search', [
        $area->slug,
        $version->slug,
        'en',
        'q' => 'Hello',
    ]))
        ->assertSuccessful()
        ->assertJsonPath('results.0.title', 'Intro');

    $this->get(route('syntadox.search', [
        $area->slug,
        $version->slug,
        'en',
        'q' => 'pineapple',
    ]))
        ->assertSuccessful()
        ->assertJsonPath('results', []);
});

it('updates public search when a page is published', function () {
    [$user, $area, , $version, $page] = editorContext();

    $this->actingAs($user)
        ->put(route('syntadox.editor.publish', [
            $area->slug,
            'product',
            $version->slug,
            'en',
            $page->key,
        ]), [
            'title' => 'Intro',
            'content' => 'Published pineapple page',
        ])
        ->assertRedirect();

    $this->get(route('syntadox.search', [
        $area->slug,
        $version->slug,
        'en',
        'q' => 'pineapple',
    ]))
        ->assertSuccessful()
        ->assertJsonPath('results.0.title', 'Intro');

    $this->get(route('syntadox.search', [
        $area->slug,
        $version->slug,
        'en',
        'q' => 'Hello',
    ]))
        ->assertSuccessful()
        ->assertJsonPath('results', []);
});

it('builds one search document per existing translation and does not invent a fallback locale', function () {
    [, , , , $page] = editorContext();

    $english = $page->translations()->where('locale', 'en')->first();
    $german = DocPageTranslation::create([
        'page_id' => $page->id,
        'locale' => 'de',
        'title' => 'Einführung',
        'content' => 'Hallo',
        'status' => 'published',
    ]);

    $englishDocument = DocumentationSearchDocument::from($english);
    $germanDocument = DocumentationSearchDocument::from($german);

    expect($englishDocument['locale'])->toBe('en')
        ->and($englishDocument['title'])->toBe('Intro')
        ->and($germanDocument['locale'])->toBe('de')
        ->and($germanDocument['title'])->toBe('Einführung')
        ->and($englishDocument['id'])->not->toBe($germanDocument['id']);

    $page->translations()->where('locale', 'de')->delete();

    $onlyEnglish = $page->translations()->where('locale', 'en')->first();

    expect(DocumentationSearchDocument::from($onlyEnglish)['locale'])->toBe('en')
        ->and($page->fresh()->translations->pluck('locale')->all())
        ->toEqualCanonicalizing(['en']);
});

it('rejects an unknown search driver', function () {
    [, $area, , $version] = editorContext();

    config(['syntadox.search.driver' => 'scout']);

    $this->withoutExceptionHandling();

    $this->get(route('syntadox.search', [
        $area->slug,
        $version->slug,
        'en',
        'q' => 'Hello',
    ]));
})->throws(InvalidArgumentException::class, 'Unknown Syntadox search driver [scout]');

it('uses a custom search driver when configured', function () {
    [, $area, , $version] = editorContext();

    config([
        'syntadox.search.driver' => 'custom',
        'syntadox.search.class' => FakeDocumentationSearchDriver::class,
    ]);

    $this->get(route('syntadox.search', [
        $area->slug,
        $version->slug,
        'en',
        'q' => 'Hello',
    ]))
        ->assertSuccessful()
        ->assertJsonPath('results', []);

    expect(FakeDocumentationSearchDriver::$queries)->toBe(['Hello']);
});

it('does not write the search index when a draft is saved', function () {
    [$user, $area, , $version, $page] = editorContext();

    config([
        'syntadox.search.driver' => 'custom',
        'syntadox.search.class' => FakeDocumentationSearchDriver::class,
    ]);

    $this->actingAs($user)
        ->put(route('syntadox.editor.update', [
            $area->slug,
            'product',
            $version->slug,
            'en',
            $page->key,
        ]), [
            'title' => 'Intro',
            'content' => 'Unpublished pineapple draft',
        ])
        ->assertRedirect();

    expect(FakeDocumentationSearchDriver::$indexed)->toBe([]);
});

it('writes the search index when a page is published', function () {
    [$user, $area, , $version, $page] = editorContext();

    config([
        'syntadox.search.driver' => 'custom',
        'syntadox.search.class' => FakeDocumentationSearchDriver::class,
    ]);

    $translation = $page->translations()->where('locale', 'en')->first();

    $this->actingAs($user)
        ->put(route('syntadox.editor.publish', [
            $area->slug,
            'product',
            $version->slug,
            'en',
            $page->key,
        ]), [
            'title' => 'Intro',
            'content' => 'Published pineapple page',
        ])
        ->assertRedirect();

    expect(FakeDocumentationSearchDriver::$indexed)->toBe([(string) $translation->id]);
});

it('does not write the search index when a version is copied without making it current', function () {
    [$user, $area, $product, $version] = editorContext();

    config([
        'syntadox.search.driver' => 'custom',
        'syntadox.search.class' => FakeDocumentationSearchDriver::class,
    ]);

    $this->actingAs($user)
        ->post(route('syntadox.editor.versions.store', [
            $area->slug,
            $product->slug,
            'en',
        ]), [
            'name' => '2.0',
            'copy_from_version_id' => $version->id,
        ])
        ->assertRedirect();

    expect(FakeDocumentationSearchDriver::$indexed)->toBe([]);
});

it('writes the search index when a copied version is made current', function () {
    [$user, $area, $product, $version] = editorContext();

    config([
        'syntadox.search.driver' => 'custom',
        'syntadox.search.class' => FakeDocumentationSearchDriver::class,
    ]);

    $this->actingAs($user)
        ->post(route('syntadox.editor.versions.store', [
            $area->slug,
            $product->slug,
            'en',
        ]), [
            'name' => '2.0',
            'copy_from_version_id' => $version->id,
            'is_current' => '1',
            'is_public' => '1',
        ])
        ->assertRedirect();

    $copy = DocVersion::query()->where('slug', '2.0')->first();
    $copiedIds = $copy->pages()
        ->with('translations')
        ->get()
        ->flatMap(fn ($page) => $page->translations->pluck('id'))
        ->map(fn ($id) => (string) $id)
        ->all();

    expect(FakeDocumentationSearchDriver::$indexed)->toEqualCanonicalizing($copiedIds);
});

it('writes the search index when a copied version is later made current', function () {
    [$user, $area, $product, $version] = editorContext();

    config([
        'syntadox.search.driver' => 'custom',
        'syntadox.search.class' => FakeDocumentationSearchDriver::class,
    ]);

    $this->actingAs($user)
        ->post(route('syntadox.editor.versions.store', [
            $area->slug,
            $product->slug,
            'en',
        ]), [
            'name' => '2.0',
            'copy_from_version_id' => $version->id,
        ])
        ->assertRedirect();

    expect(FakeDocumentationSearchDriver::$indexed)->toBe([]);

    $this->actingAs($user)
        ->put(route('syntadox.editor.versions.update', [
            $area->slug,
            $product->slug,
            '2.0',
            'en',
        ]), [
            'name' => '2.0',
            'slug' => '2.0',
            'is_current' => '1',
            'is_public' => '1',
        ])
        ->assertRedirect();

    $copy = DocVersion::query()->where('slug', '2.0')->first();
    $copiedIds = $copy->pages()
        ->with('translations')
        ->get()
        ->flatMap(fn ($page) => $page->translations->pluck('id'))
        ->map(fn ($id) => (string) $id)
        ->all();

    expect(FakeDocumentationSearchDriver::$indexed)->toEqualCanonicalizing($copiedIds);
});

it('searches the current public version of every area', function () {
    [, $area, $product, $version] = editorContext();

    DocPageTranslation::query()->where('title', 'Intro')->update([
        'content' => 'Hello shared term',
    ]);

    $older = DocVersion::create([
        'area_product_id' => $version->area_product_id,
        'name' => '0.9',
        'slug' => '0.9',
        'is_current' => false,
        'is_public' => true,
    ]);
    $olderPage = DocPage::create([
        'version_id' => $older->id,
        'key' => 'old',
        'sort_order' => 1,
    ]);
    DocPageTranslation::create([
        'page_id' => $olderPage->id,
        'locale' => 'en',
        'title' => 'Old shared term',
        'content' => 'shared term',
        'status' => 'published',
    ]);

    $staffArea = DocArea::create([
        'name' => 'Staff',
        'slug' => 'staff',
        'sort_order' => 2,
    ]);
    $staffProduct = DocProduct::create([
        'name' => 'Internal',
        'slug' => 'internal',
    ]);
    $staffLink = DocAreaProduct::create([
        'area_id' => $staffArea->id,
        'product_id' => $staffProduct->id,
        'sort_order' => 1,
    ]);
    $staffVersion = DocVersion::create([
        'area_product_id' => $staffLink->id,
        'name' => '1.0',
        'slug' => '1.0',
        'is_current' => true,
        'is_public' => true,
    ]);
    $staffPage = DocPage::create([
        'version_id' => $staffVersion->id,
        'key' => 'guide',
        'sort_order' => 1,
    ]);
    DocPageTranslation::create([
        'page_id' => $staffPage->id,
        'locale' => 'en',
        'title' => 'Staff shared term',
        'content' => 'shared term',
        'status' => 'published',
    ]);

    $guest = $this->get(route('syntadox.search.all', ['en', 'q' => 'shared']));

    $guest->assertOk();

    $results = collect($guest->json('results'));
    $intro = $results->firstWhere('title', 'Intro');

    expect($results->pluck('title')->sort()->values()->all())
        ->toBe(['Intro', 'Staff shared term'])
        ->and($intro['area'])->toBe($area->name)
        ->and($intro['url'])->toBe(route('syntadox.show', [
            $area->slug,
            $product->slug,
            $version->slug,
            'en',
            'intro',
        ]));
});

it('returns 404 for an unknown global search locale', function () {
    $this->get(route('syntadox.search.all', ['fr', 'q' => 'Hello']))
        ->assertNotFound();
});

it('ignores drafts when searching all documentation', function () {
    [, , , , $page] = editorContext();

    $page->translations()->where('locale', 'en')->update([
        'content' => 'Published sentence',
        'draft_content' => 'UnpublishedToken',
    ]);

    $this->get(route('syntadox.search.all', [
        'en',
        'q' => 'UnpublishedToken',
        'draft' => 1,
    ]))
        ->assertOk()
        ->assertJsonPath('results', []);

    $this->get(route('syntadox.search.all', ['en', 'q' => 'Published']))
        ->assertOk()
        ->assertJsonPath('results.0.is_draft', false);
});

it('shows the search scope switch in the selected language when several areas are open', function () {
    config([
        'syntadox.locales' => [
            'en' => 'English',
            'de' => 'Deutsch',
        ],
    ]);

    [, $area, $product, $version, $page] = editorContext();

    DocArea::create([
        'name' => 'Internal',
        'slug' => 'internal',
        'sort_order' => 2,
    ]);

    $this->get(route('syntadox.show', [
        $area->slug,
        $product->slug,
        $version->slug,
        'de',
        $page->key,
    ]))
        ->assertOk()
        ->assertSee('Dieser Bereich')
        ->assertSee('Alle Dokumentationen')
        ->assertSee(route('syntadox.search.all', 'de'), false);
});

it('hides the search scope switch when only one area is searchable', function () {
    [, $area, $product, $version, $page] = editorContext();

    $this->get(route('syntadox.show', [
        $area->slug,
        $product->slug,
        $version->slug,
        'en',
        $page->key,
    ]))
        ->assertOk()
        ->assertSee('docs-search-input', false)
        ->assertDontSee('class="docs-search-scope"', false)
        ->assertDontSee('All documentation')
        ->assertDontSee(route('syntadox.search.all', 'en'), false);
});

it('hides the search scope switch when search scope is disabled', function () {
    config(['syntadox.search.show_scope' => false]);

    [, $area, $product, $version, $page] = editorContext();

    DocArea::create([
        'name' => 'Internal',
        'slug' => 'internal',
        'sort_order' => 2,
    ]);

    $this->get(route('syntadox.show', [
        $area->slug,
        $product->slug,
        $version->slug,
        'en',
        $page->key,
    ]))
        ->assertOk()
        ->assertSee('docs-search-input', false)
        ->assertDontSee('class="docs-search-scope"', false)
        ->assertDontSee('All documentation')
        ->assertDontSee(route('syntadox.search.all', 'en'), false);
});

class FakeDocumentationSearchDriver implements DocumentationSearchDriver
{
    /** @var list<string> */
    public static array $queries = [];

    /** @var list<string> */
    public static array $indexed = [];

    /** @var list<string> */
    public static array $removed = [];

    public function search(DocumentationSearchQuery $query): array
    {
        self::$queries[] = $query->query;

        return [];
    }

    public function index(DocPageTranslation $translation): void
    {
        self::$indexed[] = (string) $translation->getKey();
    }

    public function remove(DocPageTranslation $translation): void
    {
        self::$removed[] = (string) $translation->getKey();
    }
}
