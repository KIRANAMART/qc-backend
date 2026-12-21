<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Users;

use App\Modules\Identity\Application\Audit\AuditTrail;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Support\Facades\DB;

/** PATCH /admin/v1/access/users/{id}: change name, email or mobile. Only changed fields are audited. */
final class UpdateStaffUser
{
    public function __construct(private readonly AuditTrail $audit) {}

    public function __invoke(StaffUser $actor, StaffUser $user, StaffUserData $data): StaffUser
    {
        return DB::transaction(function () use ($actor, $user, $data): StaffUser {
            $changes = [];
            foreach ($data->toArray() as $field => $value) {
                if ($user->getAttribute($field) !== $value) {
                    $changes[$field] = ['from' => $user->getAttribute($field), 'to' => $value];
                }
            }

            if ($changes === []) {
                return $user;
            }

            $user->fill($data->toArray())->save();
            $this->audit->record($actor, 'staff_user.updated', 'staff_user', $user->id, $changes);

            return $user;
        });
    }
}
