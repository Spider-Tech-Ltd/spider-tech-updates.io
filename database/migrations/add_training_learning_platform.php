<?php
/**
 * Idempotent PHP Migration Runner: Training & Online Learning Platform
 * Safe to run repeatedly on local, staging, or production databases.
 */
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

try {
    $db = (new Database())->getConnection();
    if (!$db) {
        throw new Exception('Database connection failed.');
    }

    echo "Running Migration: Training & Online Learning Platform...\n";

    $addColumnIfMissing = static function (PDO $pdo, string $table, string $column, string $ddl): void {
        $tbl = $pdo->query("SHOW TABLES LIKE " . $pdo->quote($table));
        if (!$tbl || $tbl->rowCount() === 0) {
            echo "[SKIP] Table `{$table}` does not exist.\n";
            return;
        }
        $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}` LIKE " . $pdo->quote($column));
        if ($stmt && $stmt->rowCount() === 0) {
            $pdo->exec("ALTER TABLE `{$table}` {$ddl}");
            echo "[OK] Added `{$column}` to `{$table}`.\n";
        } else {
            echo "[INFO] `{$table}`.`{$column}` already exists.\n";
        }
    };

    // 1. Extend trainings_tb
    $addColumnIfMissing($db, 'trainings_tb', 'slug', "ADD COLUMN `slug` VARCHAR(140) NULL AFTER `training_name`, ADD UNIQUE KEY `uk_trainings_slug` (`slug`)");
    $addColumnIfMissing($db, 'trainings_tb', 'course_status', "ADD COLUMN `course_status` ENUM('published','draft','archived') NOT NULL DEFAULT 'published' AFTER `slug`, ADD INDEX `idx_trainings_status` (`course_status`)");
    $addColumnIfMissing($db, 'trainings_tb', 'is_online_course', "ADD COLUMN `is_online_course` TINYINT(1) NOT NULL DEFAULT 0 AFTER `course_status`");
    $addColumnIfMissing($db, 'trainings_tb', 'skill_level', "ADD COLUMN `skill_level` ENUM('Beginner','Intermediate','Advanced','All Levels') NOT NULL DEFAULT 'Beginner' AFTER `is_online_course`");
    $addColumnIfMissing($db, 'trainings_tb', 'duration_label', "ADD COLUMN `duration_label` VARCHAR(80) NULL AFTER `skill_level`");
    $addColumnIfMissing($db, 'trainings_tb', 'learning_format', "ADD COLUMN `learning_format` VARCHAR(80) NOT NULL DEFAULT 'Self-Paced Online' AFTER `duration_label`");
    $addColumnIfMissing($db, 'trainings_tb', 'prerequisites', "ADD COLUMN `prerequisites` TEXT NULL AFTER `learning_format`");
    $addColumnIfMissing($db, 'trainings_tb', 'learning_objectives', "ADD COLUMN `learning_objectives` TEXT NULL AFTER `prerequisites`");
    $addColumnIfMissing($db, 'trainings_tb', 'glossary_json', "ADD COLUMN `glossary_json` LONGTEXT NULL AFTER `learning_objectives`");
    $addColumnIfMissing($db, 'trainings_tb', 'certificate_enabled', "ADD COLUMN `certificate_enabled` TINYINT(1) NOT NULL DEFAULT 1 AFTER `glossary_json`");
    $addColumnIfMissing($db, 'trainings_tb', 'passing_score_percent', "ADD COLUMN `passing_score_percent` TINYINT UNSIGNED NOT NULL DEFAULT 70 AFTER `certificate_enabled`");
    $addColumnIfMissing($db, 'trainings_tb', 'curriculum_source', "ADD COLUMN `curriculum_source` VARCHAR(80) NULL AFTER `passing_score_percent`");

    // 2. Extend members & payment_transactions
    $addColumnIfMissing($db, 'members', 'phone', "ADD COLUMN `phone` VARCHAR(30) NULL AFTER `email`");
    $addColumnIfMissing($db, 'payment_transactions', 'enrollment_id', "ADD COLUMN `enrollment_id` INT NULL AFTER `application_id`, ADD INDEX `idx_tx_enrollment_id` (`enrollment_id`)");
    $addColumnIfMissing($db, 'payment_transactions', 'member_id', "ADD COLUMN `member_id` INT NULL AFTER `enrollment_id`, ADD INDEX `idx_tx_member_id` (`member_id`)");

    // Backfill slugs on existing trainings_tb rows where slug is NULL
    $rows = $db->query("SELECT id, training_name FROM `trainings_tb` WHERE `slug` IS NULL OR `slug` = ''")->fetchAll(PDO::FETCH_ASSOC);
    $updSlug = $db->prepare("UPDATE `trainings_tb` SET `slug` = ? WHERE `id` = ?");
    foreach ($rows as $row) {
        $base = Security::slugify((string)$row['training_name']);
        $candidate = $base;
        $chk = $db->prepare("SELECT id FROM `trainings_tb` WHERE `slug` = ? AND `id` != ? LIMIT 1");
        $chk->execute([$candidate, $row['id']]);
        if ($chk->fetch()) {
            $candidate = $base . '-' . $row['id'];
        }
        $updSlug->execute([$candidate, $row['id']]);
    }
    if (!empty($rows)) {
        echo "[OK] Backfilled slugs for " . count($rows) . " existing training(s).\n";
    }

    // 3. Create new LMS tables
    $tables = [
        'course_modules' => "CREATE TABLE IF NOT EXISTS `course_modules` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `course_id` INT NOT NULL,
            `module_code` VARCHAR(32) NULL,
            `title` VARCHAR(180) NOT NULL,
            `summary` TEXT NULL,
            `instructor_notes` TEXT NULL,
            `sort_order` INT NOT NULL DEFAULT 0,
            `is_published` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            INDEX `idx_cm_course_order` (`course_id`, `sort_order`),
            CONSTRAINT `fk_cm_course` FOREIGN KEY (`course_id`) REFERENCES `trainings_tb` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

        'course_lessons' => "CREATE TABLE IF NOT EXISTS `course_lessons` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `module_id` INT NOT NULL,
            `course_id` INT NOT NULL,
            `lesson_code` VARCHAR(40) NULL,
            `slug` VARCHAR(140) NOT NULL,
            `title` VARCHAR(200) NOT NULL,
            `lesson_type` ENUM('text','video','interactive','assessment','resource','assignment') NOT NULL DEFAULT 'text',
            `duration_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 15,
            `summary` TEXT NULL,
            `content_blocks` LONGTEXT NULL,
            `video_url` VARCHAR(500) NULL,
            `instructor_objective` TEXT NULL,
            `instructor_prompt` TEXT NULL,
            `instructor_tip` TEXT NULL,
            `is_preview` TINYINT(1) NOT NULL DEFAULT 0,
            `is_published` TINYINT(1) NOT NULL DEFAULT 1,
            `sort_order` INT NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_cl_course_slug` (`course_id`, `slug`),
            INDEX `idx_cl_module_order` (`module_id`, `sort_order`),
            CONSTRAINT `fk_cl_module` FOREIGN KEY (`module_id`) REFERENCES `course_modules` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_cl_course` FOREIGN KEY (`course_id`) REFERENCES `trainings_tb` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

        'course_resources' => "CREATE TABLE IF NOT EXISTS `course_resources` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `course_id` INT NOT NULL,
            `module_id` INT NULL,
            `lesson_id` INT NULL,
            `title` VARCHAR(200) NOT NULL,
            `description` VARCHAR(500) NULL,
            `resource_type` ENUM('pdf','file','link','diagram','dataset') NOT NULL DEFAULT 'link',
            `file_path` VARCHAR(255) NULL,
            `external_url` VARCHAR(500) NULL,
            `file_size_bytes` INT UNSIGNED NULL,
            `sort_order` INT NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            INDEX `idx_cr_course` (`course_id`, `sort_order`),
            INDEX `idx_cr_lesson` (`lesson_id`),
            CONSTRAINT `fk_cr_course` FOREIGN KEY (`course_id`) REFERENCES `trainings_tb` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_cr_module` FOREIGN KEY (`module_id`) REFERENCES `course_modules` (`id`) ON DELETE SET NULL,
            CONSTRAINT `fk_cr_lesson` FOREIGN KEY (`lesson_id`) REFERENCES `course_lessons` (`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

        'course_enrollments' => "CREATE TABLE IF NOT EXISTS `course_enrollments` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `member_id` INT NOT NULL,
            `course_id` INT NOT NULL,
            `cohort_id` INT NULL,
            `registration_id` INT NULL,
            `enrollment_status` ENUM('pending','active','completed','cancelled') NOT NULL DEFAULT 'pending',
            `payment_status` ENUM('not_required','pending','success','failed','refunded') NOT NULL DEFAULT 'not_required',
            `payment_reference` VARCHAR(100) NULL,
            `amount_paid` INT UNSIGNED NOT NULL DEFAULT 0,
            `currency` VARCHAR(10) NOT NULL DEFAULT 'NGN',
            `progress_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0,
            `last_lesson_id` INT NULL,
            `enrolled_at` DATETIME NULL,
            `completed_at` DATETIME NULL,
            `last_accessed_at` DATETIME NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_ce_member_course` (`member_id`, `course_id`),
            UNIQUE KEY `uk_ce_payment_ref` (`payment_reference`),
            INDEX `idx_ce_course_status` (`course_id`, `enrollment_status`),
            CONSTRAINT `fk_ce_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_ce_course` FOREIGN KEY (`course_id`) REFERENCES `trainings_tb` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

        'lesson_progress' => "CREATE TABLE IF NOT EXISTS `lesson_progress` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `enrollment_id` INT NOT NULL,
            `member_id` INT NOT NULL,
            `course_id` INT NOT NULL,
            `lesson_id` INT NOT NULL,
            `status` ENUM('not_started','in_progress','completed') NOT NULL DEFAULT 'not_started',
            `activity_state_json` TEXT NULL,
            `completed_at` DATETIME NULL,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_lp_enrollment_lesson` (`enrollment_id`, `lesson_id`),
            INDEX `idx_lp_member_course` (`member_id`, `course_id`),
            CONSTRAINT `fk_lp_enrollment` FOREIGN KEY (`enrollment_id`) REFERENCES `course_enrollments` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_lp_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_lp_lesson` FOREIGN KEY (`lesson_id`) REFERENCES `course_lessons` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

        'course_assessments' => "CREATE TABLE IF NOT EXISTS `course_assessments` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `course_id` INT NOT NULL,
            `module_id` INT NULL,
            `lesson_id` INT NULL,
            `title` VARCHAR(200) NOT NULL,
            `description` TEXT NULL,
            `assessment_type` ENUM('quiz','knowledge_check','final_exam','assignment') NOT NULL DEFAULT 'quiz',
            `passing_score_percent` TINYINT UNSIGNED NOT NULL DEFAULT 70,
            `max_attempts` INT UNSIGNED NOT NULL DEFAULT 0,
            `time_limit_minutes` INT UNSIGNED NULL,
            `is_required` TINYINT(1) NOT NULL DEFAULT 1,
            `is_published` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            INDEX `idx_ca_course` (`course_id`),
            INDEX `idx_ca_lesson` (`lesson_id`),
            CONSTRAINT `fk_ca_course` FOREIGN KEY (`course_id`) REFERENCES `trainings_tb` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_ca_module` FOREIGN KEY (`module_id`) REFERENCES `course_modules` (`id`) ON DELETE SET NULL,
            CONSTRAINT `fk_ca_lesson` FOREIGN KEY (`lesson_id`) REFERENCES `course_lessons` (`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

        'assessment_questions' => "CREATE TABLE IF NOT EXISTS `assessment_questions` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `assessment_id` INT NOT NULL,
            `question_text` TEXT NOT NULL,
            `question_type` ENUM('mcq','true_false') NOT NULL DEFAULT 'mcq',
            `options_json` TEXT NOT NULL,
            `correct_option_index` INT NOT NULL,
            `explanation` TEXT NULL,
            `points` INT UNSIGNED NOT NULL DEFAULT 1,
            `sort_order` INT NOT NULL DEFAULT 0,
            PRIMARY KEY (`id`),
            INDEX `idx_aq_assessment_order` (`assessment_id`, `sort_order`),
            CONSTRAINT `fk_aq_assessment` FOREIGN KEY (`assessment_id`) REFERENCES `course_assessments` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

        'assessment_attempts' => "CREATE TABLE IF NOT EXISTS `assessment_attempts` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `assessment_id` INT NOT NULL,
            `enrollment_id` INT NOT NULL,
            `member_id` INT NOT NULL,
            `course_id` INT NOT NULL,
            `attempt_number` INT UNSIGNED NOT NULL DEFAULT 1,
            `answers_json` LONGTEXT NOT NULL,
            `score_points` INT UNSIGNED NOT NULL DEFAULT 0,
            `max_points` INT UNSIGNED NOT NULL DEFAULT 0,
            `score_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            `passed` TINYINT(1) NOT NULL DEFAULT 0,
            `submitted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            INDEX `idx_aa_member_assessment` (`member_id`, `assessment_id`),
            INDEX `idx_aa_enrollment` (`enrollment_id`),
            CONSTRAINT `fk_aa_assessment` FOREIGN KEY (`assessment_id`) REFERENCES `course_assessments` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_aa_enrollment` FOREIGN KEY (`enrollment_id`) REFERENCES `course_enrollments` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_aa_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

        'course_certificates' => "CREATE TABLE IF NOT EXISTS `course_certificates` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `enrollment_id` INT NOT NULL,
            `member_id` INT NOT NULL,
            `course_id` INT NOT NULL,
            `certificate_code` VARCHAR(64) NOT NULL,
            `issued_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_cc_enrollment` (`enrollment_id`),
            UNIQUE KEY `uk_cc_code` (`certificate_code`),
            INDEX `idx_cc_member` (`member_id`),
            CONSTRAINT `fk_cc_enrollment` FOREIGN KEY (`enrollment_id`) REFERENCES `course_enrollments` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_cc_member` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_cc_course` FOREIGN KEY (`course_id`) REFERENCES `trainings_tb` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",

        'admin_audit_logs' => "CREATE TABLE IF NOT EXISTS `admin_audit_logs` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `admin_id` INT NOT NULL,
            `admin_name` VARCHAR(100) NOT NULL,
            `action` VARCHAR(80) NOT NULL,
            `entity_type` VARCHAR(50) NOT NULL,
            `entity_id` VARCHAR(64) NULL,
            `details_json` TEXT NULL,
            `ip_address` VARCHAR(45) NULL,
            `user_agent` VARCHAR(255) NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            INDEX `idx_aal_admin` (`admin_id`, `created_at`),
            INDEX `idx_aal_entity` (`entity_type`, `entity_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
    ];

    foreach ($tables as $name => $ddl) {
        $db->exec($ddl);
        echo "[OK] Ensured table `{$name}`.\n";
    }

    echo "\nMigration completed successfully!\n";

    if (in_array('--seed', $argv ?? [], true)) {
        echo "\nRunning initial course curriculum seeder (--seed)...\n";
        require_once dirname(__DIR__) . '/seeders/seed_training_platform_courses.php';
        foreach (getTrainingPlatformCoursesSeedData() as $course) {
            seedCoursePackage($db, $course);
        }
        echo "\nInitial courses seeded successfully!\n";
    } else {
        echo "Next step: Run `php database/seeders/seed_training_platform_courses.php` (or re-run with `--seed`) to populate Cybersecurity, Data Analysis, and Web Development courses.\n";
    }
} catch (Throwable $e) {
    echo "[ERROR] Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
