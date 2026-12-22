# Vendor registration and KYC files (KAN-316)

How a business applies to sell with us, before it has a vendor login. What staff do with the application: [vendor-applications.md](vendor-applications.md). Code: `app/Modules/Partners` (`Application/Registration`, `Application/Documents`, `Http/routes/vendor_v1.php`). Defaults come from the wireframe VND-W3 (KAN-312).

## Endpoints (`/vendor/v1`)

| Method and path | Login | Notes |
|---|---|---|
| `GET /stores/cities` | none | cities for the form |
| `POST /partners/registration/otp/request` | none | `phone`; 202, code by SMS; `throttle:auth.otp` |
| `POST /partners/registration/otp/verify` | none | `phone`, `code`; token + application, starts a draft or opens the last one |
| `POST /partners/registration/logout` | applicant | ends this session |
| `GET /partners/application` | applicant | the form and the status page |
| `PATCH /partners/application/{business,owner,documents,bank}` | applicant | one step; `complete` true or false |
| `POST /partners/application/uploads` | applicant | link to send one file; `throttle:partners.uploads` |
| `POST /partners/application/uploads/{upload}/complete` | applicant | checks the file, then it counts |
| `POST /partners/application/documents/{document}/link` | applicant | 5-minute link to view an own file |
| `POST /partners/application/submit` | applicant | the first submit and "Send again" |
| `POST /partners/application/start-new` | applicant | after a reject |
| `POST /admin/v1/partners/applications/{id}/documents/{document}/link` | staff, `partners.onboarding.approve` | 5-minute link, writes an audit entry |

## Session

- The code goes through the same rules as the customer login code (Identity `ConfirmsApplicantMobile`), but one can't be used for the other.
- Guard `auth:vendor-applicant`, token `qcvp_...` (only its hash is stored). It opens only the newest application of that mobile, never the vendor portal. It ends after 8 hours without a request, or 7 days.
- There is no application id in any path: it always comes from the session.
- A mobile that has a vendor login gets 409 `VENDOR_LOGIN_EXISTS`, but only after the right code. An approved owner who did not set a password yet still sees the status.
- One open application per mobile (unique index).

## Steps

- `complete: true` ("Save and continue") checks the whole step and saves nothing when something is wrong. `complete: false` ("Save and exit") keeps half-typed input; only types and lengths are checked.
- `ApplicationProblems` is the only place with the rules of a complete application: GSTIN, PAN, IFSC, account number, pincode, FSSAI and drug licence with at least 30 days left, required files, shop name not used by a vendor of the city. **Formats only**: staff compare the numbers with the files.
- GSTIN, PAN and IFSC are saved in capitals without spaces. The account number is always masked in answers, and must be typed twice when it is sent.
- Submit checks everything again and lists what is `missing`. "Details are true" and "I agree to the vendor terms" are needed the first time (`terms_accepted_at`).
- After a change request only the asked items are open. A file and the numbers next to it are one item; changing one of them counts as fixed. "Send again" needs every asked item to be changed.
- The vendor never sees staff names, the internal note or the marks on files.

## Files

1. `POST uploads` with type, name, content type and size: PDF, JPG or PNG, up to 5 MB, else 400.
2. The browser sends the file with `PUT` to the link, straight to the bucket.
3. `POST uploads/{id}/complete`: the server reads the size and looks inside the file. Too large, another type or a PDF with a password: 400 and the file is deleted. Otherwise the checked bytes are saved under a new key, so the old upload link can't change them any more.

- **The link itself does not limit the size.** Someone can send a larger file to the bucket, but it never becomes a document and is deleted at step 3 or by the daily clean-up. Links are limited to 60 per hour per session (`RATE_LIMIT_VENDOR_UPLOADS_PER_HOUR`).
- A replaced file is deleted in a draft and kept for staff after the first submit (`replaced_at`).
- Files are private. Every view needs a signed link that ends after 5 minutes; whoever has the link can open it until then.
- Disk: `VENDOR_DOCUMENTS_DISK`. `local` = `storage/app/private`, with signed links to this server. `media` = private bucket through the S3 API (`config/filesystems.php`, `MEDIA_*`).

## Clean-up

`php artisan partners:delete-old-drafts`, daily at 03:15 IST: applications never sent, with their files, 30 days after the last save; uploads nobody finished; ended sessions.

## Error codes

| Code | When |
|---|---|
| 409 `VENDOR_LOGIN_EXISTS` | this mobile has a vendor login |
| 409 `VENDOR_APPLICATION_ALREADY_SUBMITTED`, `VENDOR_APPLICATION_ALREADY_DECIDED` | nothing can change now |
| 409 `VENDOR_APPLICATION_ITEM_LOCKED` | staff did not ask for this change (`item`) |
| 409 `VENDOR_APPLICATION_INCOMPLETE` | submit; `missing[]` has step, item, field, message |
| 409 `VENDOR_APPLICATION_NOT_ALL_FIXED` | send again; `items[]` still to change |
| 409 `VENDOR_APPLICATION_NOT_REJECTED` | start-new without a reject |
| 409 `DOCUMENT_NOT_UPLOADED` | complete before the file arrived |
| 400 `DOCUMENT_TOO_LARGE`, `DOCUMENT_TYPE_NOT_ALLOWED`, `DOCUMENT_LOCKED` | the file was refused and deleted |

## For later tickets

- KAN-320: keep the token in an httpOnly cookie. Send the file to `url` without our token.
- KAN-324: set the disk and `MEDIA_*` for dev in qc-gitops (bucket `kiranamart-dev-media`, sealed secret `object-storage-s3`), then check uploads on dev. **Not tested against Oracle yet**, above all whether the browser may send files there directly (CORS). If not, the vendor portal's server can forward the `PUT`; this API stays the same.
- The text of the vendor terms does not exist yet.
