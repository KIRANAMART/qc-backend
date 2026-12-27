<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\Photos;

/**
 * Photos of packs that vendors upload under /vendor/v1/catalog/product-requests/uploads. Another module can take one for
 * its own record (KAN-441: the printed MRP).
 */
interface KeepsPackPhotos
{
    /**
     * Takes a checked photo out of the waiting uploads, so the clean-up leaves the file alone. Call it in the transaction
     * that saves the key.
     *
     * @return string|null key of the private file; null when it is not there, not checked, or of another vendor
     */
    public function take(string $vendorId, string $uploadId): ?string;

    /** A link that ends after a few minutes. */
    public function url(string $key): string;
}
