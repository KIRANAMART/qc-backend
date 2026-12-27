<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Enums;

enum SettingAction: string
{
    /** The first setting for this place or vendor. */
    case Added = 'added';
    case Changed = 'changed';
    /** Back to the city or the default. */
    case Removed = 'removed';
}
