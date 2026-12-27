<?php

declare(strict_types=1);

use App\Modules\Partners\Contracts\ProductGroup;
use App\Modules\Partners\Domain\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-411: "About this seller" on the product page.
 */

uses(RefreshDatabase::class);

it('tells customers who a seller is, and nothing about tax, bank or people', function (): void {
    $vendor = Vendor::factory()->create(['shop_name' => 'Fresh Corner', 'drug_licence_number' => 'KA-1']);

    $this->getJson("/customer/v1/partners/sellers/{$vendor->id}")->assertOk()->assertExactJson(['data' => [
        'id' => $vendor->id,
        'shop_name' => 'Fresh Corner',
        'legal_name' => 'Shetty Fresh Foods LLP',
        'address' => ['building_street' => '18, 11th Main Road', 'area' => 'Jayanagar', 'pincode' => '560011'],
        'contact' => ['phone' => '+918000000012', 'email' => 'hello@example.com'],
        'fssai_number' => '11225999000456',
        'drug_licence_number' => null,
    ]]);

    $vendor->update(['sells' => [ProductGroup::BasicMedicines]]);
    $this->getJson("/customer/v1/partners/sellers/{$vendor->id}")->assertJsonPath('data.drug_licence_number', 'KA-1');
});

it('does not find a suspended or unknown vendor', function (): void {
    $vendor = Vendor::factory()->create(['status' => 'suspended']);

    $this->getJson("/customer/v1/partners/sellers/{$vendor->id}")->assertNotFound();
    $this->getJson('/customer/v1/partners/sellers/01kcxnkn0wn000000000000000')->assertNotFound();
});
