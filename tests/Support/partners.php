<?php

declare(strict_types=1);

use App\Modules\Partners\Domain\Models\VendorApplication;

/*
 * Helpers of the Partners feature tests. Each test file loads them itself, so it also runs alone.
 */
require_once __DIR__.'/stores.php';

function applicationPath(VendorApplication $application, string $action = ''): string
{
    return "/admin/v1/partners/applications/{$application->id}".($action === '' ? '' : "/{$action}");
}
