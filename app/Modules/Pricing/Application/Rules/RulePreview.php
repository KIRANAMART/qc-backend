<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Rules;

use App\Modules\Pricing\Application\Prices\StorePriceWrite;

/** What would happen, before anything is saved. */
final class RulePreview
{
    /** Pack sizes times stores the rule is for. */
    public int $prices = 0;

    public int $up = 0;

    public int $down = 0;

    /** Had no price before, so they go on sale. */
    public int $first = 0;

    /** Set by hand, so the rule leaves them alone. */
    public int $byHand = 0;

    public int $belowCost = 0;

    /** The rule adds to the buying cost, but it is not known, so the price is the MRP. */
    public int $withoutCost = 0;

    /** Kept as set by hand, because no other rule fits. */
    public int $withoutRule = 0;

    /** @var array<string, string> rule id => name of rules that take over */
    public array $followedBy = [];

    /** @var list<StorePriceWrite> up to 3 prices that change */
    public array $examples = [];
}
