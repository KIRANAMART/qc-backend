<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Attributes;

use App\Modules\Catalog\Domain\Enums\AttributeOwner;
use App\Modules\Catalog\Domain\Enums\AttributeType;
use App\Modules\Catalog\Domain\Enums\AttributeUse;
use App\Modules\Catalog\Domain\Enums\CatalogStatus;

/** The checked fields of the shared create / edit panel (CAT-W1). */
final readonly class AttributeData
{
    /**
     * @param  list<string>  $categoryIds  main categories, only when used in main categories
     * @param  list<array{id: string|null, label: string}>  $values  in shop order, only for a choice; id null = new
     */
    public function __construct(
        public string $name,
        public AttributeType $type,
        public AttributeOwner $belongsTo,
        public AttributeUse $usedIn,
        public array $categoryIds,
        public bool $required,
        public CatalogStatus $status,
        public array $values,
    ) {}

    /** @return array{name: string, type: AttributeType, belongs_to: AttributeOwner, used_in: AttributeUse, required: bool, status: CatalogStatus} */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'type' => $this->type,
            'belongs_to' => $this->belongsTo,
            'used_in' => $this->usedIn,
            'required' => $this->required,
            'status' => $this->status,
        ];
    }
}
