<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Admin\Permissions;

use App\Modules\Identity\Application\Access\PermissionCatalog;
use Illuminate\Http\JsonResponse;

/**
 * @tags Roles
 */
final class ListPermissionsController
{
    /**
     * List permissions (role matrix).
     *
     * Modules in matrix order, each with its actions and entries (sub-modules); a permission code is
     * <module>.<entry>.<action>, e.g. orders.cancel.edit. Any action implies view.
     * Needs permission access.roles.view.
     *
     * @response array{data: list<array{key: string, title: string, actions: list<string>, entries: list<array{key: string, title: string, permissions: list<string>}>}>}
     */
    public function __invoke(): JsonResponse
    {
        $modules = [];
        foreach (PermissionCatalog::MODULES as $key => $module) {
            $entries = [];
            foreach ($module['entries'] as $entryKey => $title) {
                $entries[] = [
                    'key' => $entryKey,
                    'title' => $title,
                    'permissions' => array_map(fn (string $action): string => "{$key}.{$entryKey}.{$action}", $module['actions']),
                ];
            }
            $modules[] = ['key' => $key, 'title' => $module['title'], 'actions' => $module['actions'], 'entries' => $entries];
        }

        return response()->json(['data' => $modules]);
    }
}
