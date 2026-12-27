<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorRequests;

use App\Modules\Catalog\Domain\Enums\SoldAs;

/** The form "Request a new product". */
final readonly class RequestData
{
    /**
     * @param  array{food_type: string|null, storage: string|null, shelf_life: int|null, country_of_origin: string|null}  $answers  codes of the built in attributes
     * @param  array{label_maker: string|null, label_care: string|null, label_fssai: string|null, label_ingredients: string|null}  $label
     * @param  non-empty-list<WantedSize>  $sizes
     * @param  non-empty-list<PickedPhoto>  $photos  the first one is the main photo
     * @param  list<string>  $locationIds
     */
    public function __construct(
        public string $name,
        public ?string $brandName,
        public string $categoryId,
        public SoldAs $soldAs,
        public bool $noPrescriptionNeeded,
        public array $answers,
        public array $label,
        public array $sizes,
        public array $photos,
        public array $locationIds,
        public ?string $note,
    ) {}
}
