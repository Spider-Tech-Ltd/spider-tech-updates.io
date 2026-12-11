# Spider Technologies Learning Platform — Milestone M3 QA Test Plan

**Document ID:** `LMS-M3-QA-PLAN-001`  
**Task Reference:** `LMS-M3-QA-001` (Independent Verification of `LMS-M3-CODE-001`)  
**Milestone:** M3 — Web Development Foundations Curriculum Restructuring (Gate 3)  
**Author:** QA Agent (Independent QA Engineer & Application Security Reviewer)  
**Date:** 2026-12-09  
**Branch Verified:** `chore/learning-platform-multi-agent-workflow`  
**Acceptance Baseline:** `docs/research/web-development-research.md` (Approved Gate 1 Decisions D1–D6), `docs/training-platform-security-plan.md`, `.github/workflows/ci.yml`

---

## 1. Test Objectives

Independently verify that `code-agent`'s Milestone M3 implementation (`LMS-M3-CODE-001`):
1. Achieves 100% structural, pedagogical, metadata, and content-safety parity with the approved Gate 1 research blueprint (`docs/research/web-development-research.md`, Decisions D1–D6).
2. Upgrades existing `starter_curriculum` database records cleanly and idempotently (`seedCoursePackage()`) without losing existing learner `lesson_progress` or `assessment_attempts`, without leaving dangling `last_lesson_id` pointers or orphaned `course_assessments`, and without altering sibling courses (`Cybersecurity Foundations`, `Data Analysis Foundations`).
3. Preserves strict output escaping, valid enum rendering, and XSS/SQLi/URL-scheme safety across `views/student/lesson.php`, `utils/ContentRenderer.php`, and all seeded content blocks and resources.
4. Passes all automated regression tests, static analysis, syntax linting, and `.github/workflows/ci.yml` verification parity checks without modifying any application source files during QA.

---

## 2. Scope of Verification

### 2.1 Files Under Test (M3 Deliverable Scope)
| File | Change Type | Primary Verification Focus |
|---|---|---|
| `database/seeders/courses/web_development_course.php` | Created | D1–D6 metadata, 8 modules, 38 lessons, 17 activities, 8 assessments / 38 MCQs, 24 glossary terms, 15 resources, originality (`CC BY-NC-SA 4.0` compliance), block sanitization, URL safety, CI `eval()` pattern scan |
| `database/seeders/seed_training_platform_courses.php` | Modified | Transaction safety, PDO prepared statements, D6 starter retirement/archiving, orphan prevention, idempotency, sibling course preservation |
| `views/student/lesson.php` | Modified | Enum icon mapping (`assignment`, `resource`), `final_exam` CTA label, strict escaping / XSS safety |
| `tests/Unit/WebDevelopmentCurriculumTest.php` | Created | Independent execution & coverage audit of curriculum assertions |
| `tests/Unit/LmsEngineTest.php` | Modified | Updated assertions for `web-development` provenance & metadata |
| `tests/Integration/LmsDatabaseIntegrationTest.php` | Modified | DB curriculum parity + transactional D6 upgrade preservation test |

### 2.2 Adjacent Components Inspected for Integration & Security
- `utils/ContentRenderer.php` (block sanitization & HTML escaping)
- `database/migrations/add_training_learning_platform.php` (ENUMs, foreign keys, `ON DELETE SET NULL` behavior)
- `models/CourseModel.php`, `models/EnrollmentModel.php`, `models/AssessmentModel.php` (how archived lessons/assessments and module-linked resources behave at runtime)
- `controllers/StudentController.php` & `views/trainings/detail.php` (end-to-end rendering and authorization consistency)
- `images/courses/web-development-course.svg` (asset integrity, script safety, visual alignment)
- `.github/workflows/ci.yml`, `composer.json`, `composer.lock` (CI pipeline parity & dependency advisories)

---

## 3. Test Matrix & Execution Environment

### 3.1 Environment Details Observed
- **OS:** Windows (XAMPP workspace `c:\xampp\htdocs\projects\php\spider_tech_updates`)
- **PHP Runtime:** PHP 8.3.31 (CLI)
- **Test Runner:** PHPUnit 11.5.57 (`./vendor/bin/phpunit --testdox`)
- **Static Analyzer:** PHPStan 2.x (`./vendor/bin/phpstan analyse --memory-limit 512M`, `phpstan.neon`)
- **Database:** Local MySQL InnoDB service **running and reachable** (non-destructive read-only inspection + rolled-back transactional idempotency check executed)
- **Live HTTP / Headless Browser Runtime:** **Not executed in this CLI QA pass** — UI browser rendering, responsive viewport checks, and live JS console verification are explicitly recorded as `Blocked / Not Executed`.
- **External Services (GitHub Gitleaks Action, Paystack Sandbox):** **Not executed locally** — explicitly recorded as `Blocked / Not Executed`.

### 3.2 Planned Verification Suite
| Area | Check ID | Verification Method | Destructive? |
|---|---|---|---|
| Syntax Lint | `QA-LINT-01` | `php -l` on all 6 created/modified PHP files + full 298-file repository lint | No |
| Functional / Parity | `QA-FUNC-01..06` | Independent PHP CLI structural audit of `web_development_course.php` vs. Gate 1 blueprint + line-by-line code review | No |
| Seeder D6 & DB State | `QA-DB-01..03` | Read-only MySQL state queries + transactional rolled-back `seedCoursePackage()` idempotency check + `LmsDatabaseIntegrationTest` | No |
| View & Model Integration | `QA-VIEW-01..02` | Code inspection of `views/student/lesson.php`, `views/trainings/detail.php`, `CourseModel`, `EnrollmentModel`, `images/courses/web-development-course.svg` | No |
| Security & CI Parity | `QA-SEC-01..07` | SQLi/XSS/URL-scheme audit, `ContentRenderer` check, git-tracked secrets check, debug leftover grep, `eval()` CI warning grep, `composer validate --strict`, `composer audit` | No |
| Automated Regression | `QA-REG-01..02` | `./vendor/bin/phpunit --testdox` (full suite) & `./vendor/bin/phpstan analyse --memory-limit 512M` | No |
| Live Browser UI | `QA-UI-01..03` | Responsive layout (375px/768px/1280px), interactive Alpine/JS runtime, browser console errors | N/A (`Blocked / Not Executed`) |

---

## 4. Entry & Exit Criteria

- **Entry Criteria:** `LMS-M3-CODE-001` complete on branch `chore/learning-platform-multi-agent-workflow`; Gate 1 blueprint approved.
- **Exit Criteria (Gate 3):**
  1. All executable automated, functional, database, security, and CI-parity checks executed with real evidence recorded.
  2. Zero unresolved **Critical** or **High** severity defects (any unresolved Critical/High defect blocks release readiness).
  3. All 5 QA reports published under `docs/qa/` with zero edits to application/seeder/test/CI code.
