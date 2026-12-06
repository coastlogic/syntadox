<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Syntadox\Docs\Models\DocPage;
use Syntadox\Docs\Models\DocPageTranslation;
use Syntadox\Docs\Models\DocVersion;

uses(LazilyRefreshDatabase::class);

it('offers relative page-key urls in the editor internal link tool', function () {
    [$user, $area, $product, $version, $page] = editorContext();

    $this->actingAs($user)
        ->get(route('syntadox.editor.edit', [
            $area->slug,
            $product->slug,
            $version->slug,
            'en',
            $page->key,
        ]))
        ->assertSuccessful()
        ->assertSee('"./intro"', false);
});

it('keeps relative documentation links on the current version and locale', function () {
    [, $area, $product, $version, $page] = editorContext();

    $target = DocPage::create([
        'version_id' => $version->id,
        'parent_id' => $page->id,
        'key' => 'deployment',
        'sort_order' => 2,
        'is_listed' => true,
    ]);

    DocPageTranslation::create([
        'page_id' => $target->id,
        'locale' => 'en',
        'title' => 'Deployment',
        'content' => 'Deploy the app.',
        'status' => 'published',
    ]);

    $page->translations()->where('locale', 'en')->update([
        'content' => 'See [Deployment](./deployment).',
    ]);

    $this->get(route('syntadox.show', [
        $area->slug,
        $product->slug,
        $version->slug,
        'en',
        $page->key,
    ]))
        ->assertSuccessful()
        ->assertSee('<p>See <a href="./deployment">Deployment</a>.</p>', false);
});

it('fills current version and preferred locale when a docs url omits both', function () {
    [, $area, $product, $version, $page] = editorContext();

    $this->get('/'.config('syntadox.route_prefix', 'docs').'/'.$area->slug.'/'.$product->slug.'/'.$page->key)
        ->assertRedirect(route('syntadox.show', [
            $area->slug,
            $product->slug,
            $version->slug,
            'en',
            $page->key,
        ]));
});

it('uses the host locale for incomplete docs urls when that locale exists', function () {
    [, $area, $product, $version, $page] = editorContext();

    app()->setLocale('de');

    $this->get('/'.config('syntadox.route_prefix', 'docs').'/'.$area->slug.'/'.$product->slug.'/'.$page->key)
        ->assertRedirect(route('syntadox.show', [
            $area->slug,
            $product->slug,
            $version->slug,
            'de',
            $page->key,
        ]));
});

it('fills only the locale when a docs url includes a version but no language', function () {
    [, $area, $product, $version, $page] = editorContext();

    $this->get('/'.config('syntadox.route_prefix', 'docs').'/'.$area->slug.'/'.$product->slug.'/'.$version->slug.'/'.$page->key)
        ->assertRedirect(route('syntadox.show', [
            $area->slug,
            $product->slug,
            $version->slug,
            'en',
            $page->key,
        ]));
});

it('uses the current public version for incomplete docs urls', function () {
    [, $area, $product, $version, $page] = editorContext();

    $version->update(['is_current' => false]);

    $current = DocVersion::create([
        'area_product_id' => $version->area_product_id,
        'name' => '2.0',
        'slug' => '2.0',
        'is_current' => true,
        'is_public' => true,
    ]);

    $copy = DocPage::create([
        'version_id' => $current->id,
        'parent_id' => null,
        'key' => $page->key,
        'sort_order' => 1,
        'is_listed' => true,
    ]);

    DocPageTranslation::create([
        'page_id' => $copy->id,
        'locale' => 'en',
        'title' => 'Intro',
        'content' => 'Hello 2.0',
        'status' => 'published',
    ]);

    $this->get('/'.config('syntadox.route_prefix', 'docs').'/'.$area->slug.'/'.$product->slug.'/'.$page->key)
        ->assertRedirect(route('syntadox.show', [
            $area->slug,
            $product->slug,
            '2.0',
            'en',
            $page->key,
        ]));
});

it('still treats a locale segment as a language switcher', function () {
    [, $area, $product, $version, $page] = editorContext();

    $this->get('/'.config('syntadox.route_prefix', 'docs').'/'.$area->slug.'/'.$product->slug.'/en')
        ->assertRedirect(route('syntadox.version', [
            $area->slug,
            $product->slug,
            $version->slug,
            'en',
        ]));
});

it('leaves a complete documentation url unchanged', function () {
    [, $area, $product, $version, $page] = editorContext();

    $this->get(route('syntadox.show', [
        $area->slug,
        $product->slug,
        $version->slug,
        'en',
        $page->key,
    ]))
        ->assertSuccessful();
});
