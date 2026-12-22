<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Models;

/**
 * GSTIN and PAN are stored encrypted, so the database can't compare them. A keyed hash next to each one
 * answers "is this number used already?" without showing the number. Kept in step on every save.
 *
 * @property string|null $gstin
 * @property string|null $gstin_hash
 * @property string|null $pan
 * @property string|null $pan_hash
 */
trait HashesTaxIds
{
    protected static function bootHashesTaxIds(): void
    {
        static::saving(function (self $model): void {
            $model->gstin_hash = self::taxIdHash($model->gstin);
            $model->pan_hash = self::taxIdHash($model->pan);
        });
    }

    public static function taxIdHash(?string $number): ?string
    {
        return $number === null ? null : hash_hmac('sha256', strtoupper($number), (string) config('app.key'));
    }
}
