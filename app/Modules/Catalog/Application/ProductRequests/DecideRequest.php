<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\ProductRequests;

use App\Modules\Catalog\Application\Shared\CatalogAudit;
use App\Modules\Catalog\Domain\Enums\ProductRequestDecision;
use App\Modules\Catalog\Domain\Enums\ProductRequestRejectReason;
use App\Modules\Catalog\Domain\Enums\ProductRequestStatus;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Identity\Contracts\CurrentStaffMember;

/**
 * The only place where staff close a request, and it happens once. open() locks the row, so of two people the second
 * waits and then gets a 409. A repeat of the own decision (double click, lost answer) is no error: it changes nothing
 * and the caller answers with what is saved.
 */
final class DecideRequest
{
    public function __construct(
        private readonly CurrentStaffMember $staff,
        private readonly CatalogAudit $audit,
    ) {}

    /** @throws ProductRequestException when someone else decided, or the vendor took it back */
    public function isRepeat(VendorProductRequest $request, ProductRequestDecision $decision, ?string $productId = null): bool
    {
        if ($request->status === ProductRequestStatus::Waiting) {
            return false;
        }
        if ($request->decision === $decision && $request->decided_by_id === $this->staff->id() && ($productId === null || $productId === $request->product_id)) {
            return true;
        }

        throw ProductRequestException::alreadyDecided($request);
    }

    /** Call it inside the transaction of the decision. Null = this decision is saved already. */
    public function open(VendorProductRequest $request, ProductRequestDecision $decision, ?string $productId = null): ?VendorProductRequest
    {
        $locked = VendorProductRequest::query()->lockForUpdate()->findOrFail($request->id);

        return $this->isRepeat($locked, $decision, $productId) ? null : $locked->load(['sizes', 'photos']);
    }

    public function close(
        VendorProductRequest $locked,
        ProductRequestDecision $decision,
        ?Product $product = null,
        ?ProductRequestRejectReason $reason = null,
        ?string $message = null,
    ): void {
        $locked->fill([
            'status' => $decision->status(),
            'decision' => $decision,
            'product_id' => $product?->id,
            'reject_reason' => $reason,
            'message' => $message,
            'decided_by_id' => $this->staff->id(),
            'decided_by_name' => $this->staff->name(),
            'decided_at' => now(),
        ])->save();

        $this->audit->record('product_request.'.$decision->status()->value, 'product_request', $locked->id,
            ['status' => ProductRequestStatus::Waiting->value],
            array_filter([
                'status' => $locked->status->value,
                'number' => $locked->displayNumber(),
                'decision' => $decision->value,
                'product' => $product === null ? null : "{$product->displayNumber()} {$product->name}",
                'reject_reason' => $reason?->label(),
                'message' => $message,
            ]));
    }
}
