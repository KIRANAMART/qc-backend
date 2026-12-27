<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources;

use App\Modules\Pricing\Application\Prices\StorePriceView;
use Illuminate\Http\Request;

/** A row of the store price list. */
final class StorePriceListItemResource extends StorePriceResource
{
    /** @param  array{thumb: string, card: string, full: string}|null  $picture */
    public function __construct(StorePriceView $resource, private readonly ?array $picture = null)
    {
        parent::__construct($resource);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return ['pack_size' => new PackSizeResource([$this->resource->packSize, $this->picture]), ...parent::toArray($request)];
    }
}
