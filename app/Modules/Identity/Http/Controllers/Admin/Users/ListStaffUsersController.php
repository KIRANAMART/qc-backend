<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Admin\Users;

use App\Modules\Identity\Application\Access\ResolvesStaffAccess;
use App\Modules\Identity\Application\Users\ListStaffUsers;
use App\Modules\Identity\Domain\Enums\StaffStatus;
use App\Modules\Identity\Domain\Models\StaffUser;
use App\Modules\Identity\Http\Requests\Admin\Users\ListStaffUsersRequest;
use App\Modules\Identity\Http\Resources\StaffUserResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Staff users
 */
final class ListStaffUsersController
{
    /**
     * List staff users.
     *
     * Search by name, email or mobile; filter by status or role; newest first, 20 per page (max 100).
     * Only staff inside your scope are listed. Needs permission access.users.view.
     */
    public function __invoke(ListStaffUsersRequest $request, ListStaffUsers $list, ResolvesStaffAccess $access): AnonymousResourceCollection
    {
        /** @var StaffUser $viewer */
        $viewer = $request->user('staff');
        $status = $request->validated('status');
        $roleId = $request->validated('role_id');

        return StaffUserResource::collection($list(
            viewer: $access->for($viewer)->scope(),
            search: is_string($request->validated('search')) ? $request->validated('search') : null,
            status: is_string($status) ? StaffStatus::from($status) : null,
            roleId: is_string($roleId) ? $roleId : null,
            perPage: (int) ($request->validated('per_page') ?? 20),
        ));
    }
}
