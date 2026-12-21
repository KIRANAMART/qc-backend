<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Models;

use App\Modules\Identity\Application\Access\AccessScope;
use App\Modules\Identity\Application\Access\InStaffScope;
use App\Modules\Identity\Domain\Enums\ScopeLevel;
use App\Modules\Identity\Domain\Enums\StaffStatus;
use Database\Factories\StaffUserFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * A company staff member who signs in to the admin web.
 *
 * @property string $id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string $password
 * @property list<string> $password_history
 * @property StaffStatus $status
 * @property int $failed_login_attempts
 * @property Carbon|null $locked_until
 * @property Carbon|null $last_login_at
 * @property Carbon|null $password_changed_at
 * @property string|null $invited_by
 * @property Carbon|null $invited_at
 * @property Carbon|null $deactivated_at
 * @property string|null $deactivation_reason
 * @property ScopeLevel $scope_level
 * @property list<string> $scope_city_ids
 * @property list<string> $scope_store_ids
 * @property-read Collection<int, Role> $roles
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[UseFactory(StaffUserFactory::class)]
final class StaffUser extends Authenticatable implements InStaffScope
{
    /** @use HasFactory<StaffUserFactory> */
    use HasFactory, HasUlids, Notifiable;

    protected $table = 'identity.staff_users';

    protected $fillable = ['name', 'email', 'phone', 'password', 'status'];

    /** Same defaults as the table, so a new model has them before it is reloaded. */
    protected $attributes = ['scope_level' => 'platform', 'scope_city_ids' => '[]', 'scope_store_ids' => '[]'];

    /** Never serialised: no password hashes in responses, logs or queued payloads. */
    protected $hidden = ['password', 'password_history', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'password_history' => 'array',
            'status' => StaffStatus::class,
            'failed_login_attempts' => 'integer',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'invited_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'scope_level' => ScopeLevel::class,
            'scope_city_ids' => 'array',
            'scope_store_ids' => 'array',
        ];
    }

    /** @return HasMany<StaffSession, $this> */
    public function sessions(): HasMany
    {
        return $this->hasMany(StaffSession::class);
    }

    /** @return BelongsToMany<Role, $this> */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'identity.staff_user_roles');
    }

    /** The data this staff member sees (and where they sit for other admins' scope checks). */
    public function accessScope(): AccessScope
    {
        return new AccessScope($this->scope_level, $this->scope_city_ids, $this->scope_store_ids);
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function isActive(): bool
    {
        return $this->status === StaffStatus::Active;
    }

    /** Staff have no remember-me cookie; tokens live in staff_sessions. */
    public function getRememberTokenName(): string
    {
        return '';
    }
}
