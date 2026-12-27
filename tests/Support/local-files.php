<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Gives the test an own folder for the local disk. Storage::fake() breaks signed local links. */
function useOwnLocalDisk(): void
{
    config(['filesystems.disks.local.root' => storage_path('framework/testing/media-'.Str::random(8))]);
    Storage::forgetDisk('local');
}

/**
 * Deletes that folder, and never another one: afterEach also runs when beforeEach did not (database down), and then the
 * local disk is still storage/app/private with the files of the developer.
 */
function deleteOwnLocalDisk(): void
{
    $root = (string) config('filesystems.disks.local.root');
    if (str_starts_with($root, storage_path('framework/testing/media-'))) {
        File::deleteDirectory($root);
    }
}
