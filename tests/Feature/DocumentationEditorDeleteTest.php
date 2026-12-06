<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(LazilyRefreshDatabase::class);

it('offers deleting the documentation in the project menu', function () {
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
        ->assertSee('Delete documentation…', false)
        ->assertSee('Delete the documentation “Product” permanently?', false)
        ->assertSee(route('syntadox.editor.project.destroy', [$area->slug, 'en']), false)
        ->assertDontSee('Delete product');
});

it('deletes the documentation and returns to the start screen', function () {
    [$user, $area, $product, $version, $page] = editorContext();

    $this->actingAs($user)
        ->delete(route('syntadox.editor.project.destroy', [$area->slug, 'en']))
        ->assertRedirect(route('syntadox.editor.index'))
        ->assertSessionHas('docs_page_saved', 'Documentation deleted.');

    $this->assertModelMissing($area);
    $this->assertModelMissing($product);
    $this->assertModelMissing($version);
    $this->assertModelMissing($page);
});

it('does not register routes for adding or deleting products', function () {
    expect(Route::has('syntadox.editor.products.store'))->toBeFalse()
        ->and(Route::has('syntadox.editor.products.destroy'))->toBeFalse();
});

it('forbids a guest from deleting the documentation', function () {
    [, $area, $product] = editorContext();

    $this->delete(route('syntadox.editor.project.destroy', [$area->slug, 'en']))
        ->assertForbidden();

    $this->assertModelExists($area);
    $this->assertModelExists($product);
});
