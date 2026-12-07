# Spider Technologies — Training & Online Learning Platform Implementation Plan

**Working Branch:** `feature/training-learning-platform` (branched from `main` `f016925`)  
**Approach:** Incremental, backwards-compatible extension of the existing PHP MVC + MySQL + Bootstrap + Alpine.js application.

---

## 1. Architectural Strategy

1. **Preserve Existing Production Flows:** All existing `/trainings`, `/trainings/detail?id=X`, `/trainings/register`, `/trainings/submit`, `/trainings/payment/callback`, `/trainings/payment/webhook`, `/trainings/invoice`, Forum, Blog, Events, and Admin CMS routes remain 100% functional.
2. **Unified Course & Training Model:** Extend `trainings_tb` additively with LMS course metadata (`slug`, `course_status`, `is_online_course`, `skill_level`, `duration_label`, `learning_format`, `prerequisites`, `learning_objectives`, `glossary_json`, `certificate_enabled`, `passing_score_percent`, `curriculum_source`).
3. **Unified Learner Identity:** Reuse `members` table and `AuthModel` so learners can sign in or register seamlessly from `/student/login` and `/student/register` without duplicating user accounts.
4. **Unified Paystack Pipeline:** Reuse `PaystackService`, `PaymentModel`, `/trainings/payment/callback`, and `/trainings/payment/webhook` to handle both legacy cohort applications and online course enrollments via `payment_transactions.enrollment_id`.
5. **Structured Safe Curriculum Engine:** Store lessons as structured JSON content blocks rendered via `utils/ContentRenderer.php` (eliminating raw HTML/JS injection risk).

---

## 2. Planned Routes & Endpoints

### Public Catalogue & Course Discovery
- `GET /trainings` — Database-driven course & training catalogue with category/level/search filtering and online/cohort badges
- `GET /trainings/{slug}` — Dedicated course detail page with objectives, prerequisites, level, duration, format, expandable curriculum preview (modules & lessons), free preview lessons, and enrollment CTA
- `GET /trainings/detail` & `GET /trainings/detail/{id}` — Preserved legacy route (enhanced with curriculum preview when modules exist)

### Learner Authentication & Enrollment
- `GET|POST /student/login` — Learner sign-in (reuses `members`, supports validated `return_to`, rate-limited, CSRF, `session_regenerate_id`)
- `GET|POST /student/register` — Learner account registration (strong password validation, duplicate email check, rate-limited, CSRF)
- `GET /student/logout` — Secure session teardown
- `POST /student/enroll` — Initiates free enrollment (immediate activation) or paid enrollment (pending enrollment + Paystack checkout initialization)

### Learner Dashboard & Learning Workspace
- `GET /student/dashboard` — Learner profile summary, enrolled courses, live progress bars, continue learning CTA, completed lessons, assessment scores, completed courses, certificates
- `GET /student/course/{slug}` — Course overview / resume jump to next incomplete lesson
- `GET /student/course/{slug}/lesson/{lessonSlug}` — Interactive course player (module/lesson sidebar, structured content blocks, interactive activities, downloadable resources, prev/next nav, progress bar, Mark Complete button)
- `POST /student/lesson/complete` — Server-side lesson completion + progress recalculation + automatic certificate eligibility check (AJAX + CSRF)
- `POST /student/lesson/activity` — Persists interactive lab/activity completion state on backend (AJAX + CSRF)
- `GET /student/assessment/{id}` — Assessment runner (instructions, attempt history, questions)
- `POST /student/assessment/{id}/submit` — Server-side quiz grading, attempt persistence, progress recalculation
- `GET /student/resource/{id}` — Enrollment-authorized resource download/stream
- `GET /student/certificate/{code}` — Printable course completion certificate (ownership-verified or verifiable by unique code)

### Administrative Management (Extends Existing Admin Console)
- `GET /admin/lms/courses` — Manage courses (status filter: published/draft/archived, quick publish/archive, link to curriculum & learners)
- `GET /admin/lms/course/{id}/curriculum` — Full Curriculum Studio (add/edit/reorder/delete modules, lessons, structured content blocks, interactive activities, resources)
- `POST /admin/lms/module/save`, `POST /admin/lms/module/reorder`, `POST /admin/lms/module/delete`
- `POST /admin/lms/lesson/save`, `POST /admin/lms/lesson/reorder`, `POST /admin/lms/lesson/delete`
- `POST /admin/lms/resource/save`, `POST /admin/lms/resource/delete`
- `GET /admin/lms/course/{id}/assessments` — Manage quizzes/assessments and MCQ questions
- `POST /admin/lms/assessment/save`, `POST /admin/lms/assessment/delete`, `POST /admin/lms/question/save`, `POST /admin/lms/question/delete`
- `GET /admin/lms/enrollments` — View learners, enrollments, progress %, payment references, assessment results, and update enrollment status
- `POST /admin/lms/enrollment/status` — Admin status transition (audited)
- `GET /admin/lms/audit-logs` — Inspect administrative audit trail

---

## 3. Initial Programmes & Curriculum Seeding

1. **Cybersecurity Foundations** (`slug: cybersecurity-foundations`, `course_status: published`, `curriculum_source: notebooklm_verified`)
   - Populated faithfully from `https://notebooklm.link.google/mLyR1403zdO3` (*Cybersecurity Foundations: 6-Week Interactive Course & Instructor Guide v3*): all 6 weekly modules, 23 structured lessons & assessments, interactive labs, 6 graded quizzes (21 total questions), and the 24-term glossary.
2. **Data Analysis Foundations** (`slug: data-analysis-foundations`, `course_status: published`, `curriculum_source: notebooklm_verified`)
   - Populated faithfully from `https://notebooklm.link.google/gIQAwW8T7202` (*Data Analysis Foundations: 6-Week Interactive Course & Instructor Guide*): all 6 weekly modules, core concept lessons, 12 guided hands-on labs, 6 graded knowledge checks (12 total questions), and the 20-term glossary.
3. **Web Development** (`slug: web-development`, `course_status: published`, `curriculum_source: starter_curriculum`)
   - Structured starter track clearly tagged as `starter_curriculum` (separate from NotebookLM-verified curricula) with core introductory modules and editable structure ready for faculty approval/expansion via the Admin Curriculum Studio.

---

## 4. Phased Implementation & Verification Plan

| Phase | Scope | Verification Gate |
|---|---|---|
| Phase 1–2 | System audit, database design, security plan, implementation plan | Review docs against codebase & CI rules |
| Phase 3 | Security primitives (`Security`, `RateLimiter`, `ContentRenderer`), DB migration (SQL + PHP + down script), and curriculum seeder | PHP syntax lint, PHPStan, unit tests on `ContentRenderer` & `RateLimiter` |
| Phase 4 | Models (`CourseModel`, `EnrollmentModel`, `AssessmentModel`, `AuditLogModel`) & extended `TrainingModel` / `PaymentModel` | PHPStan Level 1, unit tests for progress calculation & quiz scoring |
| Phase 5 | Public catalogue (`/trainings`) & dedicated course detail (`/trainings/{slug}`) with curriculum preview & status filtering | Smoke & rendering tests, backwards compatibility check for `/trainings/detail?id=X` |
| Phase 6 | Learner auth (`/student/login`, `/student/register`, `/student/logout`), enrollment flow, Paystack payment reuse & webhook activation | Paystack verification & idempotency tests, CSRF & rate-limit tests |
| Phase 7 | Learner dashboard (`/student/dashboard`), interactive lesson player, progress persistence, assessments, resources, certificates | Access control / IDOR tests, quiz scoring tests, certificate eligibility tests |
| Phase 8 | Admin LMS Console (curriculum studio, assessments manager, learner enrollments monitor, audit logs, RBAC) | Admin auth/RBAC tests, CSRF tests, audit log verification |
| Phase 9 | Full test suite (`php -l`, PHPUnit, PHPStan, security checks, JS checks, CI/CD compatibility check) | All checks green, zero regressions |
