# Media library (KAN-369, KAN-405)

Pictures of products, categories and brands. Each is saved once; everything that uses it shows a new crop or picture at once. Code: `app/Modules/Catalog/Application/Media`. Defaults come from the wireframe KAN-364.

## Upload

1. `POST /admin/v1/catalog/media/uploads` with `file_name`, `content_type`, `size_bytes`, `used_for` gives a signed link for 5 minutes.
2. The browser (or the admin web server) sends the file there with `PUT` and the given header.
3. `POST .../uploads/{id}/complete` looks inside the file, puts it in the library (`status: processing`) and queues `ResizeImage`.
4. The job makes three square WebP files: `thumb` 160, `card` 480, `full` 1200 px. Then `status: ready`.

JPG, PNG or WebP; up to 10 MB, 8000 px a side and 25 megapixels; at least 800 x 800 px for products, 512 x 512 for categories and brands. The same file again gives the image that is there (200, `meta.already_in_library`).

## Other endpoints

| Method and path (`/admin/v1/catalog/media`) | Permission |
|---|---|
| `GET /`, `GET /{id}` (with `used_by` and `original_url`) | `catalog.media.view`, or create/edit of products, categories or brands |
| `POST /uploads`, `POST /uploads/{id}/complete` | create/edit of media, products, categories or brands |
| `POST /{id}/crop` | `catalog.media.edit`, or create/edit of products |
| `PATCH /{id}` (alt text), `POST /{id}/replace` | `catalog.media.edit` |
| `DELETE /{id}` | `catalog.media.delete` |

Crop is always from the original, so it can be undone with `crop: null`. Replace takes an upload that was sent but not completed. While new sizes are made, the old ones stay visible.

## Files

| Folder | What | Who may read |
|---|---|---|
| `catalog/incoming/` | uploads that are not checked yet | nobody |
| `catalog/originals/` | the original, upright, without camera and place data | staff, 5 minute links |
| `catalog/images/{image}/{revision}/` | shop sizes, never changed after writing | customers |

- A new crop or picture gets a new revision and so a new address: browsers and the CDN can keep files for ever. Old sizes are deleted a day later.
- `catalog:clean-up-media` (hourly) deletes unfinished uploads after a day and restarts jobs that got lost.

## Settings

| Variable | Default | |
|---|---|---|
| `CATALOG_MEDIA_DISK` | `local` | `media` = the bucket (`MEDIA_*`). API and worker must see the same files, so on a cluster it must be `media`. |
| `CATALOG_MEDIA_URL` | empty | CDN address in front of `catalog/images` only (KAN-381). Empty = signed links of 60 minutes. |

- The job runs on Horizon queue `media`, one at a time (`supervisor-media`). A 25 megapixel photo needs about 240 MB in the worker; give the worker pod at least 768 MB.
- PHP needs `gd` (with WebP) and `exif`. Locally without Horizon: `php artisan queue:work --queue=media,default`.
- GD ignores colour profiles, so pictures of some phones look slightly paler.

## Error codes

400: `IMAGE_TOO_LARGE`, `IMAGE_TYPE_NOT_ALLOWED`, `IMAGE_TOO_SMALL`, `IMAGE_TOO_MANY_PIXELS` (the file is deleted, ask for a new link). 409: `IMAGE_NOT_UPLOADED`, `IMAGE_UNREADABLE`, `IMAGE_IN_USE` (`used_by`), `IMAGE_VERSION_CONFLICT`.

Tests: `tests/Feature/Catalog/MediaTest.php`, `tests/Unit/Catalog/GdPicturesTest.php`.
