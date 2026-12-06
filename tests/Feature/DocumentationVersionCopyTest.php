<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Syntadox\Docs\Models\DocPage;
use Syntadox\Docs\Models\DocPageTranslation;
use Syntadox\Docs\Models\DocVersion;

uses(LazilyRefreshDatabase::class);

it('copies the page tree and translations into a new version', function () {
    [$user, $area, $product, $version, $page] = editorContext();

    $child = DocPage::create([
        'version_id' => $version->id,
        'parent_id' => $page->id,
        'key' => 'install',
        'sort_order' => 1,
        'is_listed' => false,
    ]);

    DocPageTranslation::create([
        'page_id' => $child->id,
        'locale' => 'en',
        'title' => 'Install',
        'content' => 'See [Intro](/docs/public/product/1.0/en/intro) and [Install](./install).',
        'status' => 'published',
    ]);

    DocPageTranslation::create([
        'page_id' => $page->id,
        'locale' => 'de',
        'title' => 'Einführung',
        'content' => 'Hallo',
        'status' => 'published',
    ]);

    $this->actingAs($user)
        ->post(route('syntadox.editor.versions.store', [
            $area->slug,
            $product->slug,
            'en',
        ]), [
            'name' => '2.0',
            'copy_from_version_id' => $version->id,
            'open_page_key' => $page->key,
        ])
        ->assertRedirect(route('syntadox.editor.edit', [
            $area->slug,
            $product->slug,
            '2.0',
            'en',
            $page->key,
        ]))
        ->assertSessionHas('docs_page_saved', 'Version created as a copy of 1.0.');

    $copy = DocVersion::query()->where('slug', '2.0')->first();

    expect($copy)->not->toBeNull();

    $copiedIntro = $copy->pages()->where('key', 'intro')->first();
    $copiedInstall = $copy->pages()->where('key', 'install')->first();

    expect($copiedIntro)->not->toBeNull()
        ->and($copiedInstall)->not->toBeNull()
        ->and($copiedInstall->parent_id)->toBe($copiedIntro->id)
        ->and($copiedInstall->is_listed)->toBeFalse()
        ->and($copiedIntro->translations->pluck('locale')->all())
        ->toEqualCanonicalizing(['en', 'de'])
        ->and($copiedInstall->translations->firstWhere('locale', 'en')?->content)
        ->toBe('See [Intro](/docs/public/product/2.0/en/intro) and [Install](./install).');
});

it('hides the first page title when the new version will be copied', function () {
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
        ->assertSee('data-empty-version-fields hidden', false);

    $css = $this->get(route('syntadox.assets.css', ['asset' => 'admin.css']));
    $css->assertSuccessful();

    expect($css->streamedContent())->toContain('.docs-dialog-body [hidden]');
});

it('can still create an empty version without copying pages', function () {
    [$user, $area, $product] = editorContext();

    $this->actingAs($user)
        ->post(route('syntadox.editor.versions.store', [
            $area->slug,
            $product->slug,
            'en',
        ]), [
            'name' => '2.0',
            'copy_from_version_id' => '',
            'page_title' => 'Overview',
        ])
        ->assertRedirect(route('syntadox.editor.edit', [
            $area->slug,
            $product->slug,
            '2.0',
            'en',
            'overview',
        ]));

    $copy = DocVersion::query()->where('slug', '2.0')->first();

    expect($copy)->not->toBeNull()
        ->and($copy->pages)->toHaveCount(1)
        ->and($copy->pages->first()->key)->toBe('overview')
        ->and($copy->pages->first()->translations->first()->title)->toBe('Overview');
});
