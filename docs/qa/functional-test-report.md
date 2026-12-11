# Spider Technologies Learning Platform — Milestone M3 Functional Test Report

**Document ID:** `LMS-M3-QA-FUNC-001`  
**Task Reference:** `LMS-M3-QA-001` (Initial Audit), `LMS-M3-QA-002` (Retest of `LMS-M3-FIX-001`), & `LMS-M3-QA-003` (Verification of `LMS-M3-CODE-002`)  
**Date:** 2026-12-09  
**Scope:** Curriculum parity against `docs/research/web-development-research.md`, enrollment-safe seeder D6 upgrade behavior, live MySQL seeded state, and `views/student/lesson.php` view compatibility.

---

## 1. Executive Summary

| Verification Area | Status | Notes |
|---|---|---|
| Gate 1 Decisions D1–D6 Metadata Parity | **PASSED** | Exact match in both PHP seed array and live MySQL `trainings_tb` (ID 30) |
| 8-Module / 38-Lesson / 1,160-Min Structure Parity | **PASSED** | Exact codes, slugs, types (`13 text`, `12 interactive`, `5 assignment`, `8 assessment`), durations, and 3 previews |
| 17 Interactive Activities (`classifier`/`scenario`/`checklist`) | **PASSED** | Exact `6 / 4 / 7` breakdown; all answers strictly match options |
| 8 Assessments / 38 MCQs / 70% Pass Threshold | **PASSED** | 7 `knowledge_check` (4 Qs each) + 1 `final_exam` (10 Qs); all valid indices & explanations |
| 24 Glossary Terms & 15 Curated Resources | **PASSED** | 6 categories, 24 unique terms, 15 unique HTTPS resources (legacy `/docs/Learn` removed) |
| Content Originality (`CC BY-NC-SA 4.0` Respect) | **PASSED** | 100% original Spider Technologies prose, localized examples, code snippets, labs & MCQs |
| Seeder D6 Upgrade Safety & Sibling Preservation | **PASSED** | Transactional, PDO-only, preserves learner progress/attempts, zero orphan assessments, idempotent |
| View Compatibility (`views/student/lesson.php`) | **PASSED** | `assignment` & `resource` icons + `final_exam` CTA label verified |
| Dashboard Archived-Lesson Count Edge Case | **PASSED (Retest — `[DEFECT-004]` Verified Fixed)** | `models/EnrollmentModel.php:209` now joins `course_lessons.is_published = 1`; verified by updated integration test |
| Course Artwork Alignment (`web-development-course.svg`) | **PASSED (Retest — `[DEFECT-003]` Verified Fixed)** | Updated to `Web Development Foundations` / `SPIDER TECHNOLOGIES · FOUNDATIONS TRACK` |
| Inline Clickable Links & Code Sandbox (`LMS-M3-CODE-002`) | **PASSED (`LMS-M3-QA-003`)** | 38 inline `https://` links across 12 Web Dev lessons (22 unique official tool/doc URLs); 19/19 Web Dev + 3/3 Data Analysis code blocks emit syntax tokens + Copy button with 100% lossless copy round-trip; live DB synced |
| Live Browser UI / Copy Click-Through / Viewport Verification | **Blocked / Not Executed** | No local HTTP server or headless browser runtime executed in this CLI QA run |

---

## 2. Gate 1 Decision & Curriculum Parity Audit

### 2.1 Approved Decisions D1–D6 Verification
Verified independently via PHP CLI inspection of `getWebDevelopmentCourseSeedData()` and read-only MySQL query on `trainings_tb` (`id = 30`):

| Decision | Approved Requirement | Seed Array Value | Live DB Value (`trainings_tb.id=30`) | Result |
|---|---|---|---|---|
| **D1** | Foundations-only 8-week scope (no backend PHP/MySQL core module) | Pure Foundations (M1–M8); PHP/MySQL positioned as next-step career pathway in `wd-m8-l3` | 8 modules (`wd-m1`..`wd-m8`) | **PASS** |
| **D2** | Display title `Web Development Foundations`, keep `slug = 'web-development'` | `name = 'Web Development Foundations'`, `slug = 'web-development'` | `training_name = 'Web Development Foundations'`, `slug = 'web-development'` | **PASS** |
| **D3** | `8 Weeks`, 1,160 guided minutes across 38 lessons | `duration = '8 Weeks'`, sum = `1,160 min` | `duration_label = '8 Weeks'`, sum = `320+330+90+420 = 1,160 min` | **PASS** |
| **D4** | Free (`payments_enabled = 0`, `payment_amount = 0`) | `payments_enabled = false`, `payment_amount_kobo = 0` | `payments_enabled = 0`, `payment_amount = 0` | **PASS** |
| **D5** | `published`, `curriculum_source = 'spidertech_odin_aligned'`, cert enabled, 70% pass | `status = 'published'`, `source = 'spidertech_odin_aligned'`, `certificate_enabled = true`, `passing_score = 70` | `course_status = 'published'`, `curriculum_source = 'spidertech_odin_aligned'`, `certificate_enabled = 1`, `passing_score_percent = 70` | **PASS** |
| **D6** | Clean enrollment-safe retirement of starter slugs, quiz, and legacy MDN link | Declares `upgrade_from_sources`, `retired_lesson_slugs` (3), `retired_assessment_titles` (1), `retired_resource_urls` (1) | `WD_RETIRED_PRESENT=[]`, `WD_OLD_MDN_URL=[]`, `assOrphan=0` | **PASS** |

### 2.2 Per-Module Structural Verification (`docs/research/web-development-research.md` Section 4.1–4.2)
Independent PHP CLI extraction from `database/seeders/courses/web_development_course.php`:

| Module | Expected Lessons / Min | Observed Lessons / Min | Observed Breakdown | Slugs Match Blueprint? | Status |
|---|---:|---:|---|---|---|
| `wd-m1` | 4 / 80 min | 4 / 80 min | 1 text, 2 interactive, 1 assessment | Yes (`wd-m1-l1`, `wd-m1-l2` preview) | **PASS** |
| `wd-m2` | 4 / 85 min | 4 / 85 min | 2 text, 1 interactive, 1 assessment | Yes | **PASS** |
| `wd-m3` | 5 / 150 min | 5 / 150 min | 2 text, 1 interactive, 1 assignment, 1 assessment | Yes (`wd-m3-l1` preview) | **PASS** |
| `wd-m4` | 4 / 90 min | 4 / 90 min | 1 text, 2 interactive, 1 assessment | Yes | **PASS** |
| `wd-m5` | 5 / 180 min | 5 / 180 min | 2 text, 1 interactive, 1 assignment, 1 assessment | Yes | **PASS** |
| `wd-m6` | 6 / 180 min | 6 / 180 min | 2 text, 2 interactive, 1 assignment, 1 assessment | Yes | **PASS** |
| `wd-m7` | 5 / 185 min | 5 / 185 min | 2 text, 1 interactive, 1 assignment, 1 assessment | Yes | **PASS** |
| `wd-m8` | 5 / 210 min | 5 / 210 min | 1 text, 2 interactive, 1 assignment, 1 assessment | Yes (`wd-m8-final` `final_exam`) | **PASS** |
| **Total** | **38 / 1,160 min** | **38 / 1,160 min** | **13 text, 12 interactive, 5 assignment, 8 assessment** | **38/38 exact** | **PASS** |

### 2.3 Content Blocks, Activities, Assessments, Glossary & Resources
- **Structured Content Blocks (179 blocks across 38 lessons):** `48 heading`, `38 paragraph`, `13 list`, `14 table`, `23 callout`, `7 external_link`, `17 activity`, `19 code`. Zero blocks dropped by `ContentRenderer::sanitizeBlocks()`.
- **Interactive Activities (17 total):** `6 classifier`, `4 scenario`, `7 checklist`. Verified via PHPUnit and manual review that every `classifier` / `scenario` item has valid options and an exact matching `answer`.
- **Assessments (8 total / 38 MCQs):** 7 `knowledge_check` (4 MCQs each = 28) + 1 `final_exam` (10 MCQs), all 70% passing score, all valid `correct_index`, all non-empty explanations.
- **Glossary (24 terms across 6 categories):** Exact match to Section 8.2 of the blueprint.
- **Curated Resources (15 HTTPS links):** Covers all authoritative sources in Section 8.1 (with combined rows cleanly split into individual records: 14 mapped to `module_code`, 1 course-wide open reference). All 15 verified in `course_resources` (`res=15`, `resMod=14`).
- **Originality & Licensing (`CC BY-NC-SA 4.0`):** Inspected all 1,673 lines of `database/seeders/courses/web_development_course.php`. Content is originally authored for Spider Technologies with localized examples (e.g., Kano Street Food Guide, Smoky Party Jollof Rice, `toNaira`, `spidertech.com.ng`) and properly references open standards + TOP Foundations as sequencing inspiration only.

---

## 3. Seeder D6 Upgrade & Database Verification

### 3.1 Live Database State (Read-Only Query Output)
- **Cybersecurity Foundations (ID 28):** `notebooklm_verified`, `published`, `6 Weeks`, `payments_enabled=0`, 6 modules, 25 lessons (2 previews), 6 assessments (0 orphans), 21 questions, 4 resources, 24 glossary terms, 7 objectives — **INTACT**.
- **Data Analysis Foundations (ID 29):** `notebooklm_verified`, `published`, `6 Weeks`, `payments_enabled=0`, 6 modules, 12 lessons (2 previews), 6 assessments (0 orphans), 12 questions, 4 resources, 20 glossary terms, 6 objectives — **INTACT**.
- **Web Development Foundations (ID 30):** `spidertech_odin_aligned`, `published`, `8 Weeks`, `payments_enabled=0`, 8 modules, 38 lessons (3 previews), 8 assessments (0 orphans), 38 questions, 15 resources (14 module-linked), 24 glossary terms, 8 objectives — **VERIFIED**.
- **Retired Legacy Artifacts:** `WD_RETIRED_PRESENT=[]`, `WD_OLD_MDN_URL=[]` — **CLEAN**.

### 3.2 Transactional Idempotency Verification (Rolled Back)
Executed `seedCoursePackage($db, $course)` for all 3 courses inside a MySQL transaction followed immediately by `$db->rollBack()`:
- Output: `[UPDATE]` for all 3 courses (IDs 28, 29, 30).
- Post-reseed counts remained identical: Cybersecurity (`6/25/6/21/4`), Data Analysis (`6/12/6/12/4`), Web Development (`8/38/8/38/15`). Zero duplicates created.
- Additionally verified via `Tests\Integration\LmsDatabaseIntegrationTest::testSeederUpgradePreservesExistingLearnerProgressAndRetiresStarterPlaceholdersSafely` (PASS): simulated legacy `starter_curriculum` learner with progress + quiz attempt + `last_lesson_id` pointer + legacy MDN URL; confirmed `last_lesson_id` cleared to `NULL`, `lesson_progress` & `assessment_attempts` preserved, starter lesson/assessment archived (`is_published=0`, `is_required=0`, `lesson_id=NULL`), legacy URL deleted, and 38 active lessons intact.

---

## 4. View & Model Integration Inspection

- **`views/student/lesson.php` (lines 105–112):** Added `'assignment' => 'assignment'` and `'resource' => 'description'` to sidebar Material Symbols icon `match` expression, matching `course_lessons.lesson_type` ENUM and `views/trainings/detail.php:246–253`.
- **`views/student/lesson.php` (lines 187–195):** Added `$isFinalExam` branching so `final_exam` displays `"Start Final Assessment"` / `"Retake / Review Assessment"` instead of `"Start Knowledge Check"` / `"Retake / Review Quiz"`.
- **`models/CourseModel.php` (line 239):** `getResources($courseId, $lessonId)` filters `WHERE course_id = ? AND (lesson_id = ? OR lesson_id IS NULL)` — all 15 Web Development resources (`lesson_id IS NULL`, 14 with `module_id`) remain accessible on lesson pages.
- **`models/EnrollmentModel.php` (lines 209 & 326–345):** Both `recalculateProgress()` and (following `LMS-M3-FIX-001`) `getLearnerEnrollments()` strictly join `course_lessons.is_published = 1`, ensuring archived starter records never inflate dashboard `completed_lessons`, `progress_percent`, or certificate eligibility.

---

## 5. Functional & UI Defects Identified

### [DEFECT-003] Course SVG Artwork Retains Legacy "Web Development / FULL-STACK TRACK" Label — **STATUS: Verified Fixed (`LMS-M3-QA-002`)**
- **Severity:** Low
- **Category:** UI
- **Affected File / Component:** `images/courses/web-development-course.svg:28-29`
- **Reproduction Steps:**
  1. Open `images/courses/web-development-course.svg` or inspect the Web Development Foundations card on `/trainings` and `/trainings/web-development`.
  2. Compare the SVG title and subtitle against Gate 1 Decisions D1 (Foundations-only scope) and D2 (`Web Development Foundations`).
- **Expected Result:** Artwork displays `Web Development Foundations` and a Foundations-aligned subtitle (matching Cybersecurity Foundations and Data Analysis Foundations).
- **Actual Result (Initial):** Artwork displayed `Web Development` and `SPIDER TECHNOLOGIES · FULL-STACK TRACK`.
- **Recommended Fix:** Update lines 28–29 of `images/courses/web-development-course.svg` to reflect `Web Development Foundations` and `SPIDER TECHNOLOGIES · FOUNDATIONS TRACK`.
- **Independent Retest Verification (`LMS-M3-QA-002`, 2026-12-09):**
  - Inspected `git diff images/courses/web-development-course.svg`: lines 28–29 now read `Web Development Foundations` and `SPIDER TECHNOLOGIES · FOUNDATIONS TRACK` (pure SVG, zero scripts).
  - **Disposition:** **Verified Fixed**.

### [DEFECT-004] Learner Dashboard `completed_lessons` Subquery Counts Archived (`is_published = 0`) Lessons — **STATUS: Verified Fixed (`LMS-M3-QA-002`)**
- **Severity:** Low
- **Category:** Functional
- **Affected File / Component:** `models/EnrollmentModel.php:209`
- **Reproduction Steps:**
  1. Have an existing learner complete a starter lesson (`wd-m1-l1`) before upgrading the course via `seedCoursePackage()` (which archives that starter lesson to `is_published = 0` to preserve history).
  2. Call `EnrollmentModel::getLearnerEnrollments($memberId)` for the learner dashboard.
- **Expected Result:** `completed_lessons` counts only currently published lessons (`is_published = 1`), consistent with `total_lessons` (line 208) and `recalculateProgress()` (line 328).
- **Actual Result (Initial):** Line 209 counted all `lesson_progress` rows with `status = 'completed'` regardless of `course_lessons.is_published`.
- **Recommended Fix:** Join `course_lessons clp ON clp.id = lp.lesson_id AND clp.is_published = 1` inside the `completed_lessons` subquery at `models/EnrollmentModel.php:209`.
- **Independent Retest Verification (`LMS-M3-QA-002`, 2026-12-09):**
  - Inspected `git diff models/EnrollmentModel.php`: line 209 now executes `(SELECT COUNT(*) FROM lesson_progress lp JOIN course_lessons clp ON clp.id = lp.lesson_id AND clp.is_published = 1 WHERE lp.enrollment_id = ce.id AND lp.status = 'completed') AS completed_lessons`.
  - Inspected `git diff tests/Integration/LmsDatabaseIntegrationTest.php`: added assertions checking `total_lessons === 38` and `completed_lessons === 0` after upgrading a learner with a completed starter lesson.
  - Executed `./vendor/bin/phpunit --testdox`: `testSeederUpgradePreservesExistingLearnerProgressAndRetiresStarterPlaceholdersSafely` passed (38 tests, 1,602 assertions).
  - **Disposition:** **Verified Fixed**.

---

## 6. `LMS-M3-QA-003` — Inline Clickable Links & Code Sandbox Verification (`LMS-M3-CODE-002`)

Independently verified on 2026-12-09 against `utils/ContentRenderer.php`, `css/lms.css`, `views/student/lesson.php`, `database/seeders/courses/web_development_course.php`, and live local MySQL:

1. **Inline Clickable Links (`ContentRenderer::formatInlineText()`):**
   - Verified **38 inline clickable links** (`22` unique authoritative `https://` URLs including `https://code.visualstudio.com/`, VS Code Marketplace extensions, Git, GitHub, GitHub Pages, W3C Markup & CSS Validators, WCAG 2.2, WebAIM Contrast Checker, Chrome/Firefox/DevTools/Lighthouse, Node.js, MDN, web.dev, OWASP) across **12 lessons** in `web_development_course.php`, all rendering as `<a class="lms-inline-link" href="https://..." target="_blank" rel="noopener noreferrer">`.
   - Verified live MySQL DB is synced (`DB_WD_M1_L2_HAS_VSCODE_LINK=YES`, `lessonsWithLinks=12`, `totalInlineLinks=38`, `totalCodeSandboxes=19`).
   - Verified zero false-positive linking on filenames/JS expressions (`index.html`, `style.css`, `script.js`, `console.log`, `event.target`, `document.querySelector`) and placeholder URLs (`https://<user>.github.io/<repo>/`).
   - Verified Cybersecurity Foundations' sample phishing URL (`http://login-verify.company-secure-portal.com/reset`) remains non-clickable (`CYBER_INLINE_LINKS=[]`).
2. **Syntax-Highlighted Code Sandbox & Lossless Copy Fidelity (`ContentRenderer::renderCodeSandbox()` & `highlightCode()`):**
   - Verified all **19/19** Web Development code blocks (`html`, `css`, `javascript`, `bash`) and **3/3** Data Analysis code blocks (`sql`, `python`) emit syntax highlight `<span class="lms-tok-...">` tokens, header language badge, and `[data-copy-code]` Copy button, and round-trip 100% losslessly (`html_entity_decode(strip_tags($codeInner), ENT_QUOTES | ENT_HTML5, 'UTF-8') === $rawCode`, `losslessFailures=0`).
   - Verified `css/lms.css` includes `max-width: 100%`, `overflow-x: auto`, `-webkit-overflow-scrolling: touch`, and `white-space: pre` for responsive code scrolling, with balanced braces (`open=199, close=199`).
   - Verified `views/student/lesson.php` `[data-copy-code]` JS handler (`navigator.clipboard.writeText` + `execCommand('copy')` fallback + `aria-live="polite"`) passes `node --input-type=commonjs --check` (exit `0`).

---

## 7. Checks Not Executed (Environment Limitations)

- **Live Browser Rendering, Copy Button Click-Through & Responsive Viewport Testing (`375px`, `768px`, `1280px`):** `Blocked / Not Executed` — No local HTTP server or browser automation runtime was executed during this CLI QA pass. Recommend visual and Copy-button spot-check of `/trainings`, `/trainings/web-development`, `/student/course/web-development/lesson/how-the-web-works-clients-servers`, `/student/course/web-development/lesson/developer-toolkit-vscode-devtools`, and `/student/course/web-development/lesson/wd-final-comprehensive-assessment` in a browser prior to production deployment.
