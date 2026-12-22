<?php

declare(strict_types=1);

use App\Modules\Partners\Domain\Enums\DocumentType;
use App\Modules\Partners\Domain\Enums\ProductGroup;
use App\Modules\Partners\Domain\Enums\VendorApplicationStatus as Status;

/*
 * The state machine of a vendor application (KAN-335), every pair of statuses.
 */
$allowed = [
    'draft' => ['submitted'],
    'submitted' => ['changes_requested', 'approved', 'rejected'],
    'changes_requested' => ['submitted'],
    'approved' => [],
    'rejected' => [],
];

$pairs = [];
foreach (Status::cases() as $from) {
    foreach (Status::cases() as $to) {
        $pairs["{$from->value} to {$to->value}"] = [$from, $to, in_array($to->value, $allowed[$from->value], true)];
    }
}

it('allows only the steps of the state machine', function (Status $from, Status $to, bool $possible): void {
    expect($from->canBecome($to))->toBe($possible);
})->with($pairs);

it('knows the final statuses', function (): void {
    expect(array_values(array_filter(Status::cases(), fn (Status $status): bool => $status->isFinal())))
        ->toBe([Status::Approved, Status::Rejected]);
});

it('asks for licences by what the business sells', function (array $sells, array $licences): void {
    $always = [DocumentType::GstCertificate, DocumentType::PanCard, DocumentType::BankProof, DocumentType::AddressProof];

    expect(DocumentType::requiredFor($sells))->toEqualCanonicalizing([...$always, ...$licences]);
})->with([
    'food' => [[ProductGroup::Dairy], [DocumentType::FssaiLicence]],
    'medicines only' => [[ProductGroup::BasicMedicines], [DocumentType::DrugLicence]],
    'both' => [[ProductGroup::Grocery, ProductGroup::BasicMedicines], [DocumentType::FssaiLicence, DocumentType::DrugLicence]],
]);
