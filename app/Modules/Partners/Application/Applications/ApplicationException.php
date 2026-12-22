<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Applications;

use App\Http\Api\ProblemException;
use App\Modules\Partners\Domain\Enums\VendorApplicationStatus;

/** Business rule errors of vendor applications (problem+json codes, doc 07). */
final class ApplicationException extends ProblemException
{
    /**
     * The state machine does not allow this step: usually someone else decided first.
     *
     * @param  string|null  $by  who made the last change
     */
    public static function notPossible(VendorApplicationStatus $now, ?string $by): self
    {
        $by ??= 'Someone';

        return match ($now) {
            VendorApplicationStatus::Approved => new self(409, 'VENDOR_APPLICATION_ALREADY_DECIDED', "{$by} already approved this application."),
            VendorApplicationStatus::Rejected => new self(409, 'VENDOR_APPLICATION_ALREADY_DECIDED', "{$by} already rejected this application."),
            VendorApplicationStatus::ChangesRequested => new self(409, 'VENDOR_APPLICATION_WAITING_FOR_VENDOR', "{$by} already asked the vendor for changes."),
            VendorApplicationStatus::Submitted => new self(409, 'VENDOR_APPLICATION_ALREADY_SUBMITTED', 'This application was sent already.'),
            VendorApplicationStatus::Draft => new self(409, 'VENDOR_APPLICATION_NOT_SUBMITTED', 'This application was not sent yet.'),
        };
    }

    /** The page shows an older version than the one the vendor sent last. */
    public static function sentAgain(): self
    {
        return new self(409, 'VENDOR_APPLICATION_SENT_AGAIN', 'The vendor sent this application again. Reload it and check the new files.');
    }

    public static function documentsNotOk(int $ok, int $required): self
    {
        return new self(409, 'VENDOR_APPLICATION_DOCUMENTS_NOT_OK', "Only {$ok} of {$required} files are marked OK. Check every file before you approve.");
    }

    public static function taxIdInUse(): self
    {
        return new self(409, 'VENDOR_TAX_ID_IN_USE', 'Another vendor already uses this GSTIN or PAN.');
    }
}
