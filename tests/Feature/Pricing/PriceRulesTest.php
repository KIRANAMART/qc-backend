<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Pricing\Application\Prices\FollowNewStores;
use App\Modules\Pricing\Domain\Models\PriceRule;
use App\Modules\Pricing\Domain\Models\PriceUpdate;
use App\Modules\Pricing\Domain\Models\StorePrice;
use App\Modules\Pricing\Infrastructure\Jobs\RunPriceUpdate;
use App\Modules\Stores\Domain\Models\City;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

/*
 * KAN-441 / KAN-470: price rules and the limits for vendors.
 */

require_once __DIR__.'/../../Support/pricing.php';

uses(RefreshDatabase::class);

it('needs the permission of each action', function (): void {
    $rule = PriceRule::factory()->create();
    $calls = [['GET', RULES], ['GET', RULES."/{$rule->id}"], ['POST', RULES.'/preview'], ['GET', RULES."/{$rule->id}/removal"], ['POST', RULES], ['PATCH', RULES."/{$rule->id}"], ['DELETE', RULES."/{$rule->id}"],
        ['GET', '/admin/v1/pricing/vendor-limits'], ['POST', '/admin/v1/pricing/vendor-limits']];
    foreach ($calls as [$method, $url]) {
        $this->json($method, $url)->assertUnauthorized();
    }
    $viewer = storeStaff(['pricing.rules.view']);
    foreach ($calls as $i => [$method, $url]) {
        $status = $viewer->json($method, $url)->status();
        expect($status === 403)->toBe(in_array($i, [4, 5, 6, 8], true), "{$method} {$url}: {$status}");
    }
});

it('prices everything a new rule fits, and leaves prices set by hand', function (): void {
    [$one, $two] = [priceStore(), priceStore()];
    [$milk, $curd] = [packOf(5000), packOf(8000, name: 'Curd')];
    $staff = storeStaff('admin', name: 'Asha Rao');
    setPrice($staff, $one, $milk, 4900);

    $staff->postJson(RULES.'/preview', ruleBody())->assertOk()
        ->assertJsonPath('data.prices', 3)->assertJsonPath('data.first_prices', 3)->assertJsonPath('data.set_by_hand', 1)->assertJsonCount(3, 'data.examples');
    expect(StorePrice::query()->count())->toBe(1);

    $staff->postJson(RULES, ruleBody())->assertCreated()->assertJsonPath('data.name', 'All products, all stores')->assertJsonPath('data.prices', 3)->assertJsonPath('data.percent', 10)
        ->assertJsonPath('data.progress', null);
    expect(storePrice($one, $milk)->price_paise)->toBe(4900)
        ->and(storePrice($two, $milk)->price_paise)->toBe(4500)
        ->and(storePrice($two, $curd)->only(['price_paise']))->toBe(['price_paise' => 7200])
        ->and(priceEvents())->toHaveCount(4)
        ->and(AuditEntry::query()->where('action', 'rule.created')->count())->toBe(1);

    // Back to the rule.
    $staff->postJson(PRICES.'/back-to-rule', ['store_id' => $one->id, 'pack_size_ids' => [$milk->id]])->assertOk()->assertJsonCount(1, 'data.done');
    expect(storePrice($one, $milk)->price_paise)->toBe(4500);
});

it('lets the closest rule win: brand, category, all; then store, city, all', function (): void {
    $store = priceStore();
    $size = packOf(10000);
    $leaf = $size->product->category_id;
    $main = Category::query()->findOrFail($leaf)->parent_id;
    $staff = storeStaff('admin');
    // Each one beats all before it.
    $steps = [
        [ruleBody(['percent' => 1]), 9900],
        [ruleBody(['percent' => 2, 'scope_type' => 'city', 'scope_id' => $store->city_id]), 9800],
        [ruleBody(['percent' => 3, 'scope_type' => 'store', 'scope_id' => $store->id]), 9700],
        [ruleBody(['percent' => 4, 'applies_to' => 'category', 'target_id' => $main]), 9600],
        [ruleBody(['percent' => 5, 'applies_to' => 'category', 'target_id' => $leaf]), 9500],
        [ruleBody(['percent' => 6, 'applies_to' => 'brand', 'target_id' => $size->product->brand_id]), 9400],
        [ruleBody(['percent' => 7, 'applies_to' => 'brand', 'target_id' => $size->product->brand_id, 'scope_type' => 'store', 'scope_id' => $store->id]), 9300],
    ];
    foreach ($steps as [$body, $price]) {
        $staff->postJson(RULES, $body)->assertCreated();
        expect(storePrice($store, $size)->price_paise)->toBe($price);
    }
    expect($staff->getJson(RULES)->assertOk()->json('data.*.percent'))->toEqual([7, 6, 4, 5, 3, 2, 1]);

    // Deleting the winner hands over to the next one.
    $winner = PriceRule::query()->where('percent_bps', 700)->sole();
    $staff->getJson(RULES."/{$winner->id}/removal")->assertOk()->assertJsonPath('data.followed_by', [PriceRule::query()->where('percent_bps', 600)->sole()->name])->assertJsonPath('data.go_up', 1);
    $staff->deleteJson(RULES."/{$winner->id}")->assertNoContent();
    expect(storePrice($store, $size)->price_paise)->toBe(9400);
});

it('follows the buying cost, stays inside MRP and brand, and rounds', function (): void {
    $store = priceStore();
    $staff = storeStaff('admin');
    $size = packOf(5000);
    $floor = packOf(3800, ['brand_id' => brandWith('max_discount', 20)->id], 'Turmeric');
    $only = packOf(2800, ['brand_id' => brandWith('mrp_only', name: 'Amul')->id], 'Butter');
    $staff->postJson(RULES, ruleBody(['method' => 'markup', 'percent' => 12.5, 'rounding' => 'nearest']))->assertCreated();

    // Without a buying cost: the MRP.
    expect(storePrice($store, $size)->price_paise)->toBe(5000);
    foreach ([[3000, 3400], [4900, 5000]] as [$cost, $price]) {
        $staff->putJson(PRICES."/{$size->id}", typed($store, $size, ['cost_paise' => $cost]))->assertOk()->assertJsonPath('data.stores.0.set_by', 'rule');
        expect(storePrice($store, $size)->price_paise)->toBe($price);
    }
    $staff->putJson(PRICES."/{$floor->id}", typed($store, $floor, ['cost_paise' => 1000]))->assertOk();
    $staff->putJson(PRICES."/{$only->id}", typed($store, $only, ['cost_paise' => 1000]))->assertOk()->assertJsonPath('data.stores.0.set_by', 'brand');
    expect(storePrice($store, $floor)->price_paise)->toBe(3040)->and(storePrice($store, $only)->price_paise)->toBe(2800);
});

it('changes, switches off and deletes a rule without taking anything off sale', function (): void {
    $store = priceStore();
    $size = packOf(5000);
    $staff = storeStaff('admin');
    $rule = $staff->postJson(RULES, ruleBody())->assertCreated()->json('data');

    $staff->patchJson(RULES."/{$rule['id']}", ruleBody(['percent' => 20, 'version' => 1]))->assertOk()->assertJsonPath('data.version', 2);
    expect(storePrice($store, $size)->price_paise)->toBe(4000);
    $staff->patchJson(RULES."/{$rule['id']}", ruleBody(['percent' => 30, 'version' => 1]))->assertStatus(409)->assertJsonPath('code', 'PRICE_RULE_VERSION_CONFLICT');
    $staff->postJson(RULES, ruleBody())->assertStatus(409)->assertJsonPath('code', 'PRICE_RULE_EXISTS')->assertJsonPath('rule_id', $rule['id']);

    $staff->getJson(RULES."/{$rule['id']}/removal")->assertOk()->assertJsonPath('data.without_rule', 1);
    $staff->patchJson(RULES."/{$rule['id']}", ruleBody(['percent' => 20, 'active' => false, 'version' => 2]))->assertOk()->assertJsonPath('data.prices', 0);
    expect(storePrice($store, $size)->only(['price_paise', 'rule_id']))->toBe(['price_paise' => 4000, 'rule_id' => null])->and(storePrice($store, $size)->origin->value)->toBe('hand');
    $staff->postJson(PRICES.'/back-to-rule', ['store_id' => $store->id, 'pack_size_ids' => [$size->id]])->assertOk()->assertJsonPath('data.failed.0.code', 'PRICE_WITHOUT_RULE');
});

it('checks the form', function (array $fields, array $wrong): void {
    expect(array_keys(storeErrors(storeStaff('admin')->postJson(RULES, ruleBody($fields)))))->toBe($wrong);
})->with([
    [['applies_to' => 'brand'], ['target_id']],
    [['scope_type' => 'city'], ['scope_id']],
    [['percent' => 91], ['percent']],
    [['percent' => 1.234], ['percent']],
    [['method' => 'markup', 'percent' => 501], ['percent']],
    [['applies_to' => 'brand', 'target_id' => '01KCXNKN0WN000000000000000'], ['target_id']],
    [['scope_type' => 'store', 'scope_id' => '01KCXNKN0WN000000000000000'], ['scope_id']],
]);

it('keeps city heads to rules of their own cities', function (): void {
    $store = priceStore();
    $other = City::factory()->live()->create(['code' => 'DEL']);
    [$all, $theirs] = [PriceRule::factory()->create(), PriceRule::factory()->create(['scope_type' => 'city', 'scope_id' => $other->id])];
    $head = storeStaff('city_head', 'city', [$store->city_id]);

    $head->postJson(RULES, ruleBody(['applies_to' => 'category', 'target_id' => shelf()->id]))->assertForbidden();
    $head->postJson(RULES, ruleBody(['scope_type' => 'city', 'scope_id' => $other->id]))->assertForbidden();
    $mine = $head->postJson(RULES, ruleBody(['scope_type' => 'city', 'scope_id' => $store->city_id]))->assertCreated()->assertJsonPath('data.scope_name', 'Bengaluru')->json('data.id');
    $head->postJson(RULES, ruleBody(['scope_type' => 'store', 'scope_id' => $store->id]))->assertCreated();

    expect($head->getJson(RULES)->assertOk()->json('data.*.can_change'))->toBe([true, true, false]);
    $head->getJson(RULES."/{$theirs->id}")->assertNotFound();
    $head->deleteJson(RULES."/{$theirs->id}")->assertNotFound();
    $head->deleteJson(RULES."/{$all->id}")->assertForbidden();
    // Nor move an own rule to somewhere else.
    $head->patchJson(RULES."/{$mine}", ruleBody(['version' => 1]))->assertForbidden();
});

it('changes many prices in the background, part by part', function (): void {
    config(['pricing.prices_at_once' => 2]);
    [$one, $two] = [priceStore(), priceStore()];
    $sizes = [packOf(), packOf(name: 'Curd'), packOf(name: 'Paneer')];
    Queue::fake([RunPriceUpdate::class]);
    $staff = storeStaff('admin');

    $rule = $staff->postJson(RULES, ruleBody())->assertCreated()->assertJsonPath('data.progress', ['done' => 0, 'total' => 3])->json('data.id');
    Queue::assertPushed(RunPriceUpdate::class, 1);
    expect(StorePrice::query()->count())->toBe(0);

    app()->call([new RunPriceUpdate(PriceUpdate::query()->sole()->id), 'handle']);
    $staff->getJson(RULES."/{$rule}")->assertOk()->assertJsonPath('data.progress', null)->assertJsonPath('data.prices', 6);
    expect(PriceUpdate::query()->sole()->changed)->toBe(6)->and(storePrice($two, $sizes[2])->price_paise)->toBe(4500)->and(storePrice($one, $sizes[0])->updated_by_name)->toBe('Ravi Kumar');
});

it('prices new products, moved categories and new stores by itself', function (): void {
    $store = priceStore();
    $staff = catalogStaff('super_admin');
    $shelf = shelf();
    $staff->postJson(RULES, ruleBody(['applies_to' => 'category', 'target_id' => $shelf->id]))->assertCreated();

    $product = $staff->postJson(PRODUCTS, activeBody())->assertCreated()->json('data');
    $size = ProductVariant::query()->findOrFail($product['pack_sizes'][0]['id']);
    expect(storePrice($store, $size)->price_paise)->toBe(2520);

    app(FollowNewStores::class)->storeAdded(($new = priceStore())->id);
    expect(storePrice($new, $size)->price_paise)->toBe(2520);
});

it('takes the price of an MRP only brand from the MRP, also when the brand changes its rule', function (): void {
    $store = priceStore();
    $brand = brandWith('up_to_mrp');
    $size = packOf(5000, ['brand_id' => $brand->id]);
    $staff = storeStaff('super_admin');
    setPrice($staff, $store, $size, 4000);
    $form = $staff->getJson("/admin/v1/catalog/brands/{$brand->id}")->assertOk()->json('data');
    $save = function (array $fields) use ($staff, &$form): void {
        $form = $staff->patchJson("/admin/v1/catalog/brands/{$form['id']}", [...array_intersect_key($form, array_flip(['name', 'status', 'version', 'price_rule', 'max_discount_percent'])), 'registered' => false, ...$fields])->assertOk()->json('data');
    };

    $save(['price_rule' => 'mrp_only']);
    expect(storePrice($store, $size)->price_paise)->toBe(5000)->and(storePrice($store, $size)->origin->value)->toBe('brand');
    $save(['price_rule' => 'up_to_mrp']);
    expect(storePrice($store, $size)->price_paise)->toBe(5000)->and(storePrice($store, $size)->origin->value)->toBe('hand');
});

it('keeps the limits for vendors with staff of all cities', function (): void {
    $limits = '/admin/v1/pricing/vendor-limits';
    $category = shelf();
    $staff = storeStaff('admin');
    $default = $staff->getJson($limits)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.category_id', null)->assertJsonPath('data.0.max_discount_percent', 60)->json('data.0.id');

    $own = $staff->postJson($limits, ['category_id' => $category->id, 'max_discount_percent' => 30])->assertCreated()->assertJsonPath('data.category_name', 'Milk')->json('data.id');
    $staff->postJson($limits, ['category_id' => $category->id, 'max_discount_percent' => 40])->assertStatus(409)->assertJsonPath('code', 'PRICE_LIMIT_EXISTS');
    $staff->patchJson("{$limits}/{$own}", ['max_discount_percent' => 35, 'version' => 1])->assertOk()->assertJsonPath('data.version', 2);
    $staff->patchJson("{$limits}/{$own}", ['max_discount_percent' => 36, 'version' => 1])->assertStatus(409)->assertJsonPath('code', 'PRICE_LIMIT_VERSION_CONFLICT');
    $staff->deleteJson("{$limits}/{$own}")->assertNoContent();
    $staff->deleteJson("{$limits}/{$default}")->assertStatus(409)->assertJsonPath('code', 'PRICE_LIMIT_IS_DEFAULT');
    expect(AuditEntry::query()->where('subject_type', 'price_limit')->count())->toBe(3);

    storeStaff('city_head', 'city', [priceCity()->id])->patchJson("{$limits}/{$default}", ['max_discount_percent' => 50, 'version' => 1])->assertForbidden();
});
