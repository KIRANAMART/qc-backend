<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Attributes;

use App\Modules\Catalog\Domain\Models\Attribute;
use Illuminate\Support\Str;

/** The fixed code of a new attribute, made from its name: "Pack colour" => pack_colour. */
final class AttributeCode
{
    public function for(string $name): string
    {
        $base = Str::slug($name, '_');
        $base = $base === '' ? 'attribute' : Str::limit($base, 40, '');
        $code = $base;

        // Codes of deleted attributes stay taken: old answers may still carry them.
        for ($number = 2; Attribute::withTrashed()->where('code', $code)->exists(); $number++) {
            $code = "{$base}_{$number}";
        }

        return $code;
    }
}
