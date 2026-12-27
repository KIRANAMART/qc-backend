<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\MrpRequests;

use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Partners\Contracts\VendorShop;
use App\Modules\Pricing\Domain\Models\MrpRequest;

final readonly class MrpRequestView
{
    /**
     * @param  array{thumb: string, card: string, full: string}|null  $picture
     * @param  list<string>  $alsoAskedBy  shops that wait for the same MRP
     */
    public function __construct(
        public MrpRequest $request,
        public ?PackSize $packSize,
        public ?VendorShop $vendor,
        public ?array $picture,
        public array $alsoAskedBy,
    ) {}
}
