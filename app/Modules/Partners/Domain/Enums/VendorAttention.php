<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Enums;

use App\Modules\Partners\Domain\Models\Vendor;
use App\Support\OpeningHours\OpeningCalendar;
use Illuminate\Support\Carbon;

/** The one line under the status in the vendors list: what staff should look at first. */
enum VendorAttention: string
{
    case Suspended = 'suspended';
    case LicenceEnded = 'licence_ended';
    case LicenceEnding = 'licence_ending';
    case NoLocation = 'no_location';
    case NoLocationOpen = 'no_location_open';
    case SomeLocationsNotOpen = 'some_locations_not_open';

    public const LICENCE_WARNING_DAYS = 30;

    /** Most urgent first; null when all is fine. */
    public static function for(Vendor $vendor, int $locations, int $openLocations): ?self
    {
        $ends = $vendor->nextLicenceEnd()?->toDateString();
        $today = OpeningCalendar::today();
        $ownLocations = $vendor->delivery_mode->usesOwnLocations();

        return match (true) {
            $vendor->status === VendorStatus::Suspended => self::Suspended,
            $ends !== null && $ends < $today => self::LicenceEnded,
            $ends !== null && $ends <= Carbon::parse($today)->addDays(self::LICENCE_WARNING_DAYS)->toDateString() => self::LicenceEnding,
            $locations === 0 => self::NoLocation,
            $ownLocations && $openLocations === 0 => self::NoLocationOpen,
            $ownLocations && $openLocations < $locations => self::SomeLocationsNotOpen,
            default => null,
        };
    }
}
