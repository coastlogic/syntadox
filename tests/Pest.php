<?php

use Syntadox\Docs\Models\DocArea;
use Syntadox\Docs\Models\DocAreaProduct;
use Syntadox\Docs\Models\DocPage;
use Syntadox\Docs\Models\DocPageTranslation;
use Syntadox\Docs\Models\DocProduct;
use Syntadox\Docs\Models\DocVersion;
use Tests\Fixtures\User;
use Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature', 'Unit');

function actingAsEditor(User $user)
{
    $test = test();
    $test->actingAs($user)->withSession(['syntadox-editor' => true]);

    $session = session();

    return $test->withCookie($session->getName(), $session->getId());
}

/**
 * @return array{0: User, 1: DocArea, 2: DocProduct, 3: DocVersion, 4: DocPage}
 */
function editorContext(): array
{
    $user = User::factory()->create();

    $area = DocArea::create([
        'name' => 'Public',
        'slug' => 'public',
        'sort_order' => 1,
    ]);

    $product = DocProduct::create([
        'name' => 'Product',
        'slug' => 'product',
    ]);

    $areaProduct = DocAreaProduct::create([
        'area_id' => $area->id,
        'product_id' => $product->id,
        'sort_order' => 1,
    ]);

    $version = DocVersion::create([
        'area_product_id' => $areaProduct->id,
        'name' => '1.0',
        'slug' => '1.0',
        'is_current' => true,
        'is_public' => true,
    ]);

    $page = DocPage::create([
        'version_id' => $version->id,
        'parent_id' => null,
        'key' => 'intro',
        'sort_order' => 1,
    ]);

    DocPageTranslation::create([
        'page_id' => $page->id,
        'locale' => 'en',
        'title' => 'Intro',
        'content' => 'Hello',
        'status' => 'published',
    ]);

    return [$user, $area, $product, $version, $page];
}
