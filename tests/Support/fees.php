<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Payments\Contracts\ChecksOnlinePayments;
use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Domain\Models\DarkStore;

/*
 * Helpers of the tests for fees, commission and cash on delivery (KAN-442).
 */

require_once __DIR__.'/pricing.php';

const FEES = '/admin/v1/pricing/fees';

const COMMISSION = '/admin/v1/pricing/commission';

const COD = '/admin/v1/pricing/cod';

/** @return array<string, mixed> scope of a request body: all cities, a city or a store */
function feePlace(City|DarkStore|null $place): array
{
    return $place === null ? ['scope_type' => 'all'] : ['scope_type' => $place instanceof City ? 'city' : 'store', 'scope_id' => $place->id];
}

/** Body of a flat delivery fee, free from ₹249. */
function deliveryBody(City|DarkStore|null $place, int $version, int $feePaise = 3000, array $fields = []): array
{
    return [...feePlace($place), 'version' => $version, 'slabs' => [['from_paise' => 0, 'fee_paise' => $feePaise]], 'free_from_paise' => 24900, ...$fields];
}

/** Body of the default charges, with some changed. */
function chargesBody(City|DarkStore|null $place, int $version, array $fields = []): array
{
    return [...feePlace($place), 'version' => $version, 'small_cart_on' => true, 'small_cart_below_paise' => 9900, 'small_cart_fee_paise' => 2000, 'handling_on' => true, 'handling_fee_paise' => 500, ...$fields];
}

function delhi(): City
{
    return City::query()->where('code', 'DEL')->first() ?? City::factory()->live()->create(['name' => 'Delhi', 'code' => 'DEL']);
}

/** Payments module stand-in. */
function onlinePaymentIsLive(bool $live = true): void
{
    app()->instance(ChecksOnlinePayments::class, new class($live) implements ChecksOnlinePayments
    {
        public function __construct(private bool $live) {}

        public function areLive(?string $cityId = null): bool
        {
            return $this->live;
        }
    });
}

function lastAudit(string $action): AuditEntry
{
    return AuditEntry::query()->where('module', 'pricing')->where('action', $action)->orderByDesc('id')->firstOrFail();
}
