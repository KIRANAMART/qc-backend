<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Quotes;

enum ChangeKind: string
{
    case Item = 'item';
    case DeliveryFee = 'delivery_fee';
    case SmallCartFee = 'small_cart_fee';
    case HandlingFee = 'handling_fee';
}
