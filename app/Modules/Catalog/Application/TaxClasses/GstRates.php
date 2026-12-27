<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\TaxClasses;

/** The GST rates staff can pick (config catalog.gst_rates). */
final class GstRates
{
    /** @return list<float> */
    public static function allowed(): array
    {
        /** @var list<float> $rates */
        $rates = config('catalog.gst_rates');

        return $rates;
    }
}
