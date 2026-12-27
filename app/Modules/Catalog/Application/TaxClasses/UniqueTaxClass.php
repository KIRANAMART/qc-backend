<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\TaxClasses;

use App\Modules\Catalog\Domain\Models\TaxClass;
use Illuminate\Validation\ValidationException;

/** The name is unique, and so is an HSN code with the same rate. Call it inside CatalogTransaction. */
final class UniqueTaxClass
{
    public function check(TaxClassData $data, ?string $ignoreId = null): void
    {
        $others = TaxClass::query()->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId));
        $sameName = (clone $others)->whereRaw('lower(name) = lower(?)', [$data->name])->first();
        $sameCode = (clone $others)->where('hsn_code', $data->hsnCode)->where('gst_rate', $data->gstRate)->first();

        $errors = array_filter([
            'name' => $sameName === null ? null : "There is already a tax class called {$sameName->name}.",
            'hsn_code' => $sameCode === null ? null : "{$sameCode->hsn_code} with {$sameCode->gst_rate}% is already there: {$sameCode->name}.",
        ]);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
