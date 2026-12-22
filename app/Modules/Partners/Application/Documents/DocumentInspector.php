<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Documents;

use finfo;

/** Looks inside a file: the name and the type a browser sends prove nothing. */
final class DocumentInspector
{
    public const MAX_BYTES = 5 * 1024 * 1024;

    /** Real type => extension of the saved file. */
    public const TYPES = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

    /** @return key-of<self::TYPES> the real type */
    public function type(string $contents): string
    {
        $type = (string) (new finfo(FILEINFO_MIME_TYPE))->buffer($contents);
        if (! isset(self::TYPES[$type])) {
            throw DocumentException::wrongType();
        }

        // Every encrypted PDF names its /Encrypt dictionary in the trailer, which itself is never encrypted.
        if ($type === 'application/pdf' && preg_match('~/Encrypt\s*(?:\d+\s+\d+\s+R|<<)~', $contents) === 1) {
            throw DocumentException::locked();
        }

        return $type;
    }
}
