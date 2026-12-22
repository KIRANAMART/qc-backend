<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Enums;

/** Why something must be changed. The vendor sees it. Other needs a message. */
enum ChangeReason: string
{
    case Unreadable = 'unreadable';
    case Expired = 'expired';
    case DetailsDoNotMatch = 'details_do_not_match';
    case WrongDocument = 'wrong_document';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Unreadable => 'Unreadable',
            self::Expired => 'Expired',
            self::DetailsDoNotMatch => 'Details do not match',
            self::WrongDocument => 'Wrong document',
            self::Other => 'Other',
        };
    }
}
