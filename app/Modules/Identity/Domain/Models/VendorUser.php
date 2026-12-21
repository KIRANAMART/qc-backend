<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Models;

use App\Modules\Identity\Application\VendorAuth\BelongsToVendor;
use App\Modules\Identity\Domain\Enums\VendorRole;
use App\Modules\Identity\Domain\Enums\VendorUserStatus;
use Database\Factories\VendorUserFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * A person who signs in to the vendor portal: the owner, a manager or a packer of exactly one vendor.
 *
 * @property string $id
 * @property string $vendor_id
 * @property string $name
 * @property string $phone
 * @property string|null $email
 * @property VendorRole $role
 * @property string $password
 * @property list<string> $password_history
 * @property VendorUserStatus $status
 * @property int $failed_login_attempts
 * @property Carbon|null $locked_until
 * @property Carbon|null $last_login_at
 * @property Carbon|null $password_changed_at
 * @property string|null $invited_by
 * @property Carbon|null $invited_at
 * @property Carbon|null $deactivated_at
 * @property string|null $deactivation_reason
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[UseFactory(VendorUserFactory::class)]
final class VendorUser extends Authenticatable implements BelongsToVendor
{
    /** @use HasFactory<VendorUserFactory> */
    use HasFactory, HasUlids, Notifiable;

    protected $table = 'identity.vendor_users';

    protected $fillable = ['vendor_id', 'name', 'phone', 'email', 'role', 'password', 'status'];

    /** Never serialised: no password hashes in responses, logs or queued payloads. */
    protected $hidden = ['password', 'password_history', 'remember_token'];

    protected function casts(): array
    {
        return [
            'role' => VendorRole::class,
            'password' => 'hashed',
            'password_history' => 'array',
            'status' => VendorUserStatus::class,
            'failed_login_attempts' => 'integer',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'invited_at' => 'datetime',
            'deactivated_at' => 'datetime',
        ];
    }

    /** @return HasMany<VendorSession, $this> */
    public function sessions(): HasMany
    {
        return $this->hasMany(VendorSession::class);
    }

    public function vendorId(): string
    {
        return $this->vendor_id;
    }

    public function isOwner(): bool
    {
        return $this->role === VendorRole::Owner;
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function isActive(): bool
    {
        return $this->status === VendorUserStatus::Active;
    }

    /** Mail notifications (reset link) go to the optional email address. */
    public function routeNotificationForMail(): ?string
    {
        return $this->email;
    }

    /** No remember-me cookie; tokens live in vendor_sessions. */
    public function getRememberTokenName(): string
    {
        return '';
    }
}
