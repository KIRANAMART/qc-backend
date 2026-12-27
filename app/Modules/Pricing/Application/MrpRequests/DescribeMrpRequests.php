<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\MrpRequests;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Partners\Contracts\FindsVendorShops;
use App\Modules\Pricing\Domain\Enums\MrpRequestStatus;
use App\Modules\Pricing\Domain\Models\MrpRequest;

final class DescribeMrpRequests
{
    public function __construct(
        private readonly FindsPackSizes $packSizes,
        private readonly FindsVendorShops $shops,
    ) {}

    public function one(MrpRequest $request): MrpRequestView
    {
        return $this->many([$request])[0];
    }

    /**
     * @param  iterable<MrpRequest>  $requests
     * @return list<MrpRequestView>
     */
    public function many(iterable $requests): array
    {
        $requests = collect($requests);
        $ids = array_values($requests->pluck('pack_size_id')->unique()->all());
        [$packSizes, $pictures] = [$this->packSizes->byIds($ids), $this->packSizes->pictures($ids)];
        $waiting = MrpRequest::query()->where('status', MrpRequestStatus::Waiting)->whereIn('pack_size_id', $ids)->orderBy('number')->get();
        $shops = $this->shops->byIds(array_values($requests->concat($waiting)->pluck('vendor_id')->unique()->all()));

        return array_values($requests->map(fn (MrpRequest $request): MrpRequestView => new MrpRequestView(
            $request, $packSizes[$request->pack_size_id] ?? null, $shops[$request->vendor_id] ?? null, $pictures[$request->pack_size_id] ?? null,
            $request->status !== MrpRequestStatus::Waiting ? [] : array_values($waiting
                ->filter(fn (MrpRequest $other): bool => $other->id !== $request->id && $other->pack_size_id === $request->pack_size_id && $other->mrp_paise === $request->mrp_paise)
                ->map(fn (MrpRequest $other): string => ($shops[$other->vendor_id] ?? null)->name ?? '')->filter()->all()),
        ))->all());
    }
}
