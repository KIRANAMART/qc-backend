<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\VendorPrices;

use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Pricing\Application\Shared\PricingException;
use App\Modules\Pricing\Domain\Models\PriceLimit;
use App\Modules\Pricing\Domain\PriceMath;

/** How low vendors may go: the limit of the closest category, else the default, or the brand when that is stricter. */
final class VendorPriceLimits
{
    /** @var array<string, int>|null category id ('' = default) => percent */
    private ?array $limits = null;

    /** @return array{percent: int, by_brand: bool} */
    public function of(PackSize $packSize): array
    {
        $this->limits ??= PriceLimit::query()->toBase()->get(['category_id', 'max_discount_percent'])
            ->mapWithKeys(fn (object $limit): array => [(string) ($limit->category_id ?? '') => (int) ($limit->max_discount_percent ?? 0)])->all();
        $percent = $this->limits[''] ?? 90;
        foreach ($packSize->categoryIds as $id) {
            if (isset($this->limits[$id])) {
                $percent = $this->limits[$id];
                break;
            }
        }
        $byBrand = $packSize->maxDiscountPercent !== null && $packSize->maxDiscountPercent <= $percent;

        return ['percent' => $byBrand ? (int) $packSize->maxDiscountPercent : $percent, 'by_brand' => $byBrand];
    }

    public function lowest(PackSize $packSize): ?int
    {
        return match (true) {
            $packSize->mrpPaise === null => null,
            $packSize->soldAtMrpOnly() => $packSize->mrpPaise,
            default => PriceMath::lowest($packSize->mrpPaise, $this->of($packSize)['percent']),
        };
    }

    /** @throws PricingException */
    public function check(PackSize $packSize, int $pricePaise): void
    {
        $mrp = $packSize->mrpPaise ?? throw PricingException::noMrp();
        if ($pricePaise > $mrp) {
            throw PricingException::aboveMrp($mrp);
        }
        if ($packSize->soldAtMrpOnly() && $pricePaise !== $mrp) {
            throw PricingException::mrpOnly($packSize);
        }
        $limit = $this->of($packSize);
        $lowest = PriceMath::lowest($mrp, $limit['percent']);
        if ($pricePaise < $lowest) {
            throw PricingException::belowLimit($limit['by_brand'] ? "{$packSize->brandName} allows" : 'KiranaMart allows', $limit['percent'], $lowest);
        }
    }
}
