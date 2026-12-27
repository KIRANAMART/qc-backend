<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Http\Api\ProblemException;

/** Errors of the media library (problem+json codes). */
final class MediaException extends ProblemException
{
    public static function notUploaded(): self
    {
        return new self(409, 'IMAGE_NOT_UPLOADED', 'The file has not arrived yet. Send it to the upload link first.');
    }

    public static function tooLarge(): self
    {
        return new self(400, 'IMAGE_TOO_LARGE', 'The file is larger than '.PictureLimits::MAX_BYTES / 1024 / 1024 .' MB.');
    }

    public static function wrongType(): self
    {
        return new self(400, 'IMAGE_TYPE_NOT_ALLOWED', 'Not a picture we can use. Use JPG, PNG or WebP.');
    }

    public static function tooSmall(int $width, int $height, int $min): self
    {
        return new self(400, 'IMAGE_TOO_SMALL', "Only {$width} x {$height} px. Use at least {$min} x {$min}.",
            extensions: ['width' => $width, 'height' => $height, 'min_pixels' => $min]);
    }

    public static function tooManyPixels(int $width, int $height): self
    {
        return new self(400, 'IMAGE_TOO_MANY_PIXELS', "{$width} x {$height} px is too big. Use up to ".PictureLimits::MAX_SIDE.' px a side and '
            .PictureLimits::MAX_PIXELS / 1_000_000 .' megapixels.', extensions: ['width' => $width, 'height' => $height]);
    }

    /** @param  list<array{type: string, id: string, name: string}>  $uses */
    public static function inUse(string $fileName, array $uses): self
    {
        return new self(409, 'IMAGE_IN_USE', "{$fileName} is still used by {$uses[0]['name']}. Take it off there first, or replace it.",
            extensions: ['used_by' => $uses]);
    }

    public static function unreadable(): self
    {
        return new self(409, 'IMAGE_UNREADABLE', 'This file could not be read, so it can\'t be cropped. Replace it.');
    }
}
