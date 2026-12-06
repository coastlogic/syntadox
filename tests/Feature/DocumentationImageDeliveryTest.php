<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Syntadox\Docs\Services\DocumentationImages;
use Syntadox\Docs\Services\DocumentRenderer;

uses(LazilyRefreshDatabase::class);

it('serves uploaded editor images without a public storage symlink', function () {
    Storage::fake('public');

    [$user, $area, $product, $version, $page] = editorContext();

    $response = $this->actingAs($user)->post(
        route('syntadox.editor.images.store', [
            $area->slug,
            $product->slug,
            $version->slug,
            'en',
            $page->key,
        ]),
        [
            'image' => UploadedFile::fake()->image('screenshot.png', 24, 24),
        ]
    );

    $response->assertSuccessful();

    $url = $response->json('url');
    $path = $response->json('path');

    expect($url)
        ->not->toContain('/storage/')
        ->toContain('/docs/media/')
        ->and($path)->toStartWith('syntadox/_tmp/');

    Storage::disk('public')->assertExists($path);

    $this->get($url)
        ->assertSuccessful()
        ->assertHeader('Content-Type', 'image/png');
});

it('rejects image paths outside the documentation storage root', function () {
    Storage::fake('public');
    Storage::disk('public')->put('secrets.txt', 'nope');

    $this->get('/docs/media/secrets.txt')->assertNotFound();
    $this->get('/docs/media/syntadox/../secrets.txt')->assertNotFound();
});

it('rewrites legacy public storage image urls when rendering', function () {
    $images = app(DocumentationImages::class);
    $renderer = app(DocumentRenderer::class);

    $html = $renderer->render(
        '![Alt](/storage/syntadox/public/product/1.0/page/shot.png)'
    )->html;

    expect($images->rewriteLegacyUrls(
        '![Alt](/storage/syntadox/public/product/1.0/page/shot.png)'
    ))->toBe('![Alt](/docs/media/syntadox/public/product/1.0/page/shot.png)')
        ->and($html)->toContain('/docs/media/syntadox/public/product/1.0/page/shot.png')
        ->and($html)->not->toContain('/storage/syntadox/');
});

it('removes empty nested folders after unused temporary images are discarded', function () {
    Storage::fake('public');

    [$user, $area, $product, $version, $page] = editorContext();
    $editor = actingAsEditor($user);

    $editor->post(
        route('syntadox.editor.images.store', [
            $area->slug,
            $product->slug,
            $version->slug,
            'en',
            $page->key,
        ]),
        [
            'image' => UploadedFile::fake()->image('screenshot.png', 24, 24),
        ]
    )->assertSuccessful();

    $editor->post(
        route('syntadox.editor.images.discard', [
            $area->slug,
            $product->slug,
            $version->slug,
            'en',
            $page->key,
        ])
    )->assertSuccessful();

    expect(Storage::disk('public')->allFiles('syntadox/_tmp'))->toBeEmpty()
        ->and(Storage::disk('public')->allDirectories('syntadox/_tmp'))->toBeEmpty();
});

it('removes empty temporary and draft folders when an image is not kept', function () {
    Storage::fake('public');

    [$user, $area, $product, $version, $page] = editorContext();
    $editor = actingAsEditor($user);

    $upload = $editor->post(
        route('syntadox.editor.images.store', [
            $area->slug,
            $product->slug,
            $version->slug,
            'en',
            $page->key,
        ]),
        [
            'image' => UploadedFile::fake()->image('screenshot.png', 24, 24),
        ]
    )->assertSuccessful();

    $imageUrl = $upload->json('url');

    $editor->put(
        route('syntadox.editor.update', [
            $area->slug,
            $product->slug,
            $version->slug,
            'en',
            $page->key,
        ]),
        [
            'title' => 'Intro',
            'content' => '![Screenshot]('.$imageUrl.')',
        ]
    )->assertRedirect();

    expect(Storage::disk('public')->allFiles('syntadox/_tmp'))->toBeEmpty()
        ->and(Storage::disk('public')->allDirectories('syntadox/_tmp'))->toBeEmpty()
        ->and(Storage::disk('public')->allFiles('syntadox/_drafts'))->not->toBeEmpty();

    $editor->put(
        route('syntadox.editor.update', [
            $area->slug,
            $product->slug,
            $version->slug,
            'en',
            $page->key,
        ]),
        [
            'title' => 'Intro',
            'content' => 'No image',
        ]
    )->assertRedirect();

    expect(Storage::disk('public')->allFiles('syntadox/_drafts'))->toBeEmpty()
        ->and(Storage::disk('public')->allDirectories('syntadox/_drafts'))->toBeEmpty();
});

it('removes empty folders in tmp, drafts and published storage', function () {
    Storage::fake('public');

    $disk = Storage::disk('public');
    $images = app(DocumentationImages::class);

    $disk->put('syntadox/_tmp/session/1/en/shot.png', 'tmp');
    $disk->delete('syntadox/_tmp/session/1/en/shot.png');
    $images->removeEmptyDirectories(
        'syntadox\\_tmp\\session\\1\\en',
        'syntadox/_tmp'
    );

    $disk->put('syntadox/_drafts/1/en/shot.png', 'draft');
    $disk->delete('syntadox/_drafts/1/en/shot.png');
    $images->removeEmptyDirectories(
        'syntadox/_drafts/1/en',
        'syntadox/_drafts'
    );

    $disk->put('syntadox/public/product/1.0/intro/shot.png', 'published');
    $disk->delete('syntadox/public/product/1.0/intro/shot.png');
    $images->removeEmptyDirectories(
        'syntadox/public/product/1.0/intro',
        'syntadox/public'
    );

    expect($disk->allDirectories('syntadox/_tmp'))->toBeEmpty()
        ->and($disk->allDirectories('syntadox/_drafts'))->toBeEmpty()
        ->and($disk->allDirectories('syntadox/public'))->toBeEmpty();
});

it('keeps sibling image folders when pruning empty directories', function () {
    Storage::fake('public');

    $disk = Storage::disk('public');
    $disk->put('syntadox/_tmp/session/1/en/unused.png', 'a');
    $disk->put('syntadox/_tmp/session/2/en/kept.png', 'b');
    $disk->delete('syntadox/_tmp/session/1/en/unused.png');

    app(DocumentationImages::class)->removeEmptyDirectories(
        'syntadox/_tmp/session/1/en',
        'syntadox/_tmp'
    );

    $disk->assertMissing('syntadox/_tmp/session/1/en/unused.png');
    $disk->assertExists('syntadox/_tmp/session/2/en/kept.png');
    expect($disk->directoryExists('syntadox/_tmp/session/1'))->toBeFalse();
});
