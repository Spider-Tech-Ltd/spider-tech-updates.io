# Spider Technologies Learning Platform — Milestone M7 Course Copy Cleanup, `[DEFECT-012]` Fix & ID-Preserving Seeder Sync QA Report

**Document ID:** `LMS-M7-QA-001`  
**Task Reference:** `LMS-M7-QA-001` (Independent Gate 3 Verification of Milestone M7 before Gate 4 Commit & Push)  
**Date:** 2026-12-11  
**Branch:** `chore/learning-platform-multi-agent-workflow`  
**QA Engineer:** `qa-agent` (Independent Read-Only Audit & Retest)

---

## 1. Gate 3 Verdict & Release Recommendation

> **GATE 3 VERDICT: PASS (0 Open Defects Across M6 & M7)**  
> **RELEASE RECOMMENDATION: READY FOR GATE 4 FINAL COMMIT & PUSH TO `origin`**
>
> Independent read-only verification of `database/seeders/seed_training_platform_courses.php`, `database/seeders/courses/web_development_course.php`, `views/student/lesson.php`, and live local MySQL confirmed:
> - **Zero AI Dashes & Clean Copy:** `0` em-dashes (`—`), `0` en-dashes (`–`), `0` `&mdash;`/`&ndash;`, and `0` prose `--` across all 3 source files AND all 6 live MySQL LMS tables (`trainings_tb`, `course_modules`, `course_lessons`, `course_assessments`, `assessment_questions`, `course_resources`), while preserving legitimate code syntax (`--global`, `--brand-primary`, SQL `--` comments) intact inside `22` code blocks.
> - **100% Curriculum Data Integrity:** `20` modules, `75` lessons, `20` assessments, `75/75` (`100%`) valid non-checklist activity answers (+ `51` checklist items), `71/71` (`100%`) valid quiz `correct_index` values, `0` duplicate `<ol>` numbering (`1. 1.`), `0` UK/US spelling drift tokens, `0` accidental prose double-spaces, and `67/67` (`30` resource/external_link + `37` inline Markdown) verified `https://` URLs.
> - **Safe ID-Preserving Seeder Sync:** `seedCoursePackage()` (`database/seeders/seed_training_platform_courses.php:232-245`) uses parameterized PDO prepared statements inside an atomic DB transaction to update `assessment_questions` in place by `(assessment_id, sort_order)` when question counts match — preserving primary key `id` values so historical `assessment_attempts` are never invalidated. Live MySQL confirmed `0` duplicate `(assessment_id, sort_order)` groups across all `71` questions, and `sync_resources = true` across all 3 courses (`23` resources synced).
> - **`[DEFECT-012]` Verified Fixed:** `views/student/lesson.php:498-512` dynamically syncs `.activity-next-btn` `aria-label` (`"Next question"` <-> `"View lab summary"`), verified via direct code inspection, Node.js full transition lifecycle execution, and live XAMPP HTTP spot-checks.
> - **Full CI Parity:** `php -l` (`299/299` files, `0` errors), `node --check` (`PASS`), PHPUnit (`42/42` tests, `1,753` assertions), PHPStan (`51/51`, `0` errors), `composer validate --strict`, and `composer audit` (`0` advisories) all passed.

---

## 2. Verification Matrix

### 2.1 AI-Dash, Entity & Prose `--` Audit (Source Files)

| File Audited (Read-Only) | Em-Dash (`—`) | En-Dash (`–`) | `&mdash;` | `&ndash;` | Prose `" -- "` | Code Syntax Intact | Verdict |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| `database/seeders/seed_training_platform_courses.php` | `0` | `0` | `0` | `0` | `0` | Yes (`--` in SQL/CLI code blocks) | **PASS** |
| `database/seeders/courses/web_development_course.php` | `0` | `0` | `0` | `0` | `0` | Yes (`--global`, `--brand-primary`, `--`) | **PASS** |
| `views/student/lesson.php` | `0` | `0` | `0` (`&middot;` at L201) | `0` | `0` | N/A | **PASS** |

### 2.2 Structured 3-Course Seed Data Audit (`getTrainingPlatformCoursesSeedData()`)

| Verification Check | Result | Observed Evidence |
| :--- | :---: | :--- |
| Course / Module / Lesson / Assessment counts | **PASS** | `3` courses (`cybersecurity-foundations`, `data-analysis-foundations`, `web-development`), `20` modules (`6 + 6 + 8`), `75` lessons, `20` assessments. |
| Activity option/answer exact match | **PASS** | `75/75` (`100%`) non-checklist activity items match an exact entry in `options` (`+ 51` checklist items). |
| Quiz `correct_index` bounds validity | **PASS** | `71/71` (`100%`) MCQ questions have integer `0 <= correct_index < count(options)`. |
| Duplicate `<ol>` numbering (`1. 1.`) | **PASS** | `0` ordered-list items start with manual numeric prefixes (`^\s*\d+[\.\)]\s+`). |
| Spelling, grammar & spacing consistency | **PASS** | `0` common typo hits, `0` UK/US spelling drift tokens (`organisational`/`defence`/`colour`/`analyse`/etc.), `0` accidental double-spaces (only `2` intentional quoted whitespace examples: `"  bristol "` in Dirty Dataset Scrubber and `"  Paper "` in Rock Paper Scissors trim test). |
| External & inline `https://` URL safety | **PASS** | `30/30` resource/`external_link` URLs and `37/37` inline Markdown links pass `Security::sanitizeExternalUrl()` with `https://` (`0` unsafe/non-HTTPS links). |
| Legitimate code block tokens preserved | **PASS** | `22` code blocks audited; `--global` (`1`), `--brand-primary` (`1`), and `--` (`3`) remain intact inside `type === 'code'` blocks. |

### 2.3 ID-Preserving `assessment_questions` Sync Audit (`database/seeders/seed_training_platform_courses.php:204-245`)

| Check | Result | Evidence |
| :--- | :---: | :--- |
| Prepared statement / SQL injection safety | **PASS** | Uses `$db->prepare("UPDATE assessment_questions SET question_text = ?, options_json = ?, correct_option_index = ?, explanation = ? WHERE assessment_id = ? AND sort_order = ?")` with bound parameters (`lines 234-243`). |
| Preserves `assessment_questions.id` for historical attempts | **PASS** | Updates copy in place by `(assessment_id, sort_order)` only when `!$shouldSeedQuestions && !empty($assess['questions']) && $qCount === count($assess['questions'])`; never `DELETE`s existing questions when counts match or attempts exist. |
| Transaction safety & `sort_order` uniqueness | **PASS** | Executes inside `seedCoursePackage()` transaction (`beginTransaction()` / `commit()` / `rollBack()`). Live MySQL verified `0` duplicate `(assessment_id, sort_order)` groups across all `71` rows. |
| Course resource idempotency | **PASS** | All 3 courses configure `sync_resources => true` (`4 + 4 + 15 = 23` resources matching `23` live MySQL rows). |

### 2.4 Independent Retest of `[DEFECT-012]` (`views/student/lesson.php:498-512`)

| Check | Status | Evidence |
| :--- | :---: | :--- |
| Direct code inspection | **Verified Fixed** | `views/student/lesson.php:498-512` explicitly sets `nextBtn.setAttribute('aria-label', 'View lab summary')` when `showingSummary` or `canFinish`, and `'Next question'` when `currentStep < totalSteps - 1` or `!canFinish`. |
| Node.js DOM lifecycle retest | **Verified Fixed** | Step 0 (`Next` -> `"Next question"`) -> Step 1 unanswered (`Next` disabled -> `"Next question"`) -> Step 1 answered (`Summary` -> `"View lab summary"`) -> Summary (`"View lab summary"`) -> Review Answers (`Next` -> `"Next question"`) -> Try Again (`Next` -> `"Next question"`): all assertions passed. |
| Live XAMPP HTTP spot-check | **Verified Fixed** | All 4 preview lesson URLs served `View lab summary` in the rendered `<script>` with `HTTP/1.1 200 OK` and `0` PHP errors. |

---

## 3. Live Local MySQL & XAMPP HTTP Verification (Read-Only)

### 3.1 Live MySQL Online Course Tables (`is_online_course = 1`)

| Table | Rows Audited | Em-Dash (`—` / `\u2014`) | En-Dash (`–` / `\u2013`) | `&mdash;` / `&ndash;` | Verdict |
| :--- | :---: | :---: | :---: | :---: | :---: |
| `trainings_tb` | `3` | `0` | `0` | `0` | **PASS** |
| `course_modules` | `20` | `0` | `0` | `0` | **PASS** |
| `course_lessons` (`is_published = 1`) | `75` | `0` | `0` | `0` | **PASS** |
| `course_assessments` (`is_published = 1`) | `20` | `0` | `0` | `0` | **PASS** |
| `assessment_questions` | `71` | `0` | `0` | `0` | **PASS** |
| `course_resources` | `23` | `0` | `0` | `0` | **PASS** |
| **Totals** | **212** | **0** | **0** | **0** | **PASS** |

### 3.2 Live XAMPP HTTP Spot-Check (`7` Public Routes Across All `3` Courses)

| Route | HTTP Status | PHP Errors | Content Em-Dash | Content En-Dash | `[DEFECT-012]` Fix Served |
| :--- | :---: | :---: | :---: | :---: | :---: |
| `/trainings/cybersecurity-foundations` | `200 OK` | `0` | `0` | `0` | N/A |
| `/trainings/data-analysis-foundations` | `200 OK` | `0` | `0` | `0` | N/A |
| `/trainings/web-development` | `200 OK` | `0` | `0` | `0` | N/A |
| `/student/course/cybersecurity-foundations/lesson/intro-cybersecurity-cia-triad` | `200 OK` | `0` | `0` | `0` | Yes |
| `/student/course/data-analysis-foundations/lesson/data-lifecycle-smart-questions-ethics` | `200 OK` | `0` | `0` | `0` | Yes |
| `/student/course/web-development/lesson/how-the-web-works-clients-servers` | `200 OK` | `0` | `0` | `0` | Yes |
| `/student/course/web-development/lesson/developer-toolkit-vscode-devtools` | `200 OK` | `0` | `0` | `0` | Yes |

---

## 4. Full CI & Regression Verification

| Command / Check | Status | Observed Output |
| :--- | :---: | :--- |
| `php -l` on modified M7 files (`seed_training_platform_courses.php`, `web_development_course.php`, `lesson.php`) | **PASS** | `No syntax errors detected` on `3/3` files. |
| Full repository `php -l` sweep (CI parity) | **PASS** | `299` PHP files checked, `0` syntax errors. |
| `node --check` on PHP-rendered `<script>` block from `views/student/lesson.php` | **PASS** | Exit `0` (`PASS`). |
| `php vendor/phpunit/phpunit/phpunit --testdox` | **PASS** | `OK (42 tests, 1753 assertions)` in `00:00.945` (PHP 8.3.31). |
| `php vendor/phpstan/phpstan/phpstan analyse --memory-limit 512M` | **PASS** | `51/51 [============================] 100%` — `[OK] No errors`. |
| `composer validate --strict` | **PASS** | `./composer.json is valid` (exit `0`). |
| `composer audit` | **PASS** | `No security vulnerability advisories found.` (exit `0`). |
| Headless browser visual spot-check / Remote GitHub Actions (`gitleaks`, Ubuntu PHP 8.2 runner) | **Blocked / Not Executed** | CLI-only QA environment without headless browser runtime; remote CI runs on push/PR. |

---

## 5. Open Defects

**None (`0` Critical, `0` High, `0` Medium, `0` Low).**  
`[DEFECT-012]` has been independently retested and marked **Verified Fixed** in `docs/qa/m6-interactive-lab-qa-report.md`.
