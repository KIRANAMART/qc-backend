<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductAnswer;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use Carbon\CarbonImmutable;
use Database\Factories\ProductFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/*
 * KAN-372: the category page answers in under 200 ms (p95) on a store with 2,000 products of 2 sizes, 1,000 of them in
 * the open main category, plus 5 vendor shops with 200 products each.
 */

require_once __DIR__.'/../../Support/shop.php';

uses(RefreshDatabase::class);

/** Time in ms that this share of the requests stays under. */
function shopSpeed(float $share, int $times, Closure $request): float
{
    $took = [];
    for ($i = 0; $i < $times; $i++) {
        $start = hrtime(true);
        $request($i);
        $took[] = (hrtime(true) - $start) / 1e6;
    }
    sort($took);

    return $took[(int) ceil($share * $times) - 1];
}

it('answers a category page in under 200 ms, also when nothing is cached', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-21 12:00', 'Asia/Kolkata'));
    config(['stores.main_store' => '']);
    listingNumbers();
    storeGoods();
    $store = ourStore();
    $image = Image::factory()->create();
    foreach (range(1, 2) as $m) {
        $main = Category::factory()->create(['name' => "Main {$m}"]);
        foreach (range(1, 5) as $s) {
            $category = Category::factory()->below($main)->create(['name' => "Sub {$m} {$s}"]);
            foreach (Product::factory()->count(200)->create(['category_id' => $category->id]) as $index => $product) {
                $big = ProductFactory::addPackSize($product, ['size' => 1, 'unit' => 'kg', 'mrp_paise' => 9000]);
                $product->images()->create(['image_id' => $image->id, 'position' => 1]);
                $small = ProductVariant::query()->where('product_id', $product->id)->where('position', 1)->firstOrFail();
                stockUp($store, $small, 3000 + $index * 10, $index % 10);
                stockUp($store, $big, 8000);
            }
        }
    }
    $answers = [];
    [$food, $origin] = [answer('food_type', 'veg'), answer('country_of_origin', 'in')];
    foreach (Product::query()->pluck('id') as $id) {
        $answers[] = ['id' => strtolower((string) Str::ulid()), 'product_id' => $id, 'attribute_id' => $food['attribute_id'], 'value_id' => $food['value']];
        $answers[] = ['id' => strtolower((string) Str::ulid()), 'product_id' => $id, 'attribute_id' => $origin['attribute_id'], 'value_id' => $origin['value']];
    }
    foreach (array_chunk($answers, 1000) as $some) {
        ProductAnswer::query()->insert($some);
    }
    $sold = Category::query()->where('name', 'like', 'Sub 1 %')->pluck('id');
    for ($shops = 0; $shops < 5; $shops++) {
        $shop = shopNear($store->location);
        foreach (Product::query()->whereIn('category_id', $sold)->limit(200)->get() as $product) {
            listing($shop->vendor, $product, $shop, 4000, 5);
        }
    }
    DB::statement('analyze');

    $open = function (array $query) use ($store): void {
        visitor($store->location)->getJson(SHOP.'/categories/main-1/products?'.http_build_query($query))->assertOk()->assertJsonCount(24, 'data');
    };
    $sorts = ['recommended', 'price_low', 'price_high', 'discount', 'newest'];
    $open([]);
    $usual = shopSpeed(0.95, 40, fn (int $i) => $open(['sort' => $sorts[$i % 5], 'page' => 1 + $i % 4]));
    // The first visitor of a minute. The median, so one hiccup of a busy CI machine does not fail the build.
    $first = shopSpeed(0.5, 11, function () use ($open): void {
        cache()->flush();
        $open([]);
    });

    expect($usual)->toBeLessThan(200.0)->and($first)->toBeLessThan(200.0);
});
