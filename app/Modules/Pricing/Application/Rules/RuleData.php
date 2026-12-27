<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Rules;

use App\Modules\Pricing\Domain\Enums\Rounding;
use App\Modules\Pricing\Domain\Enums\RuleMethod;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Enums\RuleTarget;

final readonly class RuleData
{
    public function __construct(
        /** Null = we make one, like "Dairy, Bengaluru". */
        public ?string $name,
        public RuleTarget $appliesTo,
        public ?string $targetId,
        public RuleScope $scopeType,
        public ?string $scopeId,
        public RuleMethod $method,
        public int $percentBps,
        public Rounding $rounding,
        public bool $active,
    ) {}
}
