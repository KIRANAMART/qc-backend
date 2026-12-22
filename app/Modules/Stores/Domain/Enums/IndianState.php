<?php

declare(strict_types=1);

namespace App\Modules\Stores\Domain\Enums;

/** The 28 states and 8 union territories of India. The value is the name people see. */
enum IndianState: string
{
    case AndhraPradesh = 'Andhra Pradesh';
    case ArunachalPradesh = 'Arunachal Pradesh';
    case Assam = 'Assam';
    case Bihar = 'Bihar';
    case Chhattisgarh = 'Chhattisgarh';
    case Goa = 'Goa';
    case Gujarat = 'Gujarat';
    case Haryana = 'Haryana';
    case HimachalPradesh = 'Himachal Pradesh';
    case Jharkhand = 'Jharkhand';
    case Karnataka = 'Karnataka';
    case Kerala = 'Kerala';
    case MadhyaPradesh = 'Madhya Pradesh';
    case Maharashtra = 'Maharashtra';
    case Manipur = 'Manipur';
    case Meghalaya = 'Meghalaya';
    case Mizoram = 'Mizoram';
    case Nagaland = 'Nagaland';
    case Odisha = 'Odisha';
    case Punjab = 'Punjab';
    case Rajasthan = 'Rajasthan';
    case Sikkim = 'Sikkim';
    case TamilNadu = 'Tamil Nadu';
    case Telangana = 'Telangana';
    case Tripura = 'Tripura';
    case UttarPradesh = 'Uttar Pradesh';
    case Uttarakhand = 'Uttarakhand';
    case WestBengal = 'West Bengal';

    // Union territories
    case AndamanAndNicobarIslands = 'Andaman and Nicobar Islands';
    case Chandigarh = 'Chandigarh';
    case DadraAndNagarHaveliAndDamanAndDiu = 'Dadra and Nagar Haveli and Daman and Diu';
    case Delhi = 'Delhi';
    case JammuAndKashmir = 'Jammu and Kashmir';
    case Ladakh = 'Ladakh';
    case Lakshadweep = 'Lakshadweep';
    case Puducherry = 'Puducherry';

    /** The first two digits of a GSTIN registered in this state. */
    public function gstCode(): string
    {
        return match ($this) {
            self::JammuAndKashmir => '01',
            self::HimachalPradesh => '02',
            self::Punjab => '03',
            self::Chandigarh => '04',
            self::Uttarakhand => '05',
            self::Haryana => '06',
            self::Delhi => '07',
            self::Rajasthan => '08',
            self::UttarPradesh => '09',
            self::Bihar => '10',
            self::Sikkim => '11',
            self::ArunachalPradesh => '12',
            self::Nagaland => '13',
            self::Manipur => '14',
            self::Mizoram => '15',
            self::Tripura => '16',
            self::Meghalaya => '17',
            self::Assam => '18',
            self::WestBengal => '19',
            self::Jharkhand => '20',
            self::Odisha => '21',
            self::Chhattisgarh => '22',
            self::MadhyaPradesh => '23',
            self::Gujarat => '24',
            self::DadraAndNagarHaveliAndDamanAndDiu => '26',
            self::Maharashtra => '27',
            self::Karnataka => '29',
            self::Goa => '30',
            self::Lakshadweep => '31',
            self::Kerala => '32',
            self::TamilNadu => '33',
            self::Puducherry => '34',
            self::AndamanAndNicobarIslands => '35',
            self::Telangana => '36',
            self::AndhraPradesh => '37',
            self::Ladakh => '38',
        };
    }
}
