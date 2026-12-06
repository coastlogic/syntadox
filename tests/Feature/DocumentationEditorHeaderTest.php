<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('renders the editor with the public header chrome', function () {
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
        ->assertSee('docs-header docs-editor-header', false)
        ->assertSee('docs-header-action docs-header-action-primary', false)
        ->assertSee('docs-header-menu-trigger', false)
        ->assertSee('Public page')
        ->assertDontSee(route('syntadox.account.password.edit'), false)
        ->assertDontSee(route('syntadox.logout'), false)
        ->assertSee('+ New page')
        ->assertSee('data-docs-nav-scroll-key="syntadox-nav-scroll:', false)
        ->assertDontSee('Roles allowed to view drafts')
        ->assertDontSee('Enable whole-version draft view')
        ->assertDontSee('name="draft_view_enabled"', false)
        ->assertDontSee('docs-admin-header', false)
        ->assertDontSee('onchange="location.href=this.value"', false);
});

it('shows structure actions to every signed-in user', function () {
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
        ->assertSee('+ New page')
        ->assertSee('id="docs-new-version-dialog"', false)
        ->assertSee('Delete documentation…', false)
        ->assertDontSee('id="docs-edit-area-dialog"', false)
        ->assertDontSee('Edit area…', false)
        ->assertDontSee('id="docs-new-area-dialog"', false)
        ->assertDontSee('id="docs-new-product-dialog"', false)
        ->assertDontSee('+ Area')
        ->assertDontSee('+ New product')
        ->assertDontSee('Delete product');
});

it('keeps page actions in the page menu and structure actions on product and version menus', function () {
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
        ->assertSee('Rename project…', false)
        ->assertSee('Delete documentation…', false)
        ->assertSee('Rename version…', false)
        ->assertSee('+ New version', false)
        ->assertSee('Copy pages from')
        ->assertSee('Move page')
        ->assertSee('Change URL key')
        ->assertDontSee('Roles allowed to view drafts')
        ->assertDontSee('Enable whole-version draft view')
        ->assertDontSee('name="draft_view_enabled"', false)
        ->assertDontSee('Product / Version')
        ->assertDontSee('+ Product');
});

it('keeps editor chrome in the UI locale even when the content locale is German', function () {
    [$user, $area, $product, $version, $page] = editorContext();

    config(['syntadox.ui_locale' => 'en']);

    $this->actingAs($user)
        ->get(route('syntadox.editor.edit', [
            $area->slug,
            $product->slug,
            $version->slug,
            'de',
            $page->key,
        ]))
        ->assertSuccessful()
        ->assertSee('+ New page')
        ->assertSee('Save draft')
        ->assertDontSee('+ Neue Seite');
});

it('translates editor chrome when the UI locale is German', function () {
    [$user, $area, $product, $version, $page] = editorContext();

    config(['syntadox.ui_locale' => 'de']);

    $this->actingAs($user)
        ->get(route('syntadox.editor.edit', [
            $area->slug,
            $product->slug,
            $version->slug,
            'en',
            $page->key,
        ]))
        ->assertSuccessful()
        ->assertSee('+ Neue Seite')
        ->assertSee('Projekt umbenennen…', false)
        ->assertDontSee('Rename project…', false)
        ->assertSee('Entwurf speichern')
        ->assertSee('Titel der ersten Seite')
        ->assertDontSee('Roles allowed to view drafts')
        ->assertDontSee('Entwurfsansicht für die ganze Version aktivieren')
        ->assertDontSee('+ New page');
});

it('shows package account actions only when package auth is enabled', function () {
    [$user, $area, $product, $version, $page] = editorContext();

    config(['syntadox.auth.enabled' => true]);

    $this->actingAs($user)
        ->get(route('syntadox.editor.edit', [
            $area->slug,
            $product->slug,
            $version->slug,
            'en',
            $page->key,
        ]))
        ->assertSuccessful()
        ->assertSee(route('syntadox.account.password.edit'), false)
        ->assertSee(route('syntadox.logout'), false)
        ->assertSee(route('syntadox.users.index'), false);
});
