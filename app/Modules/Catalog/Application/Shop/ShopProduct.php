<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

use App\Modules\Catalog\Application\Media\ImageSummary;
use App\Modules\Catalog\Domain\Models\Product;
use Illuminate\Support\Str;

/** A product as customers see it at a place, enough for a card and its size sheet. */
final readonly class ShopProduct
{
    /**
     * @param  string|null  $foodType  veg, non_veg
     * @param  list<ShopSize>  $sizes  sold at the place, small to large; empty = not sold there
     */
    public function __construct(
        public Product $product,
        public ?ImageSummary $image,
        public ?string $foodType,
        public array $sizes,
        /** The size a customer searched for goes on the card, also when it is sold out. */
        public ?string $wantedSizeId = null,
    ) {}

    /** The last part of its address: "amul-toned-milk-pr-000482". Only the number at the end counts. */
    public function slug(): string
    {
        return Str::slug("{$this->product->name} {$this->product->displayNumber()}");
    }

    public function onCard(): ?ShopSize
    {
        $wanted = $this->wantedSizeId === null ? null : array_find($this->sizes, fn (ShopSize $size): bool => $size->packSize->id === $this->wantedSizeId);

        return $wanted ?? $this->usualOnCard();
    }

    public function inStock(): bool
    {
        return $this->usualOnCard()?->inStock() ?? false;
    }

    private function usualOnCard(): ?ShopSize
    {
        return $this->sizes === [] ? null : SizeOrder::onCard($this->sizes, fn (ShopSize $size): bool => $size->inStock());
    }
}
