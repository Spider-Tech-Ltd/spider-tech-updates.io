# Spider Technologies — Training & Online Learning Platform System Audit

**Audit Date:** 2026-12-07  
**Branch Audited:** `main` (`f016925`) -> working branch `feature/training-learning-platform`  
**Status:** Verified against repository source code, SQL schemas, migrations, and CI/CD configuration.

---

## 1. Executive Summary

The existing Spider Technologies website (`spidertech.com.ng`) is a custom **PHP 8.2+ Model-View-Controller (MVC)** application backed by **MySQL (InnoDB / PDO)**, using **Bootstrap**, **jQuery**, and **Alpine.js 3** on the frontend, **PHPMailer** for transactional email, **Dompdf** for PDF receipts, **Paystack** (pure cURL) for training cohort payments, and a **GitHub Actions -> SSH cPanel** CI/CD pipeline.

This audit distinguishes strictly between **verified existing functionality** (observed directly in code and schema files) and **unverified/runtime-dependent items** (e.g., live production MySQL state, which is not accessible locally and was not touched).

---

## 2. Verified Existing Application Architecture

### 2.1 Entry Point & Routing
- **Front Controller:** `index.php` starts PHP sessions, loads `config/config.php`, `config/database.php`, `utils/Router.php`, `utils/CSRF.php`, and `utils/Utils.php`, registers all application routes in `$routes`, and dispatches via `$router->handleRequest()`.
- **URL Rewriting:** `.htaccess` routes non-file, non-directory requests to `index.php?url=$1`, blocks execution of scripts in `uploads/`, `storage/`, and `images/`, denies dotfiles and sensitive files (`db_config.php`, `*.sql`, `*.neon`, `*.xml`, `composer.json`, etc.), and configures GZIP, caching, and security headers (`X-Content-Type-Options`, `X-Frame-Options: SAMEORIGIN`, `X-XSS-Protection`, `Referrer-Policy`).
- **Router (`utils/Router.php`):** Performs exact string matches first, then converts `{param}` placeholders into `([^/]+)` regex patterns in route registration order. Supports legacy `?route=` fallback.
- **Autoloading (`config/config.php`):** Uses `spl_autoload_register` across `models/`, `controllers/`, `utils/`, and `config/`, plus Composer's `vendor/autoload.php`.
- **Database Access (`config/database.php`):** `Database::getConnection()` connects via PDO MySQL using `config/db_config.php` with `.env` fallback (`Env::get()`), `PDO::ERRMODE_EXCEPTION`, 5-second timeout, and a 2-attempt retry loop.

### 2.2 Current Training Page Implementation
- **Routes:**
  - `GET /trainings` -> `TrainingController::index()`
  - `GET /trainings/detail` & `GET /trainings/detail/{id}` -> `TrainingController::detail($id)`
  - `GET /trainings/register` -> `TrainingController::register()`
  - `POST /trainings/submit` -> `TrainingController::submit()`
  - `GET /trainings/payment/callback` -> `TrainingController::paymentCallback()`
  - `POST /trainings/payment/webhook` -> `TrainingController::paymentWebhook()`
  - `GET /trainings/invoice` -> `TrainingController::viewInvoice()`
- **Models:**
  - `TrainingModel`: Fetches records from `trainings_tb` (`show_on_home = 1`), dynamic form fields from `training_form_fields`, stores JSON registration payloads in `training_registrations`, resolves effective fee (`training_cohorts.payment_amount` override > `trainings_tb.payment_amount` default).
  - `CohortModel`: Manages `training_cohorts` (cohort number, dates, capacity, deadlines, topbar announcements, fee overrides).
- **Views & Design System:**
  - `views/layout/header.php` & `views/layout/footer.php`: Shared responsive site header with top utility bar, announcement ticker, centered navigation (`Home`, `About Us`, `Services`, `Projects`, `Events`, `Trainings`, `Blog`, `Contact Us`), Alpine.js 3 (`@alpinejs/collapse`), Material Symbols Outlined, Font Awesome 6, Google Fonts (`Chakra Petch`, `Poppins`, `Open Sans`).
  - Brand palette (`css/trainings.css`, `css/training-detail.css`): Primary Orange `#f48221`, Dark Ink `#110f0d`, Slate surface `#f8fafc`, Border `#e2e8f0`, Body `#374151`, Muted `#5a6474`.
  - `views/trainings/index.php`: 3-column responsive card grid (`col-lg-4 col-md-6`) with fee badge (`Free` / `₦XX,XXX`), dynamic cohort status badge (`resolve_training_status_badge()`), cover image with SVG fallback, and Corporate Training CTA banner.
  - `views/trainings/detail.php`: 8/4 desktop split with program cover, rich-text description, structured Program Details table, and sticky sidebar with schedule, duration, fee, cohort callout, and registration button.
  - `views/trainings/register.php`: Alpine.js multi-step progressive application form (`Basic Info` -> `Demographic Info` -> `Professional / Business Info` -> `Additional Info` -> `Payment` when paid), submitting via AJAX to `/trainings/submit`.

### 2.3 Existing Database Schema & Relationships
Verified from `database/spider_tech_updated_db.sql`, `database/dynamic_registration_system.sql`, `database/feeds_system.sql`, and `database/migrations/*.php|*.sql`:

| Table | Purpose | Key Columns & Relationships |
|---|---|---|
| `trainings_tb` | Training programs catalogue | `id` (PK), `training_name`, `training_description`, `training_details`, `training_icon`, `training_image`, `show_on_home`, `sort_order`, `registration_available`, `payments_enabled`, `payment_amount` (kobo), `start_date`, `end_date`, `training_time`, `certified_count` |
| `training_cohorts` | Cohort schedules per training | `id` (PK), `training_id` (FK -> `trainings_tb.id`), `cohort_number`, `cohort_name`, `slug` (UNIQUE), `start_date`, `end_date`, `registration_open`, `show_topbar_banner`, `custom_announcement`, `registration_deadline`, `capacity`, `payment_amount` (nullable override), `status` |
| `training_form_fields` | Dynamic registration form builder | `id` (PK), `program_id` (FK -> `trainings_tb.id`), `field_name`, `field_label`, `field_type`, `is_required`, `options` (JSON), `field_order`, `field_section`, `field_width` |
| `training_registrations` | Submitted training applications | `id` (PK), `program_id` (FK -> `trainings_tb.id`), `cohort_id` (nullable), `user_data` (JSON), `registration_type`, `payment_status`, `payment_reference` (UNIQUE), `amount_paid`, `currency`, `paid_at`, `invoice_number` (UNIQUE), `invoice_sent_at`, `created_at` |
| `payment_transactions` | Paystack financial ledger | `id` (PK), `application_id`, `program_id`, `cohort_id`, `reference` (UNIQUE), `paystack_reference`, `amount` (kobo), `currency`, `channel`, `status`, `gateway_response`, `customer_email`, `metadata`, `paid_at`, `created_at`, `updated_at` |
| `members` | Registered forum/community users | `id` (PK), `uuid` (UNIQUE), `username` (UNIQUE), `email` (UNIQUE), `password_hash`, `name`, `role`, `avatar`, `status`, `is_verified`, `terms_accepted`, `verification_token`, `token_expiry`, `reset_token`, `reset_expiry`, `last_active_at`, `created_at` |
| `admin_tb` | CMS administrators | `admin_id` (PK), `admin_name`, `admin_password` (bcrypt with legacy upgrade path), `privilege` (`Super Admin`, `Admin`, `Editor`, `Moderator`), `profile_pic`, `lastlogin` |
| `admin_notifications` | Admin console notification bell | `id`, `type`, `message`, `link`, `is_read`, `created_at` |

### 2.4 Existing Authentication & Registration Flow
- **Member Authentication (`AuthController`, `AuthModel`, `PasswordResetController`, `VerificationController`):**
  - Uses `members` table with `password_hash(..., PASSWORD_DEFAULT)` and `password_verify()`.
  - Strong password regex enforced on sign-up and reset (`>=8` chars, upper, lower, digit, special char).
  - Email verification token (64-char hex, 24h expiry) and 6-digit password reset code (1h expiry).
  - Session variables: `$_SESSION['member_id']`, `member_uuid`, `member_name`, `member_status`, `terms_accepted`.
  - `BaseController` checks `status === 'Suspended'` and `terms_accepted === 0` on every authenticated request (with whitelisted routes).
- **Admin Authentication (`AdminBaseController`, `AdminController`, `AdminModel`):**
  - Uses `admin_tb` table. Session variables: `$_SESSION['admin_id']`, `admin_name`, `admin_privilege`, `admin_profile_pic`.
  - Automatically upgrades any legacy plaintext password in `admin_tb` to `password_hash()` upon successful login.

### 2.5 Existing Paystack Integration
Verified in `utils/PaystackService.php`, `models/PaymentModel.php`, `controllers/TrainingController.php`, `utils/InvoiceRenderer.php`, and `utils/MailHelper.php`:
- **Pure cURL, zero external SDKs.** Reads `PAYSTACK_SECRET_KEY`, `PAYSTACK_PUBLIC_KEY`, `PAYSTACK_PAYMENT_URL`, `PAYSTACK_TIMEOUT_SECONDS`, `PAYSTACK_VERIFY_SSL` via `Env::get()`.
- **Initialization:** Backend builds `STP_{program}_{cohort}_{time}_{rand}` reference, calls `POST /transaction/initialize`, persists pending row in `payment_transactions`, redirects learner to `authorization_url`.
- **Callback Verification:** `/trainings/payment/callback` verifies via `GET /transaction/verify/{reference}`, validates `currency === 'NGN'` and exact `amount === expectedAmountKobo`, atomically marks transaction success (`WHERE reference = :reference AND status != 'success'`), updates registration, generates `STP-INV-YYYYMM-XXXX` invoice, and emails PDF receipt once.
- **Webhook Security:** `/trainings/payment/webhook` verifies `X-Paystack-Signature` using `hash_hmac('sha512', $rawBody, $secretKey)` + `hash_equals()`, verifies amount & currency, and uses the same atomic idempotency guard against duplicate webhook replay.
- **Receipt Protection:** `/trainings/invoice` validates HMAC-SHA256 token (`PaystackService::validateInvoiceToken`) for non-admin viewers to prevent enumeration.

### 2.6 Existing CI/CD & Deployment Pipeline
Verified in `.github/workflows/ci.yml`, `.github/scripts/remote_backup.sh`, `.github/scripts/remote_composer.sh`, `.rsync-exclude`, `phpunit.xml`, and `phpstan.neon`:
- **Verify Job (runs on `feature/**` push & PRs to `main`):**
  1. PHP 8.2 setup (`pdo`, `pdo_mysql`, `curl`, `mbstring`, `gd`, `zip`)
  2. `composer validate --strict`
  3. `composer install --prefer-dist --no-progress`
  4. `php -l` syntax lint across all non-vendor PHP files
  5. `./vendor/bin/phpunit --testdox` (Unit, Smoke, Integration suites)
  6. `./vendor/bin/phpstan analyse --memory-limit 512M` (Level 1 over `controllers`, `models`, `utils`, `config`)
  7. `composer audit`
  8. Gitleaks secret scanning
  9. Git index check blocking committed `.env` / private keys
  10. Audit blocking active `var_dump()` / `phpinfo()` in non-test code
  11. Warning scan for `eval()`
- **Deploy Job (runs only on push to `main`, gated by `needs: verify` and `production` environment):**
  1. Validates SSH secrets (`SSH_HOST`, `SSH_USER`, `SSH_PRIVATE_KEY`, `SSH_KNOWN_HOSTS`, `DEPLOY_PATH`)
  2. Runs `.github/scripts/remote_backup.sh` on cPanel (retains last 5 backups in `../deploy_backups/`)
  3. Synchronizes files via `rsync -az --delete --exclude-from='.rsync-exclude'` (with streaming `tar` fallback)
  4. Runs `.github/scripts/remote_composer.sh`
  5. Verifies HTTP 200 on `HEALTH_CHECK_URL`
  6. Shreds temporary SSH key in `always()` cleanup.

### 2.7 Curriculum Source Materials Verification
- **Cybersecurity (`https://notebooklm.link.google/mLyR1403zdO3`):** Verified publicly accessible without sign-in. Artifact: *"Cybersecurity Foundations: 6-Week Interactive Course & Instructor Guide (v3)"* — 6 weekly modules, 23 lessons/assessments, interactive labs, 6 quizzes (18+ questions total), and a 24-term searchable glossary grounded in UK NCSC, NIST CSF 2.0, NIST NICE, Microsoft Learn, Cloudflare, Google Cybersecurity, and OWASP.
- **Data Analysis (`https://notebooklm.link.google/gIQAwW8T7202`):** Verified publicly accessible without sign-in. Artifact: *"Data Analysis Foundations: 6-Week Interactive Course & Instructor Guide"* — 6 weekly modules, 12 hands-on labs, 6 knowledge checks (12 questions), instructor guides, and a 20-term glossary grounded in Google Data Analytics, Microsoft Excel/PivotTables, Cisco NetAcad, Kaggle SQL, SQLBolt, From Data to Viz, and pandas.
- **Web Development:** No external NotebookLM source provided; clearly marked as an editable starter/approved draft track (`curriculum_source = 'starter_curriculum'`) separate from the NotebookLM-verified tracks so administrators can review, refine, or publish via the CMS.

---

## 3. Identified Technical Constraints & Audit Findings

1. **Local Database Unavailable at Audit Time:** Local XAMPP MySQL (`127.0.0.1:3306`) was stopped during initial CLI inspection; baseline PHPUnit executed 14 passing unit/smoke tests and gracefully skipped 2 DB-dependent integration tests. All schema design was verified from canonical SQL & migration files; migrations must be idempotent and tested against a real non-production MySQL instance (or SQLite/PDO test harness where applicable).
2. **Hardcoded SMTP Credentials in `config/config.php`:** Mailtrap sandbox credentials are defined directly in `config/config.php` (`MAIL_USER`, `MAIL_PASS`). New email features should prefer `Env::get()` overrides without breaking existing defaults or triggering Gitleaks.
3. **CSRF & Session Security Gaps in Legacy Endpoints:**
   - `index.php` calls bare `session_start()` without `cookie_httponly`, `cookie_samesite`, or `cookie_secure` flags.
   - `AuthController::signIn()` and `AdminController::login()` do not call `session_regenerate_id(true)`.
   - `TrainingController::submit()` and `AdminController::storeRecord()` only validate CSRF if `csrf_token` is present (optional check), and several admin AJAX endpoints (`toggleTraining`, `deleteRecord`, `saveCohort`) do not enforce CSRF or role privilege checks.
   - `views/trainings/detail.php` renders `training_details` directly as HTML (`<?= $processedDetails ?>`). New LMS lesson content MUST NOT follow this pattern; it must use structured JSON blocks rendered with strict escaping.
4. **No Existing Rate Limiting or Audit Logging:** Neither login/registration endpoints nor admin mutations currently have rate limiting or an `admin_audit_logs` table.
5. **Untracked User File in Workspace:** `database/migrations/update_we_digitize_form_fields.sql` was present as an untracked file before branch creation and must remain untouched and uncommitted.
6. **PHPStan Level 1 & PHP 8.2 Compatibility:** CI runs PHP 8.2 with PHPStan Level 1 over `controllers/`, `models/`, `utils/`, `config/`. All new classes must pass PHP 8.2 syntax checks, PHPStan Level 1, PHPUnit, and Gitleaks cleanly.
7. **Deployment Exclusion Safety:** `.rsync-exclude` protects `.env`, `config/db_config.php`, `storage/receipts/*`, `uploads/forum/*`, `images/registrations/*`, `images/pictures/*`. Any new persistent learner upload/resource directory (e.g., `storage/course_resources/*`) must also be added to `.rsync-exclude` and protected in `.htaccess`.
