<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Documents;

use App\Http\Api\ProblemException;

/** A file was refused after the upload. The vendor sees the text next to that one file. */
final class DocumentException extends ProblemException
{
    /** The link ended or the connection broke: ask for a new link and send the file again. */
    public static function notUploaded(): self
    {
        return new self(409, 'DOCUMENT_NOT_UPLOADED', 'The file did not arrive. Check your internet and try again.');
    }

    public static function tooLarge(int $bytes): self
    {
        $size = number_format(ceil($bytes / 104_857.6) / 10, 1);

        return new self(400, 'DOCUMENT_TOO_LARGE', "This file is {$size} MB. The limit is 5 MB. Send a smaller scan or a photo.");
    }

    public static function wrongType(): self
    {
        return new self(400, 'DOCUMENT_TYPE_NOT_ALLOWED', 'This is not a PDF, JPG or PNG file. Send one of those.');
    }

    public static function locked(): self
    {
        return new self(400, 'DOCUMENT_LOCKED', 'This PDF has a password, so we can\'t open it. Save it without one, or send a photo.');
    }
}
