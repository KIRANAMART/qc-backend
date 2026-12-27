<?php

declare(strict_types=1);

use App\Modules\Catalog\Contracts\Listings\CountsOpenListingOrders;
use App\Modules\Catalog\Contracts\Listings\FindsListingPrices;
use App\Modules\Catalog\Contracts\Listings\FindsListingStock;
use App\Modules\Catalog\Contracts\Listings\MarksListingsReady;
use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Support\Outbox\OutboxMessage;
use Tests\TestCase;

const LISTINGS = '/vendor/v1/catalog/listings';

/** An active milk of 500 ml that every vendor of the factory may sell. */
function milk(string $name = 'Toned milk', array $fields = []): Product
{
    $product = Product::factory()->create(['name' => $name, 'category_id' => shelf()->id, 'brand_id' => Brand::factory()->create(['name' => 'Farm '.fake()->unique()->lexify('?????')])->id, ...$fields]);
    $product->variants()->update(['unit' => 'ml']);

    return $product->load('variants');
}

/** A listing saved straight in the table, without price and stock unless they are given. */
function listing(Vendor $vendor, Product $product, ?VendorLocation $location, ?int $price = null, ?int $stock = null, array $fields = []): VendorListing
{
    $listing = VendorListing::query()->create([
        'vendor_id' => $vendor->id, 'location_id' => $location?->id, 'variant_id' => $product->variants()->firstOrFail()->id, ...$fields,
    ]);
    if ($price !== null) {
        listingNumbers()->prices[$listing->id] = $price;
        app(MarksListingsReady::class)->priceSet([$listing->id]);
    }
    if ($stock !== null) {
        listingNumbers()->stock[$listing->id] = $stock;
        app(MarksListingsReady::class)->stockCounted([$listing->id]);
    }

    return $listing->refresh();
}

/** Stand-in for the modules Pricing, Inventory and Orders: listing id => number. */
function listingNumbers(): object
{
    if (! app()->bound('test.listing-numbers')) {
        $numbers = new class implements CountsOpenListingOrders, FindsListingPrices, FindsListingStock
        {
            /** @var array<string, int> */
            public array $prices = [];

            /** @var array<string, int> */
            public array $stock = [];

            /** @var array<string, int> */
            public array $orders = [];

            public ?string $askedStore = null;

            public string $asks = '';

            public function of(array $listingIds, ?string $storeId = null): array
            {
                return [];
            }
        };
        app()->instance('test.listing-numbers', $numbers);
        $part = fn (string $name): object => new class($numbers, $name) implements CountsOpenListingOrders, FindsListingPrices, FindsListingStock
        {
            public function __construct(private object $numbers, private string $name) {}

            public function of(array $listingIds, ?string $storeId = null): array
            {
                if ($storeId !== null) {
                    $this->numbers->askedStore = $storeId;
                }

                return array_intersect_key($this->numbers->{$this->name}, array_flip($listingIds));
            }
        };
        app()->instance(FindsListingPrices::class, $part('prices'));
        app()->instance(FindsListingStock::class, $part('stock'));
        app()->instance(CountsOpenListingOrders::class, $part('orders'));
    }

    return app('test.listing-numbers');
}

/** @return list<array<string, mixed>> payloads of vendor_listings_changed, oldest first */
function listingEvents(): array
{
    return OutboxMessage::query()->where('type', 'catalog.vendor_listings_changed.v1')->orderBy('id')->get()->map(fn (OutboxMessage $event): array => $event->payload)->all();
}

/** Uploads and checks a photo of a pack as a vendor. Returns the id of the upload. */
function vendorPhoto(TestCase $vendor, ?string $contents = null): string
{
    $link = $vendor->postJson('/vendor/v1/catalog/product-requests/uploads', ['file_name' => 'front.jpg', 'content_type' => 'image/jpeg', 'size_bytes' => 1000])->assertCreated()->json('data');
    test()->call('PUT', $link['url'], content: $contents ?? pictureFile())->assertSuccessful();

    return $vendor->postJson("/vendor/v1/catalog/product-requests/uploads/{$link['id']}/complete")->assertOk()->json('data.id');
}
