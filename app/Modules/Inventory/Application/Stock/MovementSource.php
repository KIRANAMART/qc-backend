<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use App\Modules\Inventory\Domain\Enums\MovementType;

/** What a movement belongs to and who did it. */
final readonly class MovementSource
{
    /**
     * @param  string  $refType  like StockAdjustment::REF
     * @param  string|null  $actorName  null = the system
     */
    public function __construct(
        public MovementType $type,
        public string $refType,
        public string $refId,
        public string $refNumber,
        public ?string $actorId = null,
        public ?string $actorName = null,
        public ?string $approvedByName = null,
        public ?string $note = null,
    ) {}
}
