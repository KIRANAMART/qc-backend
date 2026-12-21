<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Models;

use App\Modules\Identity\Domain\Enums\CustomerStatus;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * A shopper of the customer web and app. The verified mobile number is the identity key;
 * email (+ password) and Google are other ways into the same account.
 *
 * @property string $id
 * @property string|null $name
 * @property string|null $phone
 * @property Carbon|null $phone_verified_at
 * @property string|null $email
 * @property Carbon|null $email_verified_at
 * @property string|null $password
 * @property string|null $google_sub
 * @property CustomerStatus $status
 * @property int $failed_login_attempts
 * @property Carbon|null $locked_until
 * @property Carbon|null $last_login_at
 * @property Carbon|null $profile_completed_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[UseFactory(CustomerFactory::class)]
final class Customer extends Authenticatable
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory, HasUlids, Notifiable;

    protected $table = 'identity.customers';

    protected $fillable = ['name', 'phone', 'phone_verified_at', 'email', 'email_verified_at', 'password', 'google_sub'];

    protected $attributes = ['status' => 'active', 'failed_login_attempts' => 0];

    /** Never serialised: no password hashes or Google ids in responses, logs or queued payloads. */
    protected $hidden = ['password', 'google_sub', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'status' => CustomerStatus::class,
            'phone_verified_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
            'profile_completed_at' => 'datetime',
        ];
    }

    /** @return HasMany<CustomerSession, $this> */
    public function sessions(): HasMany
    {
        return $this->hasMany(CustomerSession::class);
    }

    public function isActive(): bool
    {
        return $this->status === CustomerStatus::Active;
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    /** Emails go to the customer's address (Notifiable). */
    public function routeNotificationForMail(): ?string
    {
        return $this->email;
    }
}
