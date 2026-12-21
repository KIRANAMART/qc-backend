<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Admin\Users;

use App\Modules\Identity\Application\Users\ListStaffUsers;
use App\Modules\Identity\Domain\Enums\StaffStatus;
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
     * Search by name, email or mobile; filter by status; newest first, 20 per page (max 100).
     * Needs permission access.users.view.
     */
    public function __invoke(ListStaffUsersRequest $request, ListStaffUsers $list): AnonymousResourceCollection
    {
        $status = $request->validated('status');

        return StaffUserResource::collection($list(
            search: is_string($request->validated('search')) ? $request->validated('search') : null,
            status: is_string($status) ? StaffStatus::from($status) : null,
            perPage: (int) ($request->validated('per_page') ?? 20),
        ));
    }
}
