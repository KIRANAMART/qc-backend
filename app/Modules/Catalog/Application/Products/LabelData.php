<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Domain\Enums\LabelRole;

/** What is printed on the pack. */
final readonly class LabelData
{
    public function __construct(
        public ?LabelRole $role = null,
        public ?string $maker = null,
        public ?string $care = null,
        public ?string $importer = null,
        public ?string $fssai = null,
        public ?string $ingredients = null,
        public ?string $nutrition = null,
    ) {}

    /** @return array<string, LabelRole|string|null> the columns of catalog.products */
    public function columns(): array
    {
        return [
            'label_role' => $this->role,
            'label_maker' => $this->maker,
            'label_care' => $this->care,
            'label_importer' => $this->importer,
            'label_fssai' => $this->fssai,
            'label_ingredients' => $this->ingredients,
            'label_nutrition' => $this->nutrition,
        ];
    }

    /** The role alone is only the preselected choice of the form. */
    public function isEmpty(): bool
    {
        return array_filter([...$this->columns(), 'label_role' => null], fn (mixed $value): bool => $value !== null) === [];
    }
}
