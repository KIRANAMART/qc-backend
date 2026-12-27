<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Media;

use App\Modules\Catalog\Application\Media\EditsPictures;
use App\Modules\Catalog\Application\Media\Picture;
use App\Modules\Catalog\Application\Media\PictureLimits;
use App\Modules\Catalog\Application\Media\UnreadablePicture;
use App\Modules\Catalog\Domain\Enums\ImageSize;
use GdImage;

/** With PHP's own GD (WebP) and EXIF extensions, so no extra package is needed. */
final class GdPictures implements EditsPictures
{
    private const JPEG_QUALITY = 92;

    private const WEBP_QUALITY = 82;

    /** EXIF orientation => [turn clockwise, then mirror left to right] */
    private const ORIENTATIONS = [2 => [0, true], 3 => [180, false], 4 => [180, true], 5 => [90, true], 6 => [90, false], 7 => [270, true], 8 => [270, false]];

    public function inspect(string $contents): ?Picture
    {
        $info = @getimagesizefromstring($contents);
        if ($info === false || ! in_array($info['mime'], PictureLimits::TYPES, true) || $info[0] < 1 || $info[1] < 1) {
            return null;
        }

        [$turn] = $this->orientation($contents);

        return in_array($turn, [90, 270], true)
            ? new Picture($info['mime'], $info[1], $info[0])
            : new Picture($info['mime'], $info[0], $info[1]);
    }

    public function clean(string $contents): string
    {
        $image = $this->open($contents);
        [$turn, $mirror] = $this->orientation($contents);

        if ($turn !== 0) {
            // GD turns the other way round.
            $image = imagerotate($image, 360 - $turn, 0) ?: throw new UnreadablePicture;
        }
        if ($mirror) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        $canvas = $this->whiteCanvas(imagesx($image), imagesy($image));
        imagecopy($canvas, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
        unset($image);

        return $this->write(fn (): bool => imagejpeg($canvas, null, self::JPEG_QUALITY));
    }

    public function shopSizes(string $contents, ?array $crop): array
    {
        $image = $this->open($contents);
        $full = $crop === null ? $this->onWhiteSquare($image) : $this->cropped($image, $crop);
        unset($image);

        $files = [];
        foreach (ImageSize::cases() as $size) {
            $side = min($size->pixels(), imagesx($full));
            $picture = $full;
            if ($side < imagesx($full)) {
                $picture = $this->whiteCanvas($side, $side);
                imagecopyresampled($picture, $full, 0, 0, 0, 0, $side, $side, imagesx($full), imagesy($full));
            }
            $files[$size->value] = $this->write(fn (): bool => imagewebp($picture, null, self::WEBP_QUALITY));
        }

        return $files;
    }

    /** The whole picture in the middle of a white square, so nothing of the product is cut off. */
    private function onWhiteSquare(GdImage $image): GdImage
    {
        [$width, $height] = [imagesx($image), imagesy($image)];
        $side = min(ImageSize::Full->pixels(), max($width, $height));
        $scale = $side / max($width, $height);
        [$newWidth, $newHeight] = [max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale))];

        $square = $this->whiteCanvas($side, $side);
        imagecopyresampled($square, $image, intdiv($side - $newWidth, 2), intdiv($side - $newHeight, 2), 0, 0, $newWidth, $newHeight, $width, $height);

        return $square;
    }

    /**
     * The crop is given on the turned picture. Cutting first and turning the small result needs far less memory, so
     * the corner is moved back to where it is before the turn.
     *
     * @param  array{x: int, y: int, size: int, rotate: int}  $crop
     */
    private function cropped(GdImage $image, array $crop): GdImage
    {
        [$width, $height] = [imagesx($image), imagesy($image)];
        ['x' => $x, 'y' => $y, 'size' => $size, 'rotate' => $rotate] = $crop;
        [$left, $top] = match ($rotate) {
            90 => [$y, $height - $x - $size],
            180 => [$width - $x - $size, $height - $y - $size],
            270 => [$width - $y - $size, $x],
            default => [$x, $y],
        };

        $side = min(ImageSize::Full->pixels(), $size);
        $square = $this->whiteCanvas($side, $side);
        imagecopyresampled($square, $image, 0, 0, $left, $top, $side, $side, $size, $size);

        return $rotate === 0 ? $square : (imagerotate($square, 360 - $rotate, 0) ?: throw new UnreadablePicture);
    }

    private function open(string $contents): GdImage
    {
        $image = @imagecreatefromstring($contents);
        if ($image === false) {
            throw new UnreadablePicture;
        }
        // Some PNG files have a colour table instead of colours.
        imagepalettetotruecolor($image);

        return $image;
    }

    private function whiteCanvas(int $width, int $height): GdImage
    {
        if ($width < 1 || $height < 1) {
            throw new UnreadablePicture;
        }
        $canvas = imagecreatetruecolor($width, $height) ?: throw new UnreadablePicture;
        imagefilledrectangle($canvas, 0, 0, $width - 1, $height - 1, 0xFFFFFF);

        return $canvas;
    }

    /** @return array{0: int, 1: bool} turn clockwise, then mirror */
    private function orientation(string $contents): array
    {
        // Only JPG: the others hardly ever carry it.
        if (! str_starts_with($contents, "\xFF\xD8")) {
            return [0, false];
        }

        $stream = fopen('php://temp', 'r+b') ?: throw new UnreadablePicture;
        fwrite($stream, $contents);
        rewind($stream);
        $exif = @exif_read_data($stream);
        fclose($stream);

        return self::ORIENTATIONS[is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1] ?? [0, false];
    }

    /** @param  callable(): bool  $write */
    private function write(callable $write): string
    {
        ob_start();
        try {
            $ok = $write();
        } finally {
            $file = (string) ob_get_clean();
        }

        return $ok && $file !== '' ? $file : throw new UnreadablePicture;
    }
}
