<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Rules;

use App\Modules\Pricing\Domain\Models\PriceRule;

final readonly class RuleView
{
    /**
     * @param  array{target: string|null, scope: string|null}  $names
     * @param  int  $prices  how many prices the rule sets now
     * @param  array{done: int, total: int}|null  $progress  pack sizes, while prices still change in the background
     */
    public function __construct(
        public PriceRule $rule,
        public array $names,
        public int $prices,
        public ?array $progress,
        public bool $mayChange,
    ) {}
}
