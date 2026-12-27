<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Settings;

use App\Modules\Pricing\Domain\Enums\RuleScope;

/** All cities, one city or one store. */
final readonly class SettingPlace
{
    public function __construct(
        public RuleScope $type,
        public ?string $id,
        /** Null = all cities. */
        public ?string $name,
        /** BLR or BLR-01 */
        public ?string $code,
        /** The city itself, or the city of the store. */
        public ?string $cityId,
        /** City only: false = coming soon. */
        public ?bool $live = null,
    ) {}

    public function storeId(): ?string
    {
        return $this->type === RuleScope::Store ? $this->id : null;
    }
}
