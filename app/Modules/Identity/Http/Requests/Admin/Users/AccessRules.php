<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Admin\Users;

use App\Modules\Identity\Application\Access\AccessScope;
use App\Modules\Identity\Domain\Enums\ScopeLevel;
use App\Modules\Identity\Domain\Models\Role;
use Illuminate\Validation\Rule;

/**
 * Validation of roles + scope, shared by "assign access" and the optional part of "create user".
 * platform: no ids. city: 1+ city ids. stores: exactly 1 city id and 1+ store ids of that city.
 */
final class AccessRules
{
    /** @return array<string, mixed> */
    public static function rules(string $presence): array
    {
        return [
            'role_ids' => [$presence, 'array', 'max:10'],
            'role_ids.*' => ['string', 'distinct', Rule::exists(Role::class, 'id')],
            'scope' => [$presence, 'array'],
            'scope.level' => ['required_with:scope', Rule::enum(ScopeLevel::class)],
            'scope.city_ids' => ['array', 'max:50', 'required_if:scope.level,city,stores', 'prohibited_if:scope.level,platform'],
            'scope.city_ids.*' => ['string', 'max:40', 'distinct'],
            'scope.store_ids' => ['array', 'max:200', 'required_if:scope.level,stores', 'prohibited_unless:scope.level,stores'],
            'scope.store_ids.*' => ['string', 'max:40', 'distinct'],
        ];
    }

    /**
     * @param  array<string, mixed>  $scope
     */
    public static function scope(array $scope): AccessScope
    {
        /** @var list<string> $cities */
        $cities = array_values((array) ($scope['city_ids'] ?? []));
        /** @var list<string> $stores */
        $stores = array_values((array) ($scope['store_ids'] ?? []));

        return new AccessScope(ScopeLevel::from((string) $scope['level']), $cities, $stores);
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'scope.city_ids.required_if' => 'Pick at least one city.',
            'scope.store_ids.required_if' => 'Pick at least one store.',
        ];
    }
}
