<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Documents;

use App\Modules\Partners\Domain\Models\VendorApplicationDocument;

/** A link that opens one KYC file for a few minutes. The caller has checked who asks. */
final class LinkToDocument
{
    public function __construct(private readonly DocumentFiles $files) {}

    public function __invoke(VendorApplicationDocument $document): ViewLink
    {
        $expiresAt = now()->addMinutes((int) config('partners.documents.link_minutes'));

        return new ViewLink($this->files->viewUrl($document, $expiresAt), $expiresAt);
    }
}
