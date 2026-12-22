<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain;

use App\Modules\Partners\Domain\Enums\ChangeItem;
use App\Modules\Partners\Domain\Enums\ChangeReason;

/** One thing the vendor must fix. The vendor sees the reason and the message word for word. */
final readonly class RequestedChange
{
    public function __construct(
        public ChangeItem $item,
        public ChangeReason $reason,
        public ?string $message,
    ) {}

    /** @param  array{item: string, reason: string, message?: string|null}  $row */
    public static function fromArray(array $row): self
    {
        return new self(ChangeItem::from($row['item']), ChangeReason::from($row['reason']), $row['message'] ?? null);
    }

    /** @return array{item: string, reason: string, message: string|null} */
    public function toArray(): array
    {
        return ['item' => $this->item->value, 'reason' => $this->reason->value, 'message' => $this->message];
    }
}
