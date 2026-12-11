# Spider Technologies Learning Platform — Milestone M3 Security Review

**Document ID:** `LMS-M3-QA-SEC-001`  
**Task Reference:** `LMS-M3-QA-001` (Initial), `LMS-M3-QA-002` (Retest), & `LMS-M3-QA-003` (Inline Links & Code Sandbox Audit)  
**Date:** 2026-12-09  
**Security Baseline:** `docs/training-platform-security-plan.md`, `.github/workflows/ci.yml`

---

## 1. Security Summary

| Security Domain | Scope | Result | Details |
|---|---|---|---|
| SQL Injection Prevention | M3 Seeder (`seed_training_platform_courses.php`) | **PASSED** | 100% PDO prepared statements with bound parameters across all `SELECT`/`INSERT`/`UPDATE`/`DELETE` queries |
| XSS & Output Escaping | `views/student/lesson.php`, `utils/ContentRenderer.php`, `web_development_course.php` | **PASSED (`LMS-M3-QA-003` Verified)** | Single-pass `formatInlineText()` & `highlightCode()` strictly escape every slice; adversarial XSS/attribute-breakout/ReDoS tests passed (`0.00–0.20ms`, 0 raw `<script>`/`<img`/`<svg` or attribute breakouts); Copy JS uses `textContent` only (no `innerHTML`) |
| URL Scheme Safety | 15 `course_resources` + 7 inline `external_link` blocks | **PASSED** | All 22 URLs strictly `https://` and validated via `Security::sanitizeExternalUrl()`; zero `javascript:`, `data:`, `vbscript:`, or `http://` links |
| SVG Asset Safety | `images/courses/web-development-course.svg` | **PASSED** | Pure vector `<svg>` with zero `<script>`, `<foreignObject>`, or event handler attributes |
| AuthZ / IDOR / Preview Protection | `controllers/StudentController.php`, `models/EnrollmentModel.php` | **PASSED (Inspected)** | Preview lessons remain read-only; completion/activity/assessment endpoints enforce session `member_id` + CSRF + active enrollment; `recalculateProgress()` excludes archived lessons/assessments |
| Secrets & Debug Leftovers (CI Parity) | Full Repository (`git ls-files`, PHP scan) | **PASSED** | Zero `.env` / `.key` / `id_rsa` tracked in git; zero active `var_dump()` / `phpinfo()` in non-test PHP code |
| CI Dangerous Pattern Scan (`eval\s*\(`) | Full Repository (`web_development_course.php` retested) | **PASSED (Retest — `[DEFECT-002]` Verified Fixed)** | `EVAL_MATCH_COUNT=0` across all non-vendor/node_modules/scratch/test PHP files |
| Dependency Security (`composer audit`) | Repository (`composer.json` / `composer.lock`) | **PASSED (Retest — `[DEFECT-001]` Verified Fixed)** | Upgraded to `phpmailer/phpmailer v7.5.0`; `composer audit` exits `0` (`No security vulnerability advisories found.`); PHPMailer v7 runtime & static compatibility verified |
| Secret Scanning (Gitleaks Action) | GitHub Actions Runner | **Blocked / Not Executed** | `gitleaks` CLI not installed locally; runs in GitHub Actions CI |
| Live Paystack Sandbox / Webhook Replay | External Payment API | **Blocked / Not Executed** | Out of M3 free-course scope and no live sandbox credentials invoked |

---

## 2. Detailed Security Audit Findings

### 2.1 SQL Injection Audit (`database/seeders/seed_training_platform_courses.php`)
- Inspected lines 18–363 of `seedCoursePackage(PDO $db, array $course)`:
  - Every SQL query uses `$db->prepare(...)` with positional `?` or named `:param` bindings.
  - Zero string concatenation or variable interpolation inside SQL statements.
  - Transaction lifecycle properly uses `$startedTx = !$db->inTransaction()`, `beginTransaction()`, `commit()`, and `rollBack()` in `catch (Throwable $e)`.

### 2.2 XSS & Content Rendering Audit
- **`database/seeders/courses/web_development_course.php`:**
  - All 179 structured JSON blocks pass `ContentRenderer::sanitizeBlocks()` with 0 dropped blocks.
  - Code snippets containing HTML (`<!DOCTYPE html>`, `<script src="./script.js" defer></script>`, `<img onerror=...>`) and prose containing angle brackets are strictly escaped into `&lt;...&gt;` by `ContentRenderer::renderHtml()`. Verified via `WebDevelopmentCurriculumTest::testAllLessonBlocksPassSanitizationAndRenderSafelyWithoutDrops` (asserting `<script` and `javascript:` do not appear unescaped in rendered HTML).
  - Course `details` field (line 47, rendered inside `views/trainings/detail.php:181`) contains strictly `<p>...</p>` with `&amp;` entity encoding and zero executable markup.
- **`views/student/lesson.php`:**
  - Lines 105–112 (`match` icon mapping) and lines 187–195 (`$assessmentBtnLabel`) output only hardcoded constant strings. Zero unescaped DB/user values introduced.

### 2.3 External URL & Resource Hygiene
- Independently verified all **15** `resources` entries and all **7** inline `external_link` blocks across `wd-m1`–`wd-m8`:
  - All 22 URLs return non-null from `Security::sanitizeExternalUrl()`.
  - All 22 URLs use `https://` to authoritative documentation domains (`developer.mozilla.org`, `www.theodinproject.com`, `code.visualstudio.com`, `developer.chrome.com`, `git-scm.com`, `web.dev`, `validator.w3.org`, `www.w3.org`, `jigsaw.w3.org`, `javascript.info`, `docs.github.com`, `owasp.org`).
  - All external links rendered by `ContentRenderer::renderHtml()` include `target="_blank" rel="noopener noreferrer"`.

### 2.4 CI Security Parity Checks Executed Locally
1. **Committed Secrets / Keys (`git ls-files` regex from `.github/workflows/ci.yml:100`):** 0 prohibited files tracked.
2. **Active Debug Leftovers (`(var_dump|phpinfo)\s*\(` from `.github/workflows/ci.yml:111`):** 0 matches across all non-vendor/non-test PHP files.
3. **Dangerous Pattern Warning (`eval\s*\(` from `.github/workflows/ci.yml:122`):** Initially 5 prose matches (`[DEFECT-002]`); **Retest (`LMS-M3-QA-002`):** `EVAL_MATCH_COUNT=0` (clean zero-warning scan).
4. **Composer Validation & Audit (`.github/workflows/ci.yml:47,89`):** Initially failed (`[DEFECT-001]`); **Retest (`LMS-M3-QA-002`):** `composer validate --strict` passed (`./composer.json is valid`) and `composer audit` exited `0` (`No security vulnerability advisories found.`).

---

## 3. Security Defects

### [DEFECT-001] `composer audit` Fails CI With 8 Unpatched Security Advisories in `phpmailer/phpmailer` v6.12.0 (Pre-Existing Dependency) — **STATUS: Verified Fixed (`LMS-M3-QA-002`)**
- **Severity:** High
- **Category:** Security
- **Affected File / Component:** `composer.json:8`, `composer.lock` (`phpmailer/phpmailer v6.12.0` -> `v7.5.0`)
- **Reproduction Steps:**
  1. From repository root, execute `composer audit`.
  2. Observe exit code `1` and reported advisories (same command enforced as a blocking step in `.github/workflows/ci.yml:89`).
- **Expected Result:** `composer audit` exits with code `0` and zero unpatched advisories so `.github/workflows/ci.yml` `verify` job passes cleanly.
- **Actual Result (Initial):** `composer audit` exited `1` with 8 advisories affecting `phpmailer/phpmailer < 7.4.0` (`PKSA-b33s-bn63-h4tb`, `PKSA-21th-zvqq-b2bv`, `PKSA-51px-gtvc-vk5w`, `PKSA-myn3-jcvj-22v7`, `PKSA-2r9k-94qj-6kdr`, `PKSA-6c61-wy13-fpmh`, `PKSA-bh9d-34gq-tsdz`, `PKSA-56fq-xq4n-gc7r`).
- **Evidence (Initial):** `composer audit` exited `1` on `phpmailer/phpmailer v6.12.0`.
- **Recommended Fix:** Upgrade `phpmailer/phpmailer` to `^7.4` (`>=7.4.0`), verify compatibility with `utils/MailHelper.php` and all PHPMailer consumers, and re-run `composer audit`, PHPUnit, and PHPStan.
- **Independent Retest Verification (`LMS-M3-QA-002`, 2026-12-09):**
  - Verified `composer.json:8` updated to `"phpmailer/phpmailer": "^7.4"` and `composer.lock` locked at `phpmailer/phpmailer v7.5.0`.
  - Executed `composer validate --strict` -> `./composer.json is valid` (exit `0`).
  - Executed `composer audit` -> `No security vulnerability advisories found.` (exit `0`).
  - Audited all PHPMailer consumers (`utils/MailHelper.php`, `controllers/PasswordResetController.php`, `controllers/VerificationController.php`, `models/AuthModel.php`): `php -l` 0 errors, PHPStan `51/51` `[OK] No errors`, and CLI runtime smoke check instantiating `PHPMailer(true)` and invoking `isSMTP()`, `ENCRYPTION_STARTTLS`, `ENCRYPTION_SMTPS`, `setFrom()`, `addReplyTo()`, `addAddress()`, `isHTML()`, and `addStringAttachment()` returned `PHPMAILER_CLASS_VERSION=7.5.0` / `PHPMAILER_SMOKE=OK`.
  - **Disposition:** **Verified Fixed**.

### [DEFECT-002] Educational Prose Mentioning `eval()` Triggers CI Dangerous-Pattern Warning — **STATUS: Verified Fixed (`LMS-M3-QA-002`)**
- **Severity:** Low
- **Category:** Code Quality
- **Affected File / Component:** `database/seeders/courses/web_development_course.php:1328,1336,1343,1440,1648`
- **Reproduction Steps:**
  1. Run the `.github/workflows/ci.yml:122` pattern scan: `eval\s*\(` across non-vendor/non-test PHP files.
  2. Observe 5 matching lines in `database/seeders/courses/web_development_course.php`.
- **Expected Result:** Clean CI security scan with zero `::warning::Potentially risky eval() calls detected:` annotations.
- **Actual Result (Initial):** 5 benign instructional strings matched `eval\s*\(`.
- **Evidence (Initial):** Matches at lines 1328, 1336, 1343, 1440, 1648 of `database/seeders/courses/web_development_course.php`.
- **Recommended Fix:** Rephrase those 5 instructional references to `JavaScript's eval function` / `the eval function` (no empty parentheses).
- **Independent Retest Verification (`LMS-M3-QA-002`, 2026-12-09):**
  - Inspected lines 1328, 1336, 1343, 1440, and 1648 of `database/seeders/courses/web_development_course.php`; all 5 references cleanly rephrased while preserving exact pedagogical security meaning.
  - Re-ran `.github/workflows/ci.yml:122` regex scan across all non-vendor/node_modules/scratch/test PHP files -> `EVAL_MATCH_COUNT=0` (exit `0`).
  - Verified `php -l` passed and live DB `course_lessons` updated (`DB_LESSONS_WITH_EVAL_PARENS=0`).
  - **Disposition:** **Verified Fixed**.

---

## 4. `LMS-M3-QA-003` — Adversarial Security Audit of Inline Links & Code Sandbox (`LMS-M3-CODE-002`)

Executed independent adversarial PHP CLI fuzz/security verification on 2026-12-09 against `ContentRenderer::formatInlineText()`, `ContentRenderer::highlightCode()`, `ContentRenderer::renderHtml()`, and `views/student/lesson.php`:

| Attack / Edge Vector Tested | Target Component | Observed Result | Status |
|---|---|---|---|
| `javascript:`, `JAVASCRIPT:`, `data:`, `vbscript:` inside `[Label](...)` | `ContentRenderer::formatInlineText()` | Rejected by `Security::sanitizeExternalUrl()`; rendered strictly as escaped plain text (`hasLink=no`, `jsHref=no`, `dataHref=no`) | **PASS** |
| Attribute-breakout attempts (`https://example.com/" onmouseover="alert(1)`, `' onclick='`, no-space `"onclick=`) | `ContentRenderer::formatInlineText()` | Quotes strictly escaped to `&quot;` / `&#039;` outside `href`; zero attribute injection (`NO_SPACE_QUOTE_SAFE=SAFE`) | **PASS** |
| HTML/XSS inside link label (`[<img src=x onerror=alert(1)>](https://example.com/)`) & backticks (`` `<script>alert(1)</script>` ``) | `ContentRenderer::formatInlineText()` | Strictly escaped to `&lt;img ...&gt;` / `&lt;script&gt;...&lt;/script&gt;`; zero executable markup | **PASS** |
| Bare `http://` phishing URL (`http://login-verify.company-secure-portal.com/reset`) | `ContentRenderer::formatInlineText()` + Cybersecurity seed | Not auto-linked (`hasLink=no`, `CYBER_INLINE_LINKS=[]`) | **PASS** |
| Plain filenames, JS expressions, template URLs (`index.html`, `console.log`, `https://<user>.github.io/`) | `ContentRenderer::formatInlineText()` | Not falsely linked (`hasLink=no`) | **PASS** |
| ReDoS stress payload (`500x "[a"` + `500x "`"`, plus `300x "a"` + `/*` + `300x "*"`) | `formatInlineText()` & `highlightCode()` (all 11 langs) | Completed in `0.06ms` (`formatInlineText`) and `0.02–0.20ms` (`highlightCode`) — strictly linear time | **PASS** |
| Adversarial `<script>`, `<img onerror>`, `<svg onload>`, mixed quotes across all 11 syntax highlighter languages | `ContentRenderer::highlightCode()` | Zero unescaped `<script>`/`<img`/`<svg` tags; 100% lossless round-trip (`exact=YES`) across all 11 languages | **PASS** |
| DOM XSS inspection of `[data-copy-code]` Copy button handler | `views/student/lesson.php:345-407` | Uses `textContent` and `textarea.value` exclusively; zero `innerHTML`/`outerHTML`/`eval` | **PASS** |
| All 38 inline links in `web_development_course.php` | `web_development_course.php` | 100% `https://` (`httpInlineLinks=0`), all rendered with `target="_blank" rel="noopener noreferrer"` | **PASS** |
| CI Debug & `eval()` Pattern Scans | Full Repository | `DEBUG_MATCHES=0`, `EVAL_MATCHES=0` | **PASS** |

- **New Security Defects Found in `LMS-M3-CODE-002`:** None (0 Critical, 0 High, 0 Medium, 0 Low).
