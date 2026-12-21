<?php

declare(strict_types=1);

namespace App\Modules\Stores\Domain\Enums;

/** Why staff closed a store (STR-W2). Other needs a note. */
enum StoreCloseReason: string
{
    case StaffShortage = 'staff_shortage';
    case StockProblem = 'stock_problem';
    case PowerOrEquipment = 'power_or_equipment';
    case BadWeather = 'bad_weather';
    case SafetyOrEmergency = 'safety_or_emergency';
    case PlannedMaintenance = 'planned_maintenance';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::StaffShortage => 'Staff shortage',
            self::StockProblem => 'Stock problem',
            self::PowerOrEquipment => 'Power or equipment failure',
            self::BadWeather => 'Bad weather',
            self::SafetyOrEmergency => 'Safety or emergency',
            self::PlannedMaintenance => 'Planned maintenance',
            self::Other => 'Other',
        };
    }
}
