<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Syntadox\Docs\Models\DocPage;

uses(LazilyRefreshDatabase::class);

function savePageDraft(DocPage $page): void
{
    $page->translations()->where('locale', 'en')->update([
        'draft_title' => 'Draft intro',
        'draft_content' => 'Unpublished draft body',
    ]);
}

function draftShowUrl($area, $product, $version, DocPage $page): string
{
    return route('syntadox.show', [
        $area->slug,
        $product->slug,
        $version->slug,
        'en',
        $page->key,
        'draft' => 1,
    ]);
}

it('lets any signed-in user browse drafts', function () {
    [$user, $area, $product, $version, $page] = editorContext();

    $version->update(['is_public' => true]);
    savePageDraft($page);

    $this->actingAs($user)
        ->get(draftShowUrl($area, $product, $version, $page))
        ->assertSuccessful()
        ->assertSee('Draft documentation view')
        ->assertSee('Draft intro')
        ->assertSee('Unpublished draft body');
});

it('forbids guests from browsing drafts', function () {
    [, $area, $product, $version, $page] = editorContext();

    savePageDraft($page);

    $this->get(draftShowUrl($area, $product, $version, $page))
        ->assertForbidden();
});

it('keeps published pages visible while drafts need sign-in', function () {
    [$user, $area, $product, $version, $page] = editorContext();

    savePageDraft($page);

    $this->get(route('syntadox.show', [
        $area->slug,
        $product->slug,
        $version->slug,
        'en',
        $page->key,
    ]))
        ->assertSuccessful()
        ->assertSee('Intro')
        ->assertDontSee('Unpublished draft body')
        ->assertDontSee('Draft documentation view');

    $this->actingAs($user)
        ->get(draftShowUrl($area, $product, $version, $page))
        ->assertSuccessful()
        ->assertSee('Unpublished draft body');
});
