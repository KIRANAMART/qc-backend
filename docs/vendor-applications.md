# Vendor applications and KYC review (KAN-314)

How a business becomes a vendor. Code: `app/Modules/Partners`, tables in the Postgres schema `partners`. Defaults come from the wireframes VND-W1 (KAN-310) and VND-W3 (KAN-312). The vendor's side (register, upload files, send): [vendor-registration.md](vendor-registration.md).

## States

```
draft ──► submitted ──► approved
            ▲  │  └────► rejected
            │  ▼
     changes_requested
```

- `Domain/Enums/VendorApplicationStatus` holds the allowed steps. `Application/Applications/ApplicationFlow` is the only code that changes a status: it locks the row, checks the step and writes a history row.
- Approved and rejected are final. A rejected business starts a new application (`previous_application_id`).
- "Resubmitted" is `submitted` with `submit_count` 2 or more, not a status.
- Staff never see drafts (404, not in the list).

## Endpoints (`/admin/v1`)

| Method and path | Permission | Notes |
|---|---|---|
| `GET /partners/applications` | `partners.onboarding.view` | `status`, `search` (shop or legal name, number, full owner mobile), `city_id`, `delivery_mode`, `direction`, `page`, `per_page`. Oldest first for `submitted` and `changes_requested`. `meta.status_counts` ignores search and filters |
| `GET /partners/applications/{id}` | `partners.onboarding.view` | writes an audit entry |
| `PATCH /partners/applications/{id}/documents/{document}` | `partners.onboarding.approve` | `mark`: `ok`, `needs_change`, `to_check` |
| `POST /partners/applications/{id}/reveal-bank-account` | `partners.onboarding.approve` | full account number, writes an audit entry |
| `POST /partners/applications/{id}/request-changes` | `partners.onboarding.approve` | `submit_count`, `changes[]` (`item`, `reason`, `message`) |
| `POST /partners/applications/{id}/approve` | `partners.onboarding.approve` | `submit_count` |
| `POST /partners/applications/{id}/reject` | `partners.onboarding.approve` | `submit_count`, `reason`, `note` (staff only; required for `fake_document` and `other`) |

Super admin and admin decide. A city head reads the applications of their own city (`partners.onboarding.view`, added in KAN-314): files can't be marked, and tax, licence, bank and contact details are masked (`private_masked`).

## 409 codes

| Code | When |
|---|---|
| `VENDOR_APPLICATION_ALREADY_DECIDED` | approved or rejected before you; `detail` has the name |
| `VENDOR_APPLICATION_WAITING_FOR_VENDOR` | someone asked the vendor for changes |
| `VENDOR_APPLICATION_SENT_AGAIN` | your page shows an older `submit_count` |
| `VENDOR_APPLICATION_DOCUMENTS_NOT_OK` | approve before every file is OK |
| `VENDOR_TAX_ID_IN_USE` | another vendor has this GSTIN or PAN |
| `VENDOR_LOGIN_PHONE_TAKEN`, `VENDOR_LOGIN_EMAIL_TAKEN` | the owner already has a vendor login |

## Approve: exactly once

One transaction: vendor (`partners.vendors`, number `VN-000012`), owner login (`Identity\Contracts\CreatesVendorOwner`), history, audit and the event `partners.vendor_approved.v1`. The row lock makes a second approve wait, and then it gets a 409. Unique indexes on `application_id`, GSTIN hash and PAN hash are the last guard. SMS and email go out after the commit: "your shop is approved, set your password", 48 hours.

## Files

- `DocumentType::requiredFor()` is the only place that says which files are needed: GST certificate, PAN card, bank proof, address proof; FSSAI licence when they sell food; drug licence when they sell medicines.
- **Not confirmed yet:** the GST certificate is always required, so a shop without a GSTIN can't join. To allow it, change that method (the columns `gstin` are nullable already) and the GSTIN rule in `ApplicationProblems`.
- A newer file gets its own row and sets `replaced_at` on the old one; only one current file per kind (unique index).
- Asking for a change marks the file `needs_change`. When the vendor sends the application again, those files go back to `to_check`, files marked OK stay OK.
- `POST .../documents/{document}/link` gives a link that opens the file for 5 minutes. It needs `partners.onboarding.approve` and writes the audit entry `vendor_application.document_opened`.

## Private data

- GSTIN, PAN, licence numbers and bank details are encrypted with `APP_KEY` (Laravel `encrypted` cast). The search for a used GSTIN or PAN compares a keyed hash (`HashesTaxIds`), also made with `APP_KEY`. **Changing `APP_KEY` makes these values unreadable and the hashes wrong**: put the old key in `APP_PREVIOUS_KEYS` and save all rows again.
- Audit entries (`vendor_application.*`, `vendor.created`), events, SMS and emails never contain these numbers, and not what staff typed to the vendor.

## On dev (KAN-322)

qc-gitops `envs/dev/qc-backend/values.yaml` sets `VENDOR_APPLICATION_URL` (status page in SMS and emails) and the private bucket for the files (`VENDOR_DOCUMENTS_DISK=media`, `MEDIA_*`). How to check the bucket: qc-gitops `docs/kyc-files.md`. The whole review, from submit to the owner's first sign-in, is tested by qc-admin-web `pnpm test:e2e:dev vendor-applications`.

## Try it without the vendor portal

```bash
php artisan tinker --execute='$c = App\Modules\Stores\Domain\Models\City::first() ?? App\Modules\Stores\Domain\Models\City::factory()->create(["name" => "Bengaluru"]);
echo App\Modules\Partners\Domain\Models\VendorApplication::factory()->submitted()->create(["city_id" => $c->id])->id;'
```

Tests: `tests/Feature/Partners`, `tests/Unit/Partners`.
