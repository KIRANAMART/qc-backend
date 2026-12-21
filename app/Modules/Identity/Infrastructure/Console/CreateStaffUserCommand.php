<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Console;

use App\Modules\Identity\Application\Access\AccessScope;
use App\Modules\Identity\Application\Auth\StaffIdentifier;
use App\Modules\Identity\Domain\Enums\ScopeLevel;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Creates a staff login from the command line (first super admin, local testing).
 * Everyone else is invited from the admin web (IAM-B2). --role gives a system or custom role code.
 * Scope (KAN-172): platform by default, --city=a,b for a city scope, --city=a --store=x,y for a stores
 * scope; never wider than the role allows (a city head needs --city).
 *
 *   php artisan identity:create-staff admin@kiranamart.test "Super Admin" --phone=9876543210 --role=super_admin
 *   php artisan identity:create-staff head@kiranamart.test "City Head" --role=city_head --city=blr
 */
final class CreateStaffUserCommand extends Command
{
    protected $signature = 'identity:create-staff {email} {name} {--phone= : 10-digit mobile number} {--role= : Role code, e.g. super_admin}'
        .' {--city= : City ids (comma separated): city scope, or the city of --store}'
        .' {--store= : Store ids (comma separated) in one --city: stores scope}';

    protected $description = 'Create a staff user who can sign in to the admin web';

    public function handle(): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));
        $phoneOption = $this->option('phone');
        $phone = is_string($phoneOption) && $phoneOption !== '' ? StaffIdentifier::normalisePhone($phoneOption) : null;
        $roleOption = $this->option('role');
        $role = is_string($roleOption) && $roleOption !== '' ? Role::query()->where('code', $roleOption)->first() : null;
        if (is_string($roleOption) && $roleOption !== '' && $role === null) {
            $this->error("Unknown role {$roleOption}. Run php artisan identity:sync-access first?");

            return self::FAILURE;
        }

        $scope = $this->scope();
        if ($scope === null) {
            return self::FAILURE;
        }
        if ($role !== null && $scope->level->isWiderThan($role->scope_level)) {
            $this->error("Role {$role->code} allows at most {$role->scope_level->value} scope: add --city (and --store for a stores role).");

            return self::FAILURE;
        }

        $password = (string) $this->secret('Password (min 10, upper + lower case + number)');

        $validator = Validator::make(
            ['email' => $email, 'name' => $this->argument('name'), 'password' => $password, 'phone' => $phoneOption],
            [
                'email' => ['required', 'email', Rule::unique(StaffUser::class, 'email')],
                'name' => ['required', 'string', 'max:120'],
                'password' => ['required', Password::min(10)->mixedCase()->numbers()],
                'phone' => ['nullable', fn (string $attribute, mixed $value, \Closure $fail) => $phone === null && $value !== null ? $fail('Enter a valid 10-digit mobile number.') : null],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = StaffUser::query()->create([
            'email' => $email,
            'name' => (string) $this->argument('name'),
            'phone' => $phone,
            'password' => $password,
        ]);
        $user->forceFill([
            'scope_level' => $scope->level,
            'scope_city_ids' => $scope->cityIds,
            'scope_store_ids' => $scope->storeIds,
        ])->save();

        if ($role !== null) {
            $user->roles()->attach($role->id);
        }

        $this->info("Staff user {$user->email} created ({$user->id})".($role !== null ? " with role {$role->code}" : '')
            .", scope {$scope->level->value}".($scope->cityIds !== [] ? ' '.implode(',', [...$scope->cityIds, ...$scope->storeIds]) : '').'.');

        return self::SUCCESS;
    }

    /** Scope from --city / --store (same rules as the admin API): null after printing an error. */
    private function scope(): ?AccessScope
    {
        $cities = $this->listOption('city');
        $stores = $this->listOption('store');

        if ($stores !== [] && count($cities) !== 1) {
            $this->error('--store needs exactly one --city (the city of those stores).');

            return null;
        }

        return match (true) {
            $stores !== [] => new AccessScope(ScopeLevel::Stores, $cities, $stores),
            $cities !== [] => new AccessScope(ScopeLevel::City, $cities),
            default => AccessScope::platform(),
        };
    }

    /** @return list<string> */
    private function listOption(string $name): array
    {
        $value = $this->option($name);

        return is_string($value) ? array_values(array_filter(array_map(trim(...), explode(',', $value)), fn (string $id): bool => $id !== '')) : [];
    }
}
