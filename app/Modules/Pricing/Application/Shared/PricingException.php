<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Shared;

use App\Http\Api\ProblemException;
use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Pricing\Domain\Models\PriceLimit;
use App\Modules\Pricing\Domain\Models\PriceRule;
use App\Support\Money\Rupees;

/** Business rule errors of prices, rules and limits (docs/pricing.md). */
final class PricingException extends ProblemException
{
    public static function aboveMrp(int $mrpPaise): self
    {
        return new self(409, 'PRICE_ABOVE_MRP', 'More than the MRP of '.Rupees::text($mrpPaise).'. Nobody may sell above MRP.', extensions: ['highest_price_paise' => $mrpPaise]);
    }

    public static function mrpOnly(PackSize $packSize): self
    {
        return new self(409, 'PRICE_MRP_ONLY', "{$packSize->brandName} is sold at MRP only, ".Rupees::text((int) $packSize->mrpPaise).'.', extensions: ['mrp_paise' => $packSize->mrpPaise]);
    }

    /** @param  string  $who  "Sunrise allows" or "KiranaMart allows" */
    public static function belowLimit(string $who, int $percent, int $lowestPaise): self
    {
        return new self(409, 'PRICE_BELOW_LIMIT', "{$who} at most {$percent}% off. The lowest price is ".Rupees::text($lowestPaise).'.', extensions: ['lowest_price_paise' => $lowestPaise]);
    }

    public static function noMrp(): self
    {
        return new self(409, 'PRICE_WITHOUT_MRP', 'This size has no MRP yet. Add it to the product first.');
    }

    /** @param  list<string>  $names  stores or products */
    public static function needsConfirmation(int $newPaise, array $names): self
    {
        return new self(409, 'PRICE_NEEDS_CONFIRMATION', 'The price moves by more than half to '.Rupees::text($newPaise).' for '.implode(', ', $names).'. Send it again with confirm_unusual if it is right.');
    }

    public static function changedByOthers(?string $name, ?int $pricePaise): self
    {
        return new self(409, 'PRICE_VERSION_CONFLICT', ($name ?? 'A rule').' changed this price a moment ago. Nothing was saved. Load the new price and try again.', extensions: ['price_paise' => $pricePaise]);
    }

    public static function listingNotFound(): self
    {
        return new self(404, 'LISTING_NOT_FOUND', 'You do not sell this product any more. Reload the page.');
    }

    public static function withoutRule(): self
    {
        return new self(409, 'PRICE_WITHOUT_RULE', 'No price rule fits this product here. Add a rule first.');
    }

    public static function withoutPrice(): self
    {
        return new self(409, 'PRICE_NOT_SET', 'This product has no price to copy.');
    }

    public static function ruleChangedByOthers(PriceRule $rule): self
    {
        return new self(409, 'PRICE_RULE_VERSION_CONFLICT', ($rule->updated_by_name ?? 'Someone else').' changed this rule. Reload it and try again.',
            extensions: ['changed_by' => $rule->updated_by_name, 'changed_at' => $rule->updated_at->toIso8601String()]);
    }

    public static function ruleExists(PriceRule $rule): self
    {
        return new self(409, 'PRICE_RULE_EXISTS', "The rule {$rule->name} is for the same products and stores. Change that one.", extensions: ['rule_id' => $rule->id]);
    }

    public static function limitExists(): self
    {
        return new self(409, 'PRICE_LIMIT_EXISTS', 'This category has a limit already. Change that one.');
    }

    public static function limitChangedByOthers(PriceLimit $limit): self
    {
        return new self(409, 'PRICE_LIMIT_VERSION_CONFLICT', ($limit->updated_by_name ?? 'Someone else').' changed this limit. Reload it and try again.');
    }

    public static function defaultLimit(): self
    {
        return new self(409, 'PRICE_LIMIT_IS_DEFAULT', 'The default limit can be changed, not deleted.');
    }
}
