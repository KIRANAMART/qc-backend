<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Settings;

use App\Modules\Partners\Contracts\VendorShop;
use App\Modules\Pricing\Domain\Models\SettingChange;

/** A change with the name of its place or vendor, as they are called now. */
final readonly class SettingHistoryLine
{
    /** The two columns of the sort order: Laravel reads the cursor of the next page from them. */
    public string $id;

    public string $changed_at;

    public function __construct(
        public SettingChange $change,
        public ?SettingPlace $place = null,
        public ?VendorShop $vendor = null,
    ) {
        $this->id = $change->id;
        $this->changed_at = (string) $change->getRawOriginal('changed_at');
    }
}
