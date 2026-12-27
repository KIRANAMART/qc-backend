<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Enums;

enum RuleScope: string
{
    case All = 'all';
    case City = 'city';
    case Store = 'store';
}
