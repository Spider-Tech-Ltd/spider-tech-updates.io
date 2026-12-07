# Spider Technologies — Training & Online Learning Platform Security Plan

**Scope:** Public course catalogue, learner authentication & enrollment, Paystack payment lifecycle, protected learning workspace, interactive assessments, downloadable resources, and administrative CMS extensions.

---

## 1. Threat Model & Trust Boundaries

| Boundary | Threats | Controls Implemented |
|---|---|---|
| Public Catalogue -> Backend | SQL injection, XSS via course content, slug traversal | PDO prepared statements exclusively; `ContentRenderer` strict escaping; slug allow-list regex (`[a-z0-9-]+`) |
| Learner Auth Endpoints | Credential stuffing, brute force, session fixation, open redirect, account enumeration | `RateLimiter` on login/register/reset; `password_hash(PASSWORD_DEFAULT)`; `session_regenerate_id(true)`; strict local-path validation on `return_to`; generic login failure messages |
| Enrollment & Paystack | Price/fee tampering, fake callback redirect, webhook forgery, duplicate replay | Server-side fee calculation from DB; backend-only `/transaction/initialize`; server-side `/transaction/verify`; HMAC-SHA512 webhook check (`hash_equals`); exact kobo amount & `NGN` currency check; atomic DB idempotency guard (`WHERE reference = ? AND status != 'success'`) wrapped in DB transaction |
| Protected Learning Workspace | IDOR (accessing another learner's lessons/progress/attempts/certificates), URL guessing | Enrollment ownership check (`member_id = $_SESSION['member_id']` AND `enrollment_status IN ('active','completed')`) on every lesson, progress, quiz, resource, and certificate endpoint |
| Course Resources & Uploads | Malicious script upload, path traversal, direct unauthenticated download | Strict MIME/extension allow-list (`pdf`, `png`, `jpg`, `webp`, `csv`, `zip`, `docx`, `xlsx`), max file size check, randomized filenames, storage outside webroot exposure (`storage/course_resources/` blocked in `.htaccess`), authenticated streaming via `/student/resource/{id}` |
| Admin Content Editor | Stored XSS via lesson HTML/JS injection, privilege escalation, CSRF | Structured JSON content blocks (`ContentRenderer` never outputs raw unescaped HTML/JS); `AdminBaseController::requireRole()`; strict CSRF verification on all admin LMS POST routes; `admin_audit_logs` on sensitive mutations |

---

## 2. Detailed Security Controls

### 2.1 Session & Cookie Hardening (`utils/Security.php`)
- Configures secure session cookie parameters before `session_start()`:
  - `httponly = true` (prevents JavaScript theft of session cookies)
  - `samesite = 'Lax'` (mitigates CSRF while preserving Paystack cross-site redirect callbacks)
  - `secure = true` automatically when HTTPS is active (including reverse-proxy `HTTP_X_FORWARDED_PROTO`)
  - `use_strict_mode = 1` and `use_only_cookies = 1`
- Calls `session_regenerate_id(true)` on every successful learner login, learner registration auto-login, and admin login.
- Properly clears session array and expires session cookie on logout.

### 2.2 CSRF Protection (`utils/CSRF.php`)
- 256-bit cryptographically random token (`bin2hex(random_bytes(32))`) compared via `hash_equals()`.
- Enforced unconditionally on all new POST routes (both form submissions and AJAX JSON requests via `csrf_token` field or `X-CSRF-Token` header).

### 2.3 Rate Limiting (`utils/RateLimiter.php`)
- Sliding-window rate limiter stored under `storage/ratelimit/` (protected from HTTP access via `.htaccess` and excluded from rsync overwrites).
- Limits sensitive endpoints by client IP + action bucket:
  - Learner login: 10 attempts / 15 minutes
  - Learner registration: 5 attempts / 15 minutes
  - Payment initialization: 10 attempts / 15 minutes
  - Quiz submission: 30 attempts / 15 minutes

### 2.4 Server-Side Authorization & Anti-IDOR
- **Learner Routes (`/student/*`):** Require `$_SESSION['member_id']` and active (non-suspended) member account.
- **Course Lesson Access:** Verified server-side via `EnrollmentModel::hasActiveAccess($memberId, $courseId)`. Preview lessons (`is_preview = 1`) are explicitly read-only and cannot mutate progress or submit assessments.
- **Cross-User Isolation:** Progress updates, quiz attempts, attempt history lookups, and certificates always filter by `AND member_id = :session_member_id`. Supplying another user's `enrollment_id` or `attempt_id` returns HTTP 403/404.
- **Administrative RBAC:** Admin LMS routes enforce `$_SESSION['admin_id']` and check `$_SESSION['admin_privilege']` against permitted roles (`Super Admin`, `Admin`, `Editor` for curriculum authoring; `Super Admin`, `Admin` for enrollment overrides and destructive actions).

### 2.5 Safe Content Rendering (`utils/ContentRenderer.php`)
- All lesson content is stored as structured JSON blocks (`heading`, `paragraph`, `callout`, `list`, `table`, `code`, `image`, `video`, `activity`, `external_link`).
- Every text value is escaped with `htmlspecialchars($val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
- External URLs are validated with `filter_var($url, FILTER_VALIDATE_URL)` and restricted strictly to `http` and `https` schemes (blocking `javascript:`, `vbscript:`, `data:`).
- Video embeds only permit normalized `youtube.com` / `youtu.be` / `vimeo.com` embed URLs inside sandboxed iframes with strict attributes.
- Admin editors cannot inject `<script>`, `<iframe>`, `onerror=`, or raw HTML payloads.

### 2.6 Payment Verification & Webhook Integrity
- Reuses `PaystackService` and `PaymentModel` without exposing `PAYSTACK_SECRET_KEY` to any frontend template or JS bundle.
- Course enrollment fee is always loaded from `trainings_tb.payment_amount` (or active cohort override) on the server — never read from POST data.
- Paid course enrollment starts in `enrollment_status = 'pending'`, `payment_status = 'pending'`.
- Activation (`enrollment_status = 'active'`, `payment_status = 'success'`) occurs **only** after backend Paystack verification (via `/trainings/payment/callback` server-to-server `verifyTransaction` OR `/trainings/payment/webhook` with valid `X-Paystack-Signature` HMAC-SHA512) confirms `status === 'success'`, `currency === 'NGN'`, and exact `amount === expectedAmountKobo`.
- Both callback and webhook execute inside an atomic database transaction using `markTransactionSuccess()` (`rowCount() > 0`) to guarantee idempotent single activation and single receipt email delivery.

### 2.7 Administrative Audit Logging (`models/AuditLogModel.php`)
- Logs `admin_id`, `admin_name`, `action`, `entity_type`, `entity_id`, structured metadata, IP address, and user agent into `admin_audit_logs` whenever an admin creates/edits/publishes/archives a course, modifies modules/lessons/assessments, changes a learner enrollment status, or uploads/deletes a resource.

### 2.8 Error Handling & Secret Hygiene
- Production errors are suppressed from HTTP output (`config/config.php`) and logged server-side via `error_log()`.
- Zero secrets or credentials are committed; all checks comply with Gitleaks and `.github/workflows/ci.yml`.
