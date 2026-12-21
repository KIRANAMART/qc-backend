<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Models;

use App\Modules\Identity\Domain\Enums\ScopeLevel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * A named set of permissions. System roles (super admin, admin, city head, store manager, support,
 * finance) are seeded and read-only; custom roles are made in Access > Roles.
 *
 * @property string $id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property bool $is_system
 * @property ScopeLevel $scope_level
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property int|null $users_count
 */
final class Role extends Model
{
    use HasUlids;

    public const SUPER_ADMIN = 'super_admin';

    protected $table = 'identity.roles';

    protected $fillable = ['code', 'name', 'description', 'is_system', 'scope_level'];

    protected function casts(): array
    {
        return ['is_system' => 'boolean', 'scope_level' => ScopeLevel::class];
    }

    /** @return BelongsToMany<StaffUser, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(StaffUser::class, 'identity.staff_user_roles');
    }

    /** @return list<string> */
    public function permissionCodes(): array
    {
        /** @var list<string> */
        return DB::table('identity.role_permissions')
            ->join('identity.permissions', 'permissions.code', '=', 'role_permissions.permission_code')
            ->where('role_id', $this->id)
            ->orderBy('permissions.sort')
            ->pluck('permission_code')
            ->all();
    }

    /** @param  list<string>  $codes */
    public function syncPermissions(array $codes): void
    {
        DB::table('identity.role_permissions')->where('role_id', $this->id)->delete();
        DB::table('identity.role_permissions')->insert(
            array_map(fn (string $code): array => ['role_id' => $this->id, 'permission_code' => $code], $codes),
        );
    }

    /** @param  Builder<Role>  $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderByDesc('is_system')->orderBy('name');
    }
}
