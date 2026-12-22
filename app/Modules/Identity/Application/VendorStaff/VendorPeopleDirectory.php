<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorStaff;

use App\Modules\Identity\Contracts\FindsVendorPeople;
use App\Modules\Identity\Contracts\VendorPerson;
use App\Modules\Identity\Domain\Enums\VendorRole;
use App\Modules\Identity\Domain\Enums\VendorUserStatus;
use App\Modules\Identity\Domain\Models\VendorPasswordReset;
use App\Modules\Identity\Domain\Models\VendorUser;
use Illuminate\Database\Eloquent\Builder;

final class VendorPeopleDirectory implements FindsVendorPeople
{
    public function ofVendor(string $vendorId): array
    {
        return $this->people(VendorUser::query()
            ->where('vendor_id', $vendorId)
            ->orderByRaw("CASE WHEN role = 'owner' THEN 0 ELSE 1 END")
            ->orderByRaw("CASE status WHEN 'active' THEN 0 WHEN 'invited' THEN 1 ELSE 2 END")
            ->orderByRaw('lower(name)')
            ->orderBy('id'));
    }

    public function ownerOf(string $vendorId): ?VendorPerson
    {
        return $this->people(VendorUser::query()->where('vendor_id', $vendorId)->where('role', VendorRole::Owner))[0] ?? null;
    }

    public function byPhone(string $phone): ?VendorPerson
    {
        return $this->people(VendorUser::query()->where('phone', $phone))[0] ?? null;
    }

    public function vendorIdOfOwner(string $phone): ?string
    {
        return VendorUser::query()->where('phone', $phone)->where('role', VendorRole::Owner)->first()?->vendor_id;
    }

    /**
     * @param  Builder<VendorUser>  $query
     * @return list<VendorPerson>
     */
    private function people(Builder $query): array
    {
        $users = $query->get();
        $invited = $users->where('status', VendorUserStatus::Invited);

        // Who still has a link that works. Only the newest link of a person exists (SendVendorPasswordLink).
        $open = $invited->isEmpty() ? [] : VendorPasswordReset::query()
            ->whereIn('vendor_user_id', $invited->modelKeys())
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->pluck('vendor_user_id')
            ->all();

        return array_values($users->map(fn (VendorUser $user): VendorPerson => new VendorPerson(
            id: $user->id,
            name: $user->name,
            role: $user->role->value,
            phone: $user->phone,
            email: $user->email,
            status: $user->status->value,
            inviteExpired: $user->status === VendorUserStatus::Invited && ! in_array($user->id, $open, true),
            invitedAt: $user->invited_at,
            lastLoginAt: $user->last_login_at,
        ))->all());
    }
}
