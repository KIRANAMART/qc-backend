# Customer login (KAN-162, IAM-B5)

Customer web and app sign in through `/customer/v1/auth/*` (Identity module). Wireframe: IAM-W5 (KAN-156).

## One account per person
- The **verified mobile** is the identity key. OTP sign-in on a new number creates the account (no separate sign up).
- **Email + password** and **Google** are other ways into the same account:
  - `PATCH /auth/me` adds an email (confirm link sent). `POST /auth/password/forgot` on that email adds a password.
  - Google is linked by its id, or by a **Google-verified** email that matches an account.
  - A new Google account gets `202 phone_required` + `google_link_token`; the app sends an OTP and calls
    `otp/verify` with the token, which links Google to that number's account (existing or new).
  - Email or Google accounts without a mobile add one with `POST /auth/me/phone` (OTP). A number that already
    has an account is refused (`409 PHONE_TAKEN`), an email that has one too (`409 EMAIL_TAKEN`). No silent merges.

## Endpoints
| Method | Path | Auth | What |
|---|---|---|---|
| POST | /auth/otp/request | - | SMS code (`throttle:auth.otp`) |
| POST | /auth/otp/verify | - | Sign in with code (+ optional `google_link_token`) |
| POST | /auth/register | - | Email + password account, confirm link 24 h |
| POST | /auth/email/verify | - | Confirm email with link token |
| POST | /auth/email/verification | - | Send confirm link again |
| POST | /auth/login | - | Email + password (`throttle:auth.login`) |
| POST | /auth/password/forgot, /auth/password/reset | - | Reset link 30 min, single use |
| POST | /auth/google | - | Google ID token |
| POST | /auth/refresh | - | Rotate tokens, session +30 days |
| POST | /auth/logout | customer | This device only |
| GET, PATCH | /auth/me | customer | Profile; complete profile (name required, email optional) |
| POST | /auth/me/phone | customer | Add a verified mobile |

## Rules (config/identity.php `customer`)
- OTP 6 digits, 5 min; new code after 30 s; max 3 resends per 15 min; 5 wrong codes lock the number 15 min.
  Per hour: 5 codes per number, 20 per IP (`config/api.php`). Codes are stored as HMAC only.
- Email login: 5 wrong passwords lock 15 min; email must be confirmed first; password 8+ with a letter and a number.
- Tokens: access `qcca_` 15 min, refresh `qccr_` single use (reuse ends the session), session 30 days rolling.
  Guard `auth:customer`; staff and customer tokens never work on each other's API.

## Third parties (behind contracts, real ones in integration tickets)
- SMS: `App\Modules\Notifications\Contracts\SmsSender`, driver `SMS_DRIVER=log` (code shows in the log). Real gateway: ENG-2.
- Google: `Application\CustomerAuth\Google\VerifiesGoogleIdToken`. Driver `CUSTOMER_GOOGLE_DRIVER`:
  `none` = off (503 `GOOGLE_SIGN_IN_UNAVAILABLE`); `google` = `Infrastructure\Google\GoogleIdTokenVerifier` (KAN-174):
  RS256 signature with Google's keys (`https://www.googleapis.com/oauth2/v3/certs`, cached per Google's
  `Cache-Control`, fetched again once on an unknown key id), `iss` Google, `aud` in `CUSTOMER_GOOGLE_CLIENT_IDS`
  (comma separated OAuth client ids, public values), `exp` with 60 s leeway. Library `firebase/php-jwt`.
  Google unreachable or no client id = 503 (customer uses OTP); bad token = 401. Setup: qc-gitops `docs/google-sign-in.md`.
- Tests use `tests/Fakes/FakeSmsSender` and `FakeGoogleIdTokenVerifier`; `tests/Fakes/FakeGoogleKeys` plays Google
  (own RSA keys + `Http::fake`) for the real verifier. `CustomerOneAccountJourneyTest` = OTP, email and Google end in one account.
- Dev (KAN-174): the customer web calls these endpoints through Kong with the browser IP in `X-Forwarded-For`
  (trusted from the pod network, `TRUSTED_PROXIES`), so the per-IP OTP limit counts each customer, not the web pod.
  OTP codes are in the API log (`kubectl logs deploy/qc-backend-api | grep 'SMS (log driver)'`), emails in the worker log.

Not here: guest cart merge on sign-in (Cart module, CRT tickets), customer blocking by support (admin CUS tickets).
