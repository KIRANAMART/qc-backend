<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Documents;

use App\Modules\Partners\Application\Applications\ApplicationAudit;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Partners\Domain\Models\VendorApplicationDocument;

/** Staff open a KYC file: every time is written to the audit log. */
final class OpenDocumentAsStaff
{
    public function __construct(
        private readonly LinkToDocument $link,
        private readonly ApplicationAudit $audit,
    ) {}

    public function __invoke(VendorApplication $application, VendorApplicationDocument $document): ViewLink
    {
        $link = ($this->link)($document);
        $this->audit->record('document_opened', $application, after: ['document' => $document->type->value]);

        return $link;
    }
}
