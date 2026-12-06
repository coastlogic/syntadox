<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(LazilyRefreshDatabase::class);

it('does not offer the area in the editor', function () {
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
        ->assertDontSee('Edit area…', false)
        ->assertDontSee('id="docs-edit-area-dialog"', false)
        ->assertDontSee('Delete area');
});

it('does not register routes for creating, editing or deleting areas', function () {
    expect(Route::has('syntadox.editor.areas.store'))->toBeFalse()
        ->and(Route::has('syntadox.editor.areas.update'))->toBeFalse()
        ->and(Route::has('syntadox.editor.areas.destroy'))->toBeFalse();
});

it('does not show the area in the public header', function () {
    [, $area, $product, $version, $page] = editorContext();

    $this->get(route('syntadox.show', [
        $area->slug,
        $product->slug,
        $version->slug,
        'en',
        $page->key,
    ]))
        ->assertSuccessful()
        ->assertSee('class="docs-header-project"', false)
        ->assertSee($product->name)
        ->assertDontSee('>'.$area->name.'<', false);
});
