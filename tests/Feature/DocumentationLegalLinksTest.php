<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(LazilyRefreshDatabase::class);

function legalLinksPageUrl(): string
{
    [, $area, $product, $version, $page] = editorContext();

    return route('syntadox.show', [$area->slug, $product->slug, $version->slug, 'en', $page->key]);
}

it('shows no legal links while none are configured', function () {
    config(['syntadox.legal_links' => ['imprint' => null, 'privacy' => '']]);

    $this->get(legalLinksPageUrl())
        ->assertSuccessful()
        ->assertDontSee('docs-footer-legal', false);
});

it('links the configured imprint and privacy pages in the footer', function () {
    config(['syntadox.legal_links' => [
        'imprint' => 'https://example.com/imprint',
        'privacy' => 'https://example.com/privacy',
        'terms' => 'https://example.com/terms',
    ]]);

    $this->get(legalLinksPageUrl())
        ->assertSuccessful()
        ->assertSee('docs-footer-legal', false)
        ->assertSee('href="https://example.com/imprint">Imprint</a>', false)
        ->assertSee('href="https://example.com/privacy">Privacy policy</a>', false)
        ->assertSee('href="https://example.com/terms">Terms</a>', false);
});

it('no longer ships legal pages, a contact form or a cookie notice', function () {
    expect(Route::has('syntadox.legal.imprint'))->toBeFalse()
        ->and(Route::has('syntadox.legal.contact.send'))->toBeFalse();

    $this->get(legalLinksPageUrl())
        ->assertSuccessful()
        ->assertDontSee('docs-cookie-notice', false);
});
