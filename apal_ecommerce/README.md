# APAL Homes & Stays — E-Commerce Platform

A dual-stream PHP/MySQL commerce platform for **Anointed Pillars Associates Limited**:

- **Design-Build Contracting** — architectural consultations, blueprint & BoQ
  purchases, turnkey finishing upgrades, and milestone-tranche-based project
  billing.
- **APAL Stays** — short-term apartment/villa rental bookings.

Both streams share one cart and one Paystack checkout.

## Requirements

- PHP 8.1+ (uses `declare(strict_types=1)`, `str_starts_with`/`str_ends_with`)
- MySQL 5.7+/MariaDB 10.3+ (uses `ENUM`, `TIMESTAMP`, `InnoDB` foreign keys)
- Apache with `mod_headers` (used for security headers in `.htaccess`); `mod_env`
  is optional (only needed if you choose the environment-variable config route
  below)
- `curl` PHP extension (Paystack API calls)

No Composer dependencies — this is a plain, framework-free MVC-style app.

## 1. Database setup

Fresh install:

```bash
mysql -u root -p < sql/apal_ecommerce.sql
```

This creates the `apal_ecommerce_db` database, all 11 tables, and seed data
(sample build packages, rental properties, and two demo user accounts).

**Already imported an earlier version of this schema?** Run the migration
instead of re-importing the full dump (it only adds the new
`client_purchases` table and the `users.failed_attempts` /
`users.lockout_until` login-throttle columns — see "What changed" below):

```bash
mysql -u root -p < sql/migration_v2_security_and_purchases.sql
```

## 2. App configuration

`config/database.php` defaults to `root` / no password on `localhost`
(standard XAMPP). Edit `DB_USER`/`DB_PASS` there if your MySQL account differs.

`config/app.php` auto-detects **development** vs **production**: any
`localhost`/`127.0.0.1`/`.local`/`.test` host (or CLI) runs in development
(verbose errors on); any other host — e.g. the CS server — runs in production
(errors suppressed, logged only). You can override this explicitly by setting
an `APP_ENV` environment variable to `development` or `production`.

## 3. Default accounts

The seed data creates:

- `admin@apalhomes.demo` — role `admin`
- `client@apalhomes.demo` — role `client`

Their password hashes are seeded as placeholders and **no plaintext password
is stored anywhere** — hashes can't be reversed. Before you can log in as
either, set a password you know:

```sql
-- Run in phpMyAdmin / mysql CLI, against apal_ecommerce_db
UPDATE users
SET password_hash = '$2y$10$REPLACE_WITH_A_REAL_BCRYPT_HASH'
WHERE email = 'admin@apalhomes.demo';
```

Generate a real hash with:

```bash
php -r "echo password_hash('YourChosenPassword123!', PASSWORD_BCRYPT, ['cost' => 10]), PHP_EOL;"
```

Alternatively, just register a normal account through the app's own sign-up
form, then promote it to admin for testing:

```sql
UPDATE users SET role = 'admin' WHERE email = 'you@example.com';
```

## 4. Paystack payment integration

The checkout flow uses Paystack's hosted payment page plus **two** independent
confirmation paths, so a payment settles even if the customer never makes it
back to your site:

1. **Browser callback** — Paystack redirects the customer back to
   `PaymentController.php?action=verify`, which calls Paystack's Verify
   Transaction API before marking anything as paid.
2. **Server-to-server webhook** — Paystack also calls
   `PaymentController.php?action=webhook` directly from its own servers,
   authenticated by an HMAC-SHA512 signature (the `x-paystack-signature`
   header), independent of the browser.

Both paths funnel into the same idempotent settlement logic, so whichever
arrives first does the work and the other is a safe no-op.

### Getting test keys

1. Create a free account at [paystack.com](https://paystack.com) and switch to
   **Test Mode**.
2. Go to **Settings → API Keys & Webhooks** and copy your Test Public Key
   (`pk_test_...`) and Test Secret Key (`sk_test_...`).
3. Plug them in — either directly in `config/paystack.php`, replacing the
   `pk_test_replace_with_your_paystack_public_key` / `sk_test_replace_with...`
   placeholders, **or** (preferred, so keys never sit in source) as environment
   variables `PAYSTACK_PUBLIC_KEY` / `PAYSTACK_SECRET_KEY` — see the commented
   `SetEnv` block at the bottom of `.htaccess`.
4. In the same **Settings → API Keys & Webhooks** page, set the **Webhook URL**
   to whatever `PAYSTACK_WEBHOOK_URL` resolves to for your deployment, e.g.:
   - Local: `http://localhost/apal_ecommerce/controllers/PaymentController.php?action=webhook`
   - CS server: `https://<your-cs-server-path>/controllers/PaymentController.php?action=webhook`

   Paystack's webhook sender needs a publicly reachable URL — on `localhost`
   you won't receive real webhook calls (use a tunnel like `ngrok` if you need
   to test that path specifically); the browser callback path still works fine
   locally on its own.
5. Use Paystack's [test card numbers](https://paystack.com/docs/payments/test-payments/)
   to run a full checkout in Test Mode.

## What changed in this revision

Starting from the original submission, the following were added/fixed:

- **`APP_ENV` auto-detection** (`config/app.php`) — was hardcoded to
  `'development'`, which would have leaked verbose PHP errors if deployed as-is.
- **Paystack webhook endpoint** (`controllers/PaymentController.php`,
  `action=webhook`) — a second, server-to-server confirmation path alongside
  the existing browser callback, signature-verified via HMAC-SHA512.
- **`client_purchases` table** — blueprint/BoQ and finishing-upgrade purchases
  previously vanished from the database the moment the cart was cleared at
  checkout, leaving no record a client could look back at. They're now
  recorded and shown under "My Blueprints & Finishing Upgrades" on the client
  project dashboard.
- **DB-backed login throttling** (`users.failed_attempts` /
  `users.lockout_until`) — replaces the previous session-based attempt
  counter, which could be bypassed by clearing cookies or opening a private
  window.
- **Admin `is_active` re-check on every request** (`Security::requireAdmin`)
  — a deactivated admin now loses access immediately rather than only at next
  login.
- **Server-side ENUM validation** on admin actions that previously trusted the
  dashboard's own `<select>` options (`update_project`'s `current_stage`,
  `create_package`'s `house_type`/`finishing_tier`, `create_rental`'s
  `property_type`) — now validated against `AdminModel`'s centralized option
  lists before hitting the database.

## 5. Video Walkthrough (`../APAL_walkthrough_merged.mp4`)

A complete end-to-end walkthrough (8m 31s) of the APAL Homes & Stays dual-stream PHP/MySQL e-commerce platform, covering turnkey residential Design-Build contracting, APAL Stays short-term rentals, Paystack Sandbox checkout, the Behind-the-Scenes (BTS) Admin Portal, and live MySQL/phpMyAdmin persistence.

- `0:00` Storefront Overview & Dual-Stream Architecture
- `0:40` Interactive Full-Scale CAD Blueprint Viewer (*The Meridian 4-Bedroom Executive Duplex*)
- `0:56` APAL Stays Short-Term Rental Showcase (*East Legon*, *Cantonments*, *Sakumono*)
- `1:00` Construction & Short-Stay Insurance Policy (CAR, Structural Warranty & Guest Liability)
- `1:16` Company Policies, Ghana Data Protection Act 843 & Paystack Sandbox Notice
- `1:32` Contact Page & Live Client Inquiry Submission
- `1:56` Unified One-Door Portal (Registration, Password Strength Meter & Demo Client Sign-In)
- `2:52` Stream 1: Design-Build Budget & Schedule Estimator + Cedar Bungalow Blueprint Purchase
- `3:28` Paid Architectural Consultation Booking with Live AJAX Slot Availability Check
- `4:16` Client Build Portal: Active Contract `APAL-PRJ-2026-01` & Queuing Milestone Tranche 2
- `4:44` Stream 2: APAL Stays Live AJAX Date Availability & Rate Calculation (`GH₵ 3,000.00`)
- `5:20` Unified Cross-Stream Shopping Cart (Design-Build + APAL Stays, `GH₵ 351,150.00` Total)
- `5:40` Paystack Sandbox Hosted Checkout (Mobile Money Authorization)
- `6:04` Official Paystack Verified Payment Receipt (`APAL-TX-20261214-9B2312BE`)
- `6:36` One-Door Admin Sign-In & Behind-the-Scenes (BTS) Control Center
- `7:00` Live Revenue KPIs, Updated Contract Balance & Transaction Ledger Audit
- `7:32` Updating Client Inquiry Status in Admin Dashboard
- `7:52` phpMyAdmin Database Verification (11 Relational Tables in MySQL)
