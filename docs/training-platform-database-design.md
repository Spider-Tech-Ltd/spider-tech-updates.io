# Spider Technologies — Training & Online Learning Platform Database Design

**Engine:** MySQL / MariaDB (InnoDB)  
**Charset / Collation:** `utf8mb4` / `utf8mb4_general_ci` (matches `trainings_tb`, `members`, `training_cohorts`, `payment_transactions`)  
**Migration Strategy:** Purely additive, idempotent, version-controlled PHP & SQL migrations (`database/migrations/add_training_learning_platform.sql`, `database/migrations/add_training_learning_platform.php`, and reversible rollback script `database/migrations/add_training_learning_platform_down.sql`).

---

## 1. Entity Reuse & Relationship Overview

Rather than duplicating core tables, the platform extends existing production entities:
- **Courses -> `trainings_tb` (Extended):** Preserves all legacy cohort trainings while adding LMS metadata (`slug`, `course_status`, `is_online_course`, `skill_level`, `duration_label`, `learning_format`, `prerequisites`, `learning_objectives`, `glossary_json`, `certificate_enabled`, `passing_score_percent`, `curriculum_source`).
- **Learners -> `members` (Reused):** Reuses the existing verified member account table (`members.id`, `uuid`, `email`, `password_hash`, `name`, `status`, `is_verified`) with an optional `phone` column if not present, avoiding duplicate user accounts across the Forum and Learning Platform.
- **Payments -> `payment_transactions` (Extended):** Adds nullable `enrollment_id` and `member_id` columns so paid online course enrollments reuse the exact same Paystack ledger, verification logic, webhook idempotency guard, and invoice system.
- **Administrators -> `admin_tb` (Reused):** Reuses existing admin accounts and `privilege` roles (`Super Admin`, `Admin`, `Editor`, `Moderator`).

```mermaid
erDiagram
    trainings_tb ||--o{ training_cohorts : "has cohorts"
    trainings_tb ||--o{ course_modules : "contains modules"
    trainings_tb ||--o{ course_enrollments : "has enrollments"
    trainings_tb ||--o{ course_resources : "has resources"
    trainings_tb ||--o{ course_assessments : "has assessments"

    course_modules ||--o{ course_lessons : "contains lessons"
    course_modules ||--o{ course_assessments : "module quizzes"
    course_lessons ||--o{ course_resources : "lesson resources"
    course_lessons ||--o{ lesson_progress : "tracked in"

    members ||--o{ course_enrollments : "enrolls in"
    members ||--o{ lesson_progress : "completes"
    members ||--o{ assessment_attempts : "submits"
    members ||--o{ course_certificates : "earns"

    course_enrollments ||--o{ lesson_progress : "tracks"
    course_enrollments ||--o{ assessment_attempts : "records"
    course_enrollments ||--o| course_certificates : "issues"
    course_enrollments ||--o{ payment_transactions : "paid via"

    course_assessments ||--o{ assessment_questions : "contains"
    course_assessments ||--o{ assessment_attempts : "attempted in"

    admin_tb ||--o{ admin_audit_logs : "performs"
```

---

## 2. Additive Alterations to Existing Tables

### 2.1 `trainings_tb` (Additive Columns)
| Column | Type | Default | Purpose |
|---|---|---|---|
| `slug` | `VARCHAR(140) NULL` | `NULL` | Clean URL slug (`/trainings/{slug}`), `UNIQUE KEY uk_trainings_slug` |
| `course_status` | `ENUM('published','draft','archived')` | `'published'` | Catalogue lifecycle control |
| `is_online_course` | `TINYINT(1)` | `0` | Flags curriculum-driven online learning courses |
| `skill_level` | `ENUM('Beginner','Intermediate','Advanced','All Levels')` | `'Beginner'` | Displayed on catalogue cards & course detail |
| `duration_label` | `VARCHAR(80) NULL` | `NULL` | Human-readable duration (e.g., `6 Weeks`) |
| `learning_format` | `VARCHAR(80)` | `'Self-Paced Online'` | Format label (Online, Hybrid, Cohort) |
| `prerequisites` | `TEXT NULL` | `NULL` | Course prerequisites text |
| `learning_objectives` | `TEXT NULL` | `NULL` | JSON array of structured learning objectives |
| `glossary_json` | `LONGTEXT NULL` | `NULL` | Optional JSON array of course glossary terms |
| `certificate_enabled` | `TINYINT(1)` | `1` | Controls completion certificate issuance |
| `passing_score_percent` | `TINYINT UNSIGNED` | `70` | Default pass threshold for course assessments |
| `curriculum_source` | `VARCHAR(80) NULL` | `NULL` | Provenance tag (`notebooklm_verified`, `starter_draft`, `admin_authored`) |

### 2.2 `payment_transactions` (Additive Columns)
| Column | Type | Default | Purpose |
|---|---|---|---|
| `enrollment_id` | `INT NULL` | `NULL` | Links Paystack transaction to `course_enrollments.id` (`INDEX idx_tx_enrollment_id`) |
| `member_id` | `INT NULL` | `NULL` | Links Paystack transaction to `members.id` (`INDEX idx_tx_member_id`) |

### 2.3 `members` (Additive Column)
| Column | Type | Default | Purpose |
|---|---|---|---|
| `phone` | `VARCHAR(30) NULL` | `NULL` | Learner contact phone number for enrollment profile |

---

## 3. New Learning Platform Tables

### 3.1 `course_modules`
Stores ordered curriculum modules (e.g., Week 1–6) under a course (`trainings_tb.id`).
- `id` `INT AUTO_INCREMENT PRIMARY KEY`
- `course_id` `INT NOT NULL` (FK -> `trainings_tb.id` ON DELETE CASCADE)
- `module_code` `VARCHAR(32) NULL` (e.g., `w1`, `m1`)
- `title` `VARCHAR(180) NOT NULL`
- `summary` `TEXT NULL`
- `instructor_notes` `TEXT NULL`
- `sort_order` `INT NOT NULL DEFAULT 0`
- `is_published` `TINYINT(1) NOT NULL DEFAULT 1`
- `created_at`, `updated_at` `TIMESTAMP`
- Indexes: `idx_cm_course_order (course_id, sort_order)`

### 3.2 `course_lessons`
Stores ordered lessons inside a module with structured JSON content blocks (no arbitrary raw HTML/JS execution).
- `id` `INT AUTO_INCREMENT PRIMARY KEY`
- `module_id` `INT NOT NULL` (FK -> `course_modules.id` ON DELETE CASCADE)
- `course_id` `INT NOT NULL` (FK -> `trainings_tb.id` ON DELETE CASCADE)
- `lesson_code` `VARCHAR(40) NULL` (e.g., `w1-s1`)
- `slug` `VARCHAR(140) NOT NULL`
- `title` `VARCHAR(200) NOT NULL`
- `lesson_type` `ENUM('text','video','interactive','assessment','resource','assignment') NOT NULL DEFAULT 'text'`
- `duration_minutes` `SMALLINT UNSIGNED NOT NULL DEFAULT 15`
- `summary` `TEXT NULL`
- `content_blocks` `LONGTEXT NULL` (JSON array of typed blocks: `heading`, `paragraph`, `list`, `callout`, `table`, `code`, `image`, `video`, `activity`, `external_link`)
- `video_url` `VARCHAR(500) NULL`
- `instructor_objective` `TEXT NULL`
- `instructor_prompt` `TEXT NULL`
- `instructor_tip` `TEXT NULL`
- `is_preview` `TINYINT(1) NOT NULL DEFAULT 0`
- `is_published` `TINYINT(1) NOT NULL DEFAULT 1`
- `sort_order` `INT NOT NULL DEFAULT 0`
- `created_at`, `updated_at` `TIMESTAMP`
- Constraints: `UNIQUE KEY uk_course_lesson_slug (course_id, slug)`, `INDEX idx_cl_module_order (module_id, sort_order)`

### 3.3 `course_resources`
Stores downloadable PDFs, datasets, diagrams, and curated external links attached to a course, module, or lesson.
- `id` `INT AUTO_INCREMENT PRIMARY KEY`
- `course_id` `INT NOT NULL` (FK -> `trainings_tb.id` ON DELETE CASCADE)
- `module_id` `INT NULL` (FK -> `course_modules.id` ON DELETE SET NULL)
- `lesson_id` `INT NULL` (FK -> `course_lessons.id` ON DELETE SET NULL)
- `title` `VARCHAR(200) NOT NULL`
- `description` `VARCHAR(500) NULL`
- `resource_type` `ENUM('pdf','file','link','diagram','dataset') NOT NULL DEFAULT 'link'`
- `file_path` `VARCHAR(255) NULL` (stored under protected `storage/course_resources/`)
- `external_url` `VARCHAR(500) NULL`
- `file_size_bytes` `INT UNSIGNED NULL`
- `sort_order` `INT NOT NULL DEFAULT 0`
- `created_at` `TIMESTAMP`

### 3.4 `course_enrollments`
Authoritative enrollment record tying a `member` to a `course`.
- `id` `INT AUTO_INCREMENT PRIMARY KEY`
- `member_id` `INT NOT NULL` (FK -> `members.id` ON DELETE CASCADE)
- `course_id` `INT NOT NULL` (FK -> `trainings_tb.id` ON DELETE CASCADE)
- `cohort_id` `INT NULL`
- `registration_id` `INT NULL` (optional link to `training_registrations.id`)
- `enrollment_status` `ENUM('pending','active','completed','cancelled') NOT NULL DEFAULT 'pending'`
- `payment_status` `ENUM('not_required','pending','success','failed','refunded') NOT NULL DEFAULT 'not_required'`
- `payment_reference` `VARCHAR(100) NULL`
- `amount_paid` `INT UNSIGNED NOT NULL DEFAULT 0`
- `currency` `VARCHAR(10) NOT NULL DEFAULT 'NGN'`
- `progress_percent` `TINYINT UNSIGNED NOT NULL DEFAULT 0`
- `last_lesson_id` `INT NULL`
- `enrolled_at` `DATETIME NULL`
- `completed_at` `DATETIME NULL`
- `last_accessed_at` `DATETIME NULL`
- `created_at`, `updated_at` `TIMESTAMP`
- Constraints: `UNIQUE KEY uk_member_course (member_id, course_id)`, `UNIQUE KEY uk_enrollment_pay_ref (payment_reference)`, `INDEX idx_ce_course_status (course_id, enrollment_status)`

### 3.5 `lesson_progress`
Per-learner, per-lesson completion and interactive activity state.
- `id` `BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`
- `enrollment_id` `INT NOT NULL` (FK -> `course_enrollments.id` ON DELETE CASCADE)
- `member_id` `INT NOT NULL` (FK -> `members.id` ON DELETE CASCADE)
- `course_id` `INT NOT NULL`
- `lesson_id` `INT NOT NULL` (FK -> `course_lessons.id` ON DELETE CASCADE)
- `status` `ENUM('not_started','in_progress','completed') NOT NULL DEFAULT 'not_started'`
- `activity_state_json` `TEXT NULL`
- `completed_at` `DATETIME NULL`
- `updated_at` `TIMESTAMP`
- Constraints: `UNIQUE KEY uk_enrollment_lesson (enrollment_id, lesson_id)`, `INDEX idx_lp_member_course (member_id, course_id)`

### 3.6 `course_assessments`, `assessment_questions`, `assessment_attempts`
Structured assessment engine extensible for quizzes, knowledge checks, final exams, and future assignments.
- **`course_assessments`**: `id`, `course_id` (FK), `module_id` (NULL FK), `lesson_id` (NULL FK), `title`, `description`, `assessment_type` ENUM(`quiz`,`knowledge_check`,`final_exam`,`assignment`), `passing_score_percent` TINYINT UNSIGNED DEFAULT 70, `max_attempts` INT UNSIGNED DEFAULT 0 (0 = unlimited), `time_limit_minutes` INT UNSIGNED NULL, `is_required` TINYINT(1) DEFAULT 1, `is_published` TINYINT(1) DEFAULT 1, `created_at`, `updated_at`.
- **`assessment_questions`**: `id`, `assessment_id` (FK ON DELETE CASCADE), `question_text` TEXT, `question_type` ENUM(`mcq`,`true_false`), `options_json` TEXT, `correct_option_index` INT, `explanation` TEXT NULL, `points` INT UNSIGNED DEFAULT 1, `sort_order` INT DEFAULT 0.
- **`assessment_attempts`**: `id`, `assessment_id` (FK ON DELETE CASCADE), `enrollment_id` (FK ON DELETE CASCADE), `member_id` (FK ON DELETE CASCADE), `course_id`, `attempt_number` INT UNSIGNED, `answers_json` LONGTEXT, `score_points` INT UNSIGNED, `max_points` INT UNSIGNED, `score_percent` DECIMAL(5,2), `passed` TINYINT(1), `submitted_at` DATETIME.

### 3.7 `course_certificates`
Completion credentials issued automatically once all published lessons and required assessments are passed (when `certificate_enabled = 1`).
- `id` `INT AUTO_INCREMENT PRIMARY KEY`
- `enrollment_id` `INT NOT NULL UNIQUE` (FK -> `course_enrollments.id` ON DELETE CASCADE)
- `member_id` `INT NOT NULL` (FK -> `members.id` ON DELETE CASCADE)
- `course_id` `INT NOT NULL` (FK -> `trainings_tb.id` ON DELETE CASCADE)
- `certificate_code` `VARCHAR(64) NOT NULL UNIQUE` (e.g., `SPT-CERT-2026-XXXXXXXX`)
- `issued_at` `DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP`

### 3.8 `admin_audit_logs`
Immutable audit trail of sensitive administrative actions.
- `id` `BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`
- `admin_id` `INT NOT NULL`
- `admin_name` `VARCHAR(100) NOT NULL`
- `action` `VARCHAR(80) NOT NULL` (e.g., `course.create`, `lesson.update`, `enrollment.status_change`, `assessment.create`)
- `entity_type` `VARCHAR(50) NOT NULL`
- `entity_id` `VARCHAR(64) NULL`
- `details_json` `TEXT NULL`
- `ip_address` `VARCHAR(45) NULL`
- `user_agent` `VARCHAR(255) NULL`
- `created_at` `TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`

---

## 4. Rollback & Production Safety Strategy

1. **Zero Data Loss:** Existing rows in `trainings_tb`, `training_cohorts`, `training_registrations`, `payment_transactions`, and `members` are never truncated or dropped.
2. **Idempotent Execution:** Every `CREATE TABLE IF NOT EXISTS` and column/index check (`information_schema.COLUMNS` / `SHOW COLUMNS`) can be safely re-run on staging or production cPanel phpMyAdmin / CLI without errors.
3. **Graceful Degradation:** All new queries in `TrainingModel` / `CourseModel` handle missing columns/tables cleanly with safe fallbacks so deploying code slightly before running SQL migration never causes an HTTP 500 on public pages.
4. **Reversible Rollback (`add_training_learning_platform_down.sql`):** Drops only the newly introduced LMS tables in reverse foreign-key order and removes additive columns only if explicitly requested during a full feature rollback (with pre-migration cPanel backup mandatory).
