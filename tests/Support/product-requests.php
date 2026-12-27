<?php

declare(strict_types=1);

use App\Modules\Catalog\Application\Media\ImageFiles;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Identity\Domain\Models\VendorUser;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

const REQUESTS = '/admin/v1/catalog/product-requests';

/**
 * What is saved when a vendor sends a product (KAN-409): 500 ml and 1 l of a packed milk with one photo, for one location.
 *
 * @param  array<string, mixed>  $fields  columns
 * @param  list<array<string, mixed>>|null  $sizes
 * @param  list<string>|null  $photos  files
 */
function vendorRequest(array $fields = [], ?array $sizes = null, ?array $photos = null, ?Vendor $vendor = null): VendorProductRequest
{
    $vendor ??= Vendor::factory()->create(['shop_name' => 'Shetty Fresh']);
    $owner = VendorUser::query()->where('vendor_id', $vendor->id)->first() ?? VendorUser::factory()->owner()->forVendor($vendor->id)->create();
    $locations = VendorLocation::query()->where('vendor_id', $vendor->id)->pluck('id')->all();

    $request = VendorProductRequest::factory()->create([
        'vendor_id' => $vendor->id,
        'location_ids' => $locations === [] ? [VendorLocation::factory()->create(['vendor_id' => $vendor->id])->id] : $locations,
        'sent_by_id' => $owner->id,
        'sent_by_name' => $owner->name,
        'name' => 'Farm milk',
        'category_id' => $fields['category_id'] ?? shelf()->id,
        'food_type' => 'veg',
        'storage' => 'chilled',
        'shelf_life' => 2,
        'country_of_origin' => 'in',
        'label_maker' => 'Test Dairy, 1 Main Road, Pune 411001',
        'label_care' => 'care@dairy.example',
        'label_fssai' => '10012011000123',
        'label_ingredients' => 'Milk.',
        ...$fields,
    ]);
    foreach ($sizes ?? [['size' => 500, 'unit' => 'ml', 'mrp_paise' => 3000], ['size' => 1, 'unit' => 'l', 'mrp_paise' => 5800]] as $position => $size) {
        $request->sizes()->create(['position' => $position + 1, 'barcode' => null, ...$size]);
    }
    foreach ($photos ?? [pictureFile()] as $position => $contents) {
        [$width, $height] = (array) getimagesizefromstring($contents);
        $id = strtolower((string) Str::ulid());
        $key = ImageFiles::requestPhotoKey($vendor->id, $id);
        Storage::disk('local')->put($key, $contents);
        $request->photos()->create([
            'id' => $id, 'position' => $position + 1, 'kind' => $position === 0 ? 'front' : 'back', 'file_name' => 'photo-'.($position + 1).'.jpg', 'storage_key' => $key,
            'mime_type' => 'image/jpeg', 'width' => $width, 'height' => $height, 'size_bytes' => strlen($contents), 'checksum' => hash('sha256', $contents),
        ]);
    }

    return $request->load(['sizes', 'photos']);
}

/** The approve form, filled in with what the vendor sent. */
function approveBody(VendorProductRequest $request, array $overrides = []): array
{
    $body = activeBody([
        'name' => $request->name,
        'category_id' => $request->category_id,
        'brand_id' => null,
        'unbranded' => true,
        'pack_sizes' => $request->sizes->map(fn ($size): array => packSize([
            'request_size_id' => $size->id, 'size' => $size->size, 'unit' => $size->unit->value, 'mrp_paise' => $size->mrp_paise, 'barcode' => $size->barcode,
        ]))->all(),
        'images' => $request->photos->map(fn ($photo): array => ['image_id' => $photo->id])->all(),
        ...$overrides,
    ]);
    unset($body['status']);

    return $body;
}

/** The merge dialog. $picks: place of a size => pack size id, or null to add it. */
function mergeBody(VendorProductRequest $request, string $productId, array $picks, array $overrides = []): array
{
    return [
        'product_id' => $productId,
        'sizes' => $request->sizes->values()->map(fn ($size, int $index): array => ['request_size_id' => $size->id, 'pack_size_id' => $picks[$index] ?? null])->all(),
        ...$overrides,
    ];
}
