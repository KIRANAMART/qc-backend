<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

/** One place where an image is used. */
final readonly class ImageUse
{
    /**
     * @param  'product'|'category'|'brand'  $type
     * @param  string|null  $number  PR-000482, products only
     * @param  int|null  $position  1 = main image, products only
     * @param  string|null  $packSize  "1 l" when it is shown only for that size
     */
    public function __construct(
        public string $type,
        public string $id,
        public string $name,
        public ?string $number = null,
        public ?int $position = null,
        public ?string $packSize = null,
    ) {}

    /** @return array{type: 'product'|'category'|'brand', id: string, name: string, number: string|null, position: int|null, pack_size: string|null} */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'id' => $this->id,
            'name' => $this->name,
            'number' => $this->number,
            'position' => $this->position,
            'pack_size' => $this->packSize,
        ];
    }
}
