<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Partners\Application\Applications\SubmitApplication;
use App\Modules\Partners\Domain\Enums\AddressProofType;
use App\Modules\Partners\Domain\Enums\BusinessType;
use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Enums\DocumentMark;
use App\Modules\Partners\Domain\Enums\ProductGroup;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Partners\Domain\Models\VendorApplicationDocument;
use App\Modules\Stores\Domain\Models\City;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A filled-in draft of a shop in Karnataka. All numbers are made up.
 *
 * @extends Factory<VendorApplication>
 */
final class VendorApplicationFactory extends Factory
{
    protected $model = VendorApplication::class;

    public function definition(): array
    {
        $pan = strtoupper(fake()->unique()->bothify('?????####?'));

        return [
            'shop_name' => 'Shop '.fake()->unique()->lexify('??????'),
            'legal_name' => 'Sri Lakshmi Stores',
            'business_type' => BusinessType::Proprietorship,
            'city_id' => City::factory(),
            'building_street' => '18, 4th Cross',
            'area' => 'Jayanagar',
            'pincode' => '560011',
            'sells' => [ProductGroup::Grocery, ProductGroup::Dairy],
            'delivery_mode' => DeliveryMode::OwnDelivery,
            'owner_name' => 'Lakshmi Rao',
            'owner_phone' => '+91'.fake()->unique()->numerify('9#########'),
            'owner_email' => fake()->unique()->safeEmail(),
            'gstin' => "29{$pan}1Z5",
            'pan' => $pan,
            'fssai_number' => '11226999000123',
            'fssai_valid_until' => now()->addYear()->toDateString(),
            'address_proof_type' => AddressProofType::ElectricityBill,
            'bank_account_name' => 'Lakshmi Rao',
            'bank_account_number' => '000012344321',
            'bank_ifsc' => 'TEST0000000',
        ];
    }

    /** With every file it needs. */
    public function withDocuments(DocumentMark $mark = DocumentMark::ToCheck): self
    {
        return $this->afterCreating(function (VendorApplication $application) use ($mark): void {
            foreach ($application->requiredDocuments() as $type) {
                $document = VendorApplicationDocument::query()->create([
                    'application_id' => $application->id,
                    'type' => $type,
                    'file_name' => str_replace('_', '-', $type->value).'.pdf',
                    'mime_type' => 'application/pdf',
                    'size_bytes' => 820_000,
                    'storage_key' => "vendor-applications/{$application->id}/{$type->value}.pdf",
                    'uploaded_at' => now(),
                ]);
                $document->markAs($mark, null, 'Ravi Kumar');
            }
        });
    }

    /** Sent by the vendor with all files, so it waits for a decision. */
    public function submitted(DocumentMark $mark = DocumentMark::ToCheck): self
    {
        return $this->withDocuments($mark)->afterCreating(function (VendorApplication $application): void {
            app(SubmitApplication::class)($application);
            $application->refresh();
        });
    }

    public function sellingMedicines(): self
    {
        return $this->state([
            'sells' => [ProductGroup::Grocery, ProductGroup::BasicMedicines],
            'drug_licence_number' => 'KA-TEST-000123',
            'drug_licence_valid_until' => now()->addYear()->toDateString(),
        ]);
    }
}
