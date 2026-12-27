<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Enums;

enum RuleTarget: string
{
    case All = 'all';
    case Category = 'category';
    case Brand = 'brand';
}
