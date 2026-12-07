-- ==============================================================================
-- Rollback Script: Spider Technologies Training & Online Learning Platform (LMS)
-- WARNING: Execute ONLY during an approved rollback after taking a DB backup.
-- Preserves all pre-existing tables (trainings_tb, training_cohorts,
-- training_registrations, payment_transactions, members, admin_tb).
-- ==============================================================================

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `admin_audit_logs`;
DROP TABLE IF EXISTS `course_certificates`;
DROP TABLE IF EXISTS `assessment_attempts`;
DROP TABLE IF EXISTS `assessment_questions`;
DROP TABLE IF EXISTS `course_assessments`;
DROP TABLE IF EXISTS `lesson_progress`;
DROP TABLE IF EXISTS `course_enrollments`;
DROP TABLE IF EXISTS `course_resources`;
DROP TABLE IF EXISTS `course_lessons`;
DROP TABLE IF EXISTS `course_modules`;

SET FOREIGN_KEY_CHECKS = 1;

-- Note: Additive columns on trainings_tb, members, and payment_transactions are
-- intentionally retained by default to prevent accidental data loss on rollback.
-- Uncomment below only if a complete column-level revert is explicitly required:
-- ALTER TABLE `payment_transactions` DROP COLUMN `member_id`, DROP COLUMN `enrollment_id`;
-- ALTER TABLE `members` DROP COLUMN `phone`;
-- ALTER TABLE `trainings_tb`
--   DROP COLUMN `curriculum_source`, DROP COLUMN `passing_score_percent`,
--   DROP COLUMN `certificate_enabled`, DROP COLUMN `glossary_json`,
--   DROP COLUMN `learning_objectives`, DROP COLUMN `prerequisites`,
--   DROP COLUMN `learning_format`, DROP COLUMN `duration_label`,
--   DROP COLUMN `skill_level`, DROP COLUMN `is_online_course`,
--   DROP COLUMN `course_status`, DROP COLUMN `slug`;
