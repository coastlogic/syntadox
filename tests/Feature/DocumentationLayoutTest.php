<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Lang;

uses(LazilyRefreshDatabase::class);

it('renders the default documentation content max width', function () {
    [, $area, $product, $version, $page] = editorContext();

    $this->get(route('syntadox.show', [
        $area->slug,
        $product->slug,
        $version->slug,
        'en',
        $page->key,
    ]))
        ->assertSuccessful()
        ->assertSee('--docs-content-max-width: 1100px', false);
});

it('uses a custom documentation content max width from config', function () {
    [, $area, $product, $version, $page] = editorContext();

    config(['syntadox.content.max_width' => '1400px']);

    $this->get(route('syntadox.show', [
        $area->slug,
        $product->slug,
        $version->slug,
        'en',
        $page->key,
    ]))
        ->assertSuccessful()
        ->assertSee('--docs-content-max-width: 1400px', false)
        ->assertDontSee('--docs-content-max-width: 1100px', false);
});

it('serves slim scrollbar styles with the documentation css', function () {
    $response = $this->get(route('syntadox.assets.css', ['asset' => 'docs.css']));

    $response->assertSuccessful();

    expect($response->streamedContent())
        ->toContain('scrollbar-width:thin')
        ->toContain('--docs-scrollbar-size:6px');
});

it('keeps header rows vertically centered in the stylesheet', function () {
    $response = $this->get(route('syntadox.assets.css', ['asset' => 'docs.css']));

    $response->assertSuccessful();

    $css = str_replace(["\r\n", "\r"], "\n", $response->streamedContent());

    expect($css)
        ->toContain("header.docs-header > * {\n    align-self:center;")
        ->not->toContain(".docs-header {\n        align-items:stretch;");
});

it('hides an empty brand name next to a logo', function () {
    [, $area, $product, $version, $page] = editorContext();

    config([
        'syntadox.branding.logo' => '/images/03-dunkel-transparent.svg',
        'syntadox.branding.name' => '',
        'syntadox.branding.logo_alt' => 'Syntadox',
        'syntadox.branding.logo_height' => '50px',
    ]);

    $this->get(route('syntadox.show', [
        $area->slug,
        $product->slug,
        $version->slug,
        'en',
        $page->key,
    ]))
        ->assertSuccessful()
        ->assertSee('class="docs-brand-logo"', false)
        ->assertDontSee('class="docs-brand-name"', false)
        ->assertSee('aria-label="Syntadox"', false);
});

it('links the configured svg favicon from documentation pages', function () {
    [, $area, $product, $version, $page] = editorContext();

    config(['syntadox.branding.favicon' => '/favicon.svg']);

    $this->get(route('syntadox.show', [
        $area->slug,
        $product->slug,
        $version->slug,
        'en',
        $page->key,
    ]))
        ->assertSuccessful()
        ->assertSee('rel="icon"', false)
        ->assertSee('type="image/svg+xml"', false)
        ->assertSee('href="/favicon.svg"', false);
});

it('omits the favicon link when branding favicon is empty', function () {
    [, $area, $product, $version, $page] = editorContext();

    config(['syntadox.branding.favicon' => '']);

    $this->get(route('syntadox.show', [
        $area->slug,
        $product->slug,
        $version->slug,
        'en',
        $page->key,
    ]))
        ->assertSuccessful()
        ->assertDontSee('type="image/svg+xml"', false);
});

it('marks the left navigation so its scroll position can be restored', function () {
    [, $area, $product, $version, $page] = editorContext();

    $this->get(route('syntadox.show', [
        $area->slug,
        $product->slug,
        $version->slug,
        'en',
        $page->key,
    ]))
        ->assertSuccessful()
        ->assertSee(
            'data-docs-nav-scroll-key="syntadox-nav-scroll:'.$area->slug.':'.$product->slug.':'.$version->slug.':en"',
            false
        );
});

it('translates the on-this-page heading for the content locale', function () {
    [, $area, $product, $version, $page] = editorContext();

    $page->translations()->where('locale', 'en')->update([
        'content' => "## Setup\n\nHello",
    ]);

    $this->get(route('syntadox.show', [
        $area->slug,
        $product->slug,
        $version->slug,
        'en',
        $page->key,
    ]))
        ->assertSuccessful()
        ->assertSee('On this page')
        ->assertSee('Setup');

    $this->get(route('syntadox.show', [
        $area->slug,
        $product->slug,
        $version->slug,
        'de',
        $page->key,
    ]))
        ->assertSuccessful()
        ->assertSee('Auf dieser Seite')
        ->assertDontSee('On this page');
});

it('lets the host override the on-this-page heading', function () {
    [, $area, $product, $version, $page] = editorContext();

    $page->translations()->where('locale', 'en')->update([
        'content' => "## Setup\n\nHello",
    ]);

    Lang::addLines([
        'public.on_this_page' => 'Contents',
    ], 'en', 'syntadox');

    $this->get(route('syntadox.show', [
        $area->slug,
        $product->slug,
        $version->slug,
        'en',
        $page->key,
    ]))
        ->assertSuccessful()
        ->assertSee('Contents')
        ->assertDontSee('On this page');
});

it('hides the area and the version switcher when configured', function () {
    [, $area, $product, $version, $page] = editorContext();

    config([
        'syntadox.header.show_version' => false,
    ]);

    $this->get(route('syntadox.show', [
        $area->slug,
        $product->slug,
        $version->slug,
        'en',
        $page->key,
    ]))
        ->assertSuccessful()
        ->assertSee($product->name)
        ->assertDontSee($area->name)
        ->assertDontSee('Version '.$version->name);
});

it('hides a public switcher automatically when only one choice exists', function () {
    [, $area, $product, $version, $page] = editorContext();

    config([
        'syntadox.header.show_version' => 'auto',
    ]);

    $this->get(route('syntadox.show', [
        $area->slug,
        $product->slug,
        $version->slug,
        'en',
        $page->key,
    ]))
        ->assertSuccessful()
        ->assertSee($product->name)
        ->assertDontSee($area->name)
        ->assertDontSee('Version '.$version->name);
});
