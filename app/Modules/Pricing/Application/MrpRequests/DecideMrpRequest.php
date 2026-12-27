<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\MrpRequests;

use App\Modules\Catalog\Contracts\PackSizes\ChangesMrp;
use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Pricing\Application\VendorPrices\TellVendorAboutPrices;
use App\Modules\Pricing\Domain\Enums\MrpRejectReason;
use App\Modules\Pricing\Domain\Enums\MrpRequestStatus;
use App\Modules\Pricing\Domain\Models\MrpRequest;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/** Approve or reject, exactly once. A new MRP counts for everybody, but no price goes up by itself. */
final class DecideMrpRequest
{
    public function __construct(
        private readonly FindsPackSizes $packSizes,
        private readonly ChangesMrp $mrp,
        private readonly CurrentStaffMember $staff,
        private readonly RecordAudit $audit,
        private readonly TellVendorAboutPrices $tell,
    ) {}

    /** The other vendors that ask for the same MRP get their answer too. */
    public function approve(MrpRequest $request): MrpRequest
    {
        return DB::transaction(function () use ($request): MrpRequest {
            $same = MrpRequest::query()->where('pack_size_id', $request->pack_size_id)->where('mrp_paise', $request->mrp_paise)->where('status', MrpRequestStatus::Waiting)->orderBy('id')->lockForUpdate()->get();
            $request = $same->firstWhere('id', $request->id) ?? throw MrpRequestException::decided($request->refresh());
            $packSize = $this->packSizes->byIds([$request->pack_size_id])[$request->pack_size_id] ?? throw new ModelNotFoundException;
            if ((int) $packSize->mrpPaise > $request->mrp_paise) {
                throw MrpRequestException::notHigher((int) $packSize->mrpPaise);
            }
            if ($packSize->mrpPaise !== $request->mrp_paise) {
                $this->mrp->to($packSize->id, $request->mrp_paise);
            }
            foreach ($same as $one) {
                $this->decide($one, MrpRequestStatus::Approved);
                $this->tell->mrpApproved($one, $packSize->label());
            }

            return $request;
        });
    }

    public function reject(MrpRequest $request, MrpRejectReason $reason, ?string $message): MrpRequest
    {
        return DB::transaction(function () use ($request, $reason, $message): MrpRequest {
            $request = MrpRequest::query()->lockForUpdate()->findOrFail($request->id);
            if ($request->status !== MrpRequestStatus::Waiting) {
                throw MrpRequestException::decided($request);
            }
            $this->decide($request, MrpRequestStatus::Rejected, $reason, $message);
            $label = ($this->packSizes->byIds([$request->pack_size_id])[$request->pack_size_id] ?? null)?->label() ?? $request->displayNumber();
            $this->tell->mrpRejected($request, $label, $reason);

            return $request;
        });
    }

    private function decide(MrpRequest $request, MrpRequestStatus $status, ?MrpRejectReason $reason = null, ?string $message = null): void
    {
        $request->update([
            'status' => $status, 'reject_reason' => $reason, 'message' => $message,
            'decided_by_id' => $this->staff->id(), 'decided_by_name' => $this->staff->name(), 'decided_at' => now(),
        ]);
        $this->audit->record('pricing', "mrp_request.{$status->value}", 'mrp_request', $request->id, ['status' => MrpRequestStatus::Waiting->value],
            ['status' => $status->value, 'number' => $request->displayNumber(), 'mrp_paise' => $request->mrp_paise, 'reject_reason' => $reason?->value], $message);
    }
}
