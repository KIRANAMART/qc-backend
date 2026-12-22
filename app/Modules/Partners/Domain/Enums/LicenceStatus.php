<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Enums;

use App\Support\OpeningHours\OpeningCalendar;
use DateTimeInterface;
use Illuminate\Support\Carbon;

/** Is a licence still valid today (Indian day)? Nothing stops by itself when it ends; our staff decide. */
enum LicenceStatus: string
{
    case Valid = 'valid';
    /** Ends within 30 days. */
    case Ending = 'ending';
    case Ended = 'ended';

    /** @param  DateTimeInterface  $validUntil  last day, included */
    public static function of(DateTimeInterface $validUntil): self
    {
        $last = $validUntil->format('Y-m-d');
        $today = OpeningCalendar::today();

        return match (true) {
            $last < $today => self::Ended,
            $last <= Carbon::parse($today)->addDays(VendorAttention::LICENCE_WARNING_DAYS)->toDateString() => self::Ending,
            default => self::Valid,
        };
    }
}
