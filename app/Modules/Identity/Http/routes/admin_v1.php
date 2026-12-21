<?php

declare(strict_types=1);

use App\Modules\Identity\Http\Controllers\Admin\Audit\ListAuditEntriesController;
use App\Modules\Identity\Http\Controllers\Admin\Audit\ShowAuditEntryController;
use App\Modules\Identity\Http\Controllers\Admin\Auth\ForgotPasswordController;
use App\Modules\Identity\Http\Controllers\Admin\Auth\LoginController;
use App\Modules\Identity\Http\Controllers\Admin\Auth\LogoutController;
use App\Modules\Identity\Http\Controllers\Admin\Auth\RefreshTokenController;
use App\Modules\Identity\Http\Controllers\Admin\Auth\ResetPasswordController;
use App\Modules\Identity\Http\Controllers\Admin\Auth\ShowCurrentStaffController;
use App\Modules\Identity\Http\Controllers\Admin\Permissions\ListPermissionsController;
use App\Modules\Identity\Http\Controllers\Admin\Roles\CreateRoleController;
use App\Modules\Identity\Http\Controllers\Admin\Roles\DeleteRoleController;
use App\Modules\Identity\Http\Controllers\Admin\Roles\ListRolesController;
use App\Modules\Identity\Http\Controllers\Admin\Roles\ShowRoleController;
use App\Modules\Identity\Http\Controllers\Admin\Roles\UpdateRoleController;
use App\Modules\Identity\Http\Controllers\Admin\Users\CreateStaffUserController;
use App\Modules\Identity\Http\Controllers\Admin\Users\DeactivateStaffUserController;
use App\Modules\Identity\Http\Controllers\Admin\Users\ListStaffUsersController;
use App\Modules\Identity\Http\Controllers\Admin\Users\ReactivateStaffUserController;
use App\Modules\Identity\Http\Controllers\Admin\Users\ResendStaffInviteController;
use App\Modules\Identity\Http\Controllers\Admin\Users\ShowStaffUserController;
use App\Modules\Identity\Http\Controllers\Admin\Users\UpdateStaffAccessController;
use App\Modules\Identity\Http\Controllers\Admin\Users\UpdateStaffUserController;
use Illuminate\Support\Facades\Route;

// Staff login and session (KAN-158)  ->  /admin/v1/auth/...
Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::post('login', LoginController::class)->middleware('throttle:auth.login')->name('login');
    Route::post('refresh', RefreshTokenController::class)->name('refresh');
    Route::post('password/forgot', ForgotPasswordController::class)->middleware('throttle:auth.password')->name('password.forgot');
    Route::post('password/reset', ResetPasswordController::class)->middleware('throttle:auth.password')->name('password.reset');

    Route::middleware('auth:staff')->group(function (): void {
        Route::post('logout', LogoutController::class)->name('logout');
        Route::get('me', ShowCurrentStaffController::class)->name('me');
    });
});

// Staff users (KAN-159)  ->  /admin/v1/access/users/...
// Permissions: access.users.view | create | edit | delete (delete = deactivate/reactivate, no hard delete).
Route::prefix('access/users')->name('access.users.')->middleware('auth:staff')->group(function (): void {
    Route::get('/', ListStaffUsersController::class)->middleware('staff.permission:access.users.view')->name('index');
    Route::post('/', CreateStaffUserController::class)->middleware('staff.permission:access.users.create')->name('store');
    Route::get('{staff_user}', ShowStaffUserController::class)->middleware('staff.permission:access.users.view')->name('show');
    Route::patch('{staff_user}', UpdateStaffUserController::class)->middleware('staff.permission:access.users.edit')->name('update');
    Route::post('{staff_user}/deactivate', DeactivateStaffUserController::class)->middleware('staff.permission:access.users.delete')->name('deactivate');
    Route::post('{staff_user}/reactivate', ReactivateStaffUserController::class)->middleware('staff.permission:access.users.delete')->name('reactivate');
    // New set-password link for a user who is still invited (KAN-171).
    Route::post('{staff_user}/resend-invite', ResendStaffInviteController::class)->middleware('staff.permission:access.users.create')->name('resend-invite');
    // Roles + data scope of a user (KAN-160).
    Route::put('{staff_user}/access', UpdateStaffAccessController::class)->middleware('staff.permission:access.scope.edit')->name('access');
});

// Roles and permission matrix (KAN-160)  ->  /admin/v1/access/roles, /admin/v1/access/permissions
Route::prefix('access')->name('access.')->middleware('auth:staff')->group(function (): void {
    Route::get('permissions', ListPermissionsController::class)->middleware('staff.permission:access.roles.view')->name('permissions.index');
    Route::get('roles', ListRolesController::class)->middleware('staff.permission:access.roles.view')->name('roles.index');
    Route::post('roles', CreateRoleController::class)->middleware('staff.permission:access.roles.create')->name('roles.store');
    Route::get('roles/{role}', ShowRoleController::class)->middleware('staff.permission:access.roles.view')->name('roles.show');
    Route::patch('roles/{role}', UpdateRoleController::class)->middleware('staff.permission:access.roles.edit')->name('roles.update');
    Route::delete('roles/{role}', DeleteRoleController::class)->middleware('staff.permission:access.roles.delete')->name('roles.destroy');
});

// Audit log (KAN-161)  ->  /admin/v1/access/audit-log. Read-only: entries are never edited or deleted.
Route::prefix('access/audit-log')->name('access.audit.')->middleware(['auth:staff', 'staff.permission:access.audit.view'])->group(function (): void {
    Route::get('/', ListAuditEntriesController::class)->name('index');
    Route::get('{audit_entry}', ShowAuditEntryController::class)->name('show');
});
