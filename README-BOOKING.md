# Booking backend setup

## 1. Database
1. Create a MySQL database in phpMyAdmin.
2. Import `sql/schema.sql` (includes default tickets/prices).

## 2. Config
1. Copy `config/config.example.php` → `config/config.php`.
2. Fill DB credentials, `app_url` (real HTTPS URL in production), Bachs keys, `setup_key`, **`cron_key`** (separate from setup), `app_secret`, admin notify email.
3. Set **`admin_path`**: 24–64 lowercase alphanumeric characters (not `admin`). Generate e.g. `php -r "echo substr(bin2hex(random_bytes(16)),0,24), PHP_EOL;"`
4. Set **`admin_entry_pin_hash`**: bcrypt of a **6–12 digit** entry PIN — `php -r "echo password_hash('YOUR_PIN', PASSWORD_DEFAULT), PHP_EOL;"`
5. Keep `admin_path` in sync with nginx / Apache rewrite placeholders (`ADMIN_PATH_SLUG` in `nginx.example.conf` and root `.htaccess`). On the live host copy, replace every `ADMIN_PATH_SLUG` with the real slug, then optionally run `php tools/check-admin-path-deploy.php`.

## 3. Admin account
1. Copy `setup-admin.example.php` → `setup-admin.php` on the server (gitignored).
2. Open `/setup-admin.php`, enter setup key + email/password.
3. **Delete `setup-admin.php`** from the server immediately.
4. Sign in at `https://YOUR_DOMAIN/{admin_path}/login.php` — enter the **entry PIN**, then email/password.
5. Generate a **Gate PIN** under Admin → Gate PIN (ticket scan PIN; different from admin entry PIN).

Direct `/admin/` and `/admin/*.php` must return **404**. Do not bookmark or publish the secret path.

### Local PHP built-in server
```bash
php -S 127.0.0.1:8080 router.php
```
`router.php` rewrites `/{admin_path}/…` → `/admin/…` and blocks direct `/admin/*.php`.

## 4. Web server notes (exposure verification)
Live probes against kingdav.com (Phase 0a):
- `Server: nginx` (no Apache `Via` / `X-Powered-By` observed).
- `/lib/*`, `/config/*`, `/sql/`, `/emails/`, `/database/` → **403** (already denied on live).
- `/setup-admin.php` → **404** (not deployed).
- Apply `nginx.example.conf` denies + admin rewrite on deploy; re-probe after changes.
- If the host ever uses Nginx→Apache, confirm `.htaccess` still applies and re-check the same paths over HTTP.

## 5. Bachs webhook
Point Bachs webhook URL to:
`https://YOUR_DOMAIN/api/webhooks/bachs.php`

Subscribe at least to:
- `collection.succeeded` (primary fulfilment signal; includes `OVERPAID` — fulfilment compares **expected_amount** / original charged amount, never `received_amount` or settlement/fees)
- `checkout.completed` (fulfil only when `payment_status=paid`; ignore `no_payment_required`)
- `checkout.expired`
- `refund.paid`

Do **not** treat `collection.failed` as a terminal booking failure — Bachs keeps the checkout open for retry.

Unknown-booking webhooks are logged, stored with outcome `unknown_booking`, and re-tried by cron reconciliation (not silently lost forever).

### Database auto-updates
Pending migrations in `database/auto-migrations/` apply automatically on app bootstrap (booking, gate, admin — locked + idempotent).
Signed-in admin pages also show a green banner when updates ran in that request. Manual SQL under `sql/patches/` is optional fallback only.

Gate flow: scan QR → enter staff PIN → review guest → tap **Admit guest** (saved once). Re-scans still work and show **Already admitted**; the QR does not expire.

Booking age check: guests confirm **I am 18 or older** (checkbox). Date of birth is no longer collected.

## 6. Incomplete bookings
- Starting checkout emails the buyer a **Complete payment** link.
- Cancel/return from Bachs lands on `resume.php` for that booking.
- Rebooking the same ticket with the same email **resumes** the open booking (no duplicate).
- Schedule a cron hit every 10–15 minutes (prefer header auth):
  ```bash
  curl -H "X-Cron-Key: YOUR_CRON_KEY" "https://YOUR_DOMAIN/api/cron/booking-maintenance.php"
  ```
  Query `?key=` still works but can leak into logs — prefer `X-Cron-Key`. Uses **`cron_key` only** (no `setup_key` fallback).

## 7. Landing page
`index.php` renders tickets from the database; booking CTAs go to `book.php`.
On mobile (≤640px), hero date/time/venue sit at the bottom of the hero; desktop layout is unchanged.
