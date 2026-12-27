<?php

declare(strict_types=1);

use App\Modules\Catalog\Application\Media\UnreadablePicture;
use App\Modules\Catalog\Infrastructure\Media\GdPictures;

/** 400 x 200, each quarter another colour: red, green / blue, yellow. */
function quarters(): GdImage
{
    $image = imagecreatetruecolor(400, 200);
    foreach ([[0, 0, 0xFF0000], [200, 0, 0x00FF00], [0, 100, 0x0000FF], [200, 100, 0xFFFF00]] as [$x, $y, $colour]) {
        imagefilledrectangle($image, $x, $y, $x + 199, $y + 99, $colour);
    }

    return $image;
}

/** A JPG that says "turn me", as phones save it. */
function jpegWithOrientation(int $orientation): string
{
    ob_start();
    imagejpeg(quarters(), null, 95);
    $jpeg = (string) ob_get_clean();
    $exif = "Exif\0\0MM\0*".pack('N', 8).pack('n', 1).pack('nnNnn', 0x0112, 3, 1, $orientation, 0).pack('N', 0);

    return substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
}

/** @return list<string> the nearest colour at the four corners: top left, top right, bottom left, bottom right */
function corners(string $file): array
{
    $image = imagecreatefromstring($file);
    [$right, $bottom] = [imagesx($image) - 5, imagesy($image) - 5];

    return array_map(function (array $point) use ($image): string {
        ['red' => $r, 'green' => $g, 'blue' => $b] = imagecolorsforindex($image, imagecolorat($image, ...$point));

        return match ([$r > 128, $g > 128, $b > 128]) {
            [true, false, false] => 'red', [false, true, false] => 'green', [false, false, true] => 'blue',
            [true, true, false] => 'yellow', [true, true, true] => 'white', default => 'other',
        };
    }, [[5, 5], [$right, 5], [5, $bottom], [$right, $bottom]]);
}

it('puts a phone picture upright and drops the camera data', function (int $orientation, array $expected, array $size): void {
    $pictures = new GdPictures;
    $file = jpegWithOrientation($orientation);
    $info = $pictures->inspect($file);
    $clean = $pictures->clean($file);

    expect([$info->width, $info->height])->toBe($size)
        ->and(array_slice(getimagesizefromstring($clean), 0, 2))->toBe($size)
        ->and(corners($clean))->toBe($expected)
        ->and($clean)->not->toContain('Exif');
})->with([
    'as it is' => [1, ['red', 'green', 'blue', 'yellow'], [400, 200]],
    'mirrored' => [2, ['green', 'red', 'yellow', 'blue'], [400, 200]],
    'upside down' => [3, ['yellow', 'blue', 'green', 'red'], [400, 200]],
    'mirrored upside down' => [4, ['blue', 'yellow', 'red', 'green'], [400, 200]],
    'mirrored, on its side' => [5, ['red', 'blue', 'green', 'yellow'], [200, 400]],
    'turn right' => [6, ['blue', 'red', 'yellow', 'green'], [200, 400]],
    'mirrored, on the other side' => [7, ['yellow', 'green', 'blue', 'red'], [200, 400]],
    'turn left' => [8, ['green', 'yellow', 'red', 'blue'], [200, 400]],
]);

it('shows the whole picture on a white square and never makes it larger', function (): void {
    $files = (new GdPictures)->shopSizes(jpegWithOrientation(1), null);

    expect(array_map(fn (string $file): int => getimagesizefromstring($file)[0], $files))->toBe(['thumb' => 160, 'card' => 400, 'full' => 400])
        ->and(corners($files['full']))->toBe(['white', 'white', 'white', 'white']);
});

it('cuts the square out of the turned picture', function (int $rotate, int $x, int $y, array $expected): void {
    $files = (new GdPictures)->shopSizes(jpegWithOrientation(1), ['x' => $x, 'y' => $y, 'size' => 200, 'rotate' => $rotate]);

    expect(corners($files['full']))->toBe($expected);
})->with([
    'left part' => [0, 0, 0, ['red', 'red', 'blue', 'blue']],
    'right part' => [0, 200, 0, ['green', 'green', 'yellow', 'yellow']],
    'turned right, top' => [90, 0, 0, ['blue', 'red', 'blue', 'red']],
    'turned right, bottom' => [90, 0, 200, ['yellow', 'green', 'yellow', 'green']],
    'upside down, left' => [180, 0, 0, ['yellow', 'yellow', 'green', 'green']],
    'turned left, top' => [270, 0, 0, ['green', 'yellow', 'green', 'yellow']],
]);

it('puts see-through parts on white', function (): void {
    $image = imagecreatetruecolor(300, 300);
    imagealphablending($image, false);
    imagesavealpha($image, true);
    imagefilledrectangle($image, 0, 0, 299, 299, imagecolorallocatealpha($image, 0, 0, 0, 127));
    ob_start();
    imagepng($image);
    $png = (string) ob_get_clean();

    expect(corners((new GdPictures)->clean($png)))->toBe(['white', 'white', 'white', 'white'])
        ->and(corners((new GdPictures)->shopSizes($png, null)['thumb']))->toBe(['white', 'white', 'white', 'white']);
});

it('knows what is not a picture', function (): void {
    expect((new GdPictures)->inspect('<svg/>'))->toBeNull()
        ->and((new GdPictures)->inspect(''))->toBeNull()
        ->and(fn () => (new GdPictures)->clean('nothing'))->toThrow(UnreadablePicture::class);
});
