<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Admin\Users;

use Illuminate\Validation\Validator;

/** A stores scope belongs to exactly one city (IAM-W3: "Stores" = stores of one city). */
final class StoresNeedOneCity
{
    public static function check(Validator $validator): void
    {
        $data = $validator->getData();
        $scope = $data['scope'] ?? null;

        if (is_array($scope) && ($scope['level'] ?? null) === 'stores' && count((array) ($scope['city_ids'] ?? [])) !== 1) {
            $validator->errors()->add('scope.city_ids', 'Stores must belong to one city.');
        }
    }
}
