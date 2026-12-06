<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Syntadox\Docs\Models\DocArea;
use Syntadox\Docs\Models\DocPage;
use Syntadox\Docs\Models\DocProduct;
use Syntadox\Docs\Models\DocVersion;
use Tests\Fixtures\User;

uses(LazilyRefreshDatabase::class);

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function projectPayload(array $overrides = []): array
{
    return array_merge([
        'product_name' => 'Acme App',
        'version_name' => '1.0',
        'page_title' => 'Overview',
    ], $overrides);
}

it('shows a start screen that asks only for the project', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('syntadox.editor.index'))
        ->assertSuccessful()
        ->assertSee('Start documentation')
        ->assertSee('Create project')
        ->assertSee('docs-new-project-dialog', false)
        ->assertSee('name="product_name"', false)
        ->assertDontSee('name="name"', false)
        ->assertDontSee('Area name')
        ->assertDontSee('name="visibility"', false);
});

it('forbids a guest from creating the project', function () {
    $this->post(route('syntadox.editor.project.store'), projectPayload())
        ->assertForbidden();

    expect(DocArea::query()->exists())->toBeFalse();
});

it('creates the project inside the area from config', function () {
    config([
        'syntadox.area.name' => 'Handbook',
        'syntadox.area.slug' => 'handbook',
    ]);

    $response = $this->actingAs(User::factory()->create())
        ->post(route('syntadox.editor.project.store'), projectPayload());

    $area = DocArea::query()->sole();
    $product = DocProduct::query()->where('slug', 'acme-app')->first();
    $version = DocVersion::query()->where('slug', '1.0')->first();
    $page = DocPage::query()->where('key', 'overview')->first();

    expect($area->slug)->toBe('handbook')
        ->and($area->name)->toBe('Handbook')
        ->and($product)->not->toBeNull()
        ->and($version)->not->toBeNull()
        ->and($page)->not->toBeNull();

    $response->assertRedirect(route('syntadox.editor.edit', [
        'handbook',
        $product->slug,
        $version->slug,
        'en',
        $page->key,
    ]));
});

it('uses the default area slug when none is configured', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('syntadox.editor.project.store'), projectPayload())
        ->assertRedirect();

    expect(DocArea::query()->sole()->slug)->toBe('public');
});

it('requires a project name', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('syntadox.editor.project.store'), projectPayload(['product_name' => '']))
        ->assertSessionHasErrors('product_name');

    expect(DocArea::query()->exists())->toBeFalse();
});

it('shows an empty public index when no documentation exists', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('syntadox.index'))
        ->assertNotFound();
});

it('refuses a second project because the open-source edition hosts one', function () {
    [$user] = editorContext();

    $this->actingAs($user)
        ->post(route('syntadox.editor.project.store'), projectPayload(['product_name' => 'Second']))
        ->assertForbidden();

    expect(DocArea::query()->count())->toBe(1)
        ->and(DocProduct::query()->count())->toBe(1);
});
