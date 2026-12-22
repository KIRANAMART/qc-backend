<?php

declare(strict_types=1);

use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorApplication;

/*
 * Helpers of the Partners feature tests. Each test file loads them itself, so it also runs alone.
 */
require_once __DIR__.'/stores.php';

function applicationPath(VendorApplication $application, string $action = ''): string
{
    return "/admin/v1/partners/applications/{$application->id}".($action === '' ? '' : "/{$action}");
}

function vendorPath(Vendor $vendor, string $action = ''): string
{
    return "/admin/v1/partners/vendors/{$vendor->id}".($action === '' ? '' : "/{$action}");
}

/**
 * The edit form of this vendor as loaded, with some fields changed.
 *
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function vendorForm(Vendor $vendor, array $changes = []): array
{
    return [...$vendor->refresh()->only(['shop_name', 'contact_phone', 'contact_email', 'version']),
        'sells' => array_column($vendor->sells, 'value'), 'delivery_mode' => $vendor->delivery_mode->value, ...$changes];
}
