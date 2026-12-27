<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use RuntimeException;

/** The file looks like a picture but can't be opened. Trying again does not help. */
final class UnreadablePicture extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('The picture could not be opened.');
    }
}
