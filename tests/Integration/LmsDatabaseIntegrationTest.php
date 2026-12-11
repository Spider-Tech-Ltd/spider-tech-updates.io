<?php

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use Database;
use CourseModel;
use EnrollmentModel;
use AssessmentModel;
use PDO;

class LmsDatabaseIntegrationTest extends TestCase
{
    private ?PDO $db = null;

    protected function setUp(): void
    {
        try {
            $this->db = (new Database())->getConnection();
        } catch (\Throwable $e) {
            $this->db = null;
        }

        if (!$this->db instanceof PDO) {
            $this->markTestSkipped('Database connection unavailable for LMS integration test.');
        }

        $tbl = $this->db->query("SHOW TABLES LIKE 'course_modules'");
        if (!$tbl || $tbl->rowCount() === 0) {
            $this->markTestSkipped('LMS tables not migrated yet.');
        }
    }

    public function testOnlineCourseCatalogueListsThreeInitialProgrammes(): void
    {
        $courseModel = new CourseModel($this->db);
        $onlineCourses = $courseModel->getPublishedCatalogue(['mode' => 'online']);

        $slugs = array_column($onlineCourses, 'slug');
        $this->assertContains('cybersecurity-foundations', $slugs);
        $this->assertContains('data-analysis-foundations', $slugs);
        $this->assertContains('web-development', $slugs);
    }

    public function testSeededCoursesHaveModulesLessonsAndAssessments(): void
    {
        $courseModel = new CourseModel($this->db);
        $assessmentModel = new AssessmentModel($this->db);

        $cyber = $courseModel->getCourseBySlug('cybersecurity-foundations');
        $this->assertNotNull($cyber);
        $cyberTree = $courseModel->getCurriculumTree((int)$cyber['id'], true);
        $this->assertCount(6, $cyberTree);
        $this->assertNotEmpty($assessmentModel->getCourseAssessments((int)$cyber['id']));

        $data = $courseModel->getCourseBySlug('data-analysis-foundations');
        $this->assertNotNull($data);
        $dataTree = $courseModel->getCurriculumTree((int)$data['id'], true);
        $this->assertCount(6, $dataTree);
        $this->assertNotEmpty($assessmentModel->getCourseAssessments((int)$data['id']));

        $webDev = $courseModel->getCourseBySlug('web-development');
        $this->assertNotNull($webDev);
        $this->assertSame('Web Development Foundations', $webDev['training_name']);
        $this->assertSame('spidertech_odin_aligned', $webDev['curriculum_source']);
        $webTree = $courseModel->getCurriculumTree((int)$webDev['id'], true);
        $this->assertCount(8, $webTree);
        $webLessons = $courseModel->getOrderedLessons((int)$webDev['id'], true);
        $this->assertCount(38, $webLessons);
        $webAssessments = $assessmentModel->getCourseAssessments((int)$webDev['id']);
        $this->assertCount(8, $webAssessments);
        $webResources = $courseModel->getResources((int)$webDev['id']);
        $this->assertGreaterThanOrEqual(15, count($webResources));
    }

    public function testEnrollmentProgressAndServerSideQuizLifecycleInTransaction(): void
    {
        $courseModel = new CourseModel($this->db);
        $enrollmentModel = new EnrollmentModel($this->db);
        $assessmentModel = new AssessmentModel($this->db);

        $webDev = $courseModel->getCourseBySlug('web-development');
        if (!$webDev) {
            $this->markTestSkipped('Web Development course not seeded.');
        }
        $courseId = (int)$webDev['id'];

        $this->db->beginTransaction();
        try {
            // 1. Create isolated test learner inside rolled-back transaction
            $uuid = \Utils::generateUUID();
            $email = 'lms_test_' . bin2hex(random_bytes(4)) . '@example.test';
            $stmt = $this->db->prepare("
                INSERT INTO members (uuid, username, email, password_hash, name, role, is_verified, terms_accepted)
                VALUES (?, ?, ?, ?, 'LMS Integration Tester', 'Learner', 1, 1)
            ");
            $stmt->execute([$uuid, $email, $email, password_hash('SpiderTech#2026', PASSWORD_DEFAULT)]);
            $memberId = (int)$this->db->lastInsertId();

            // 2. Unauthorized access denied before enrollment
            $this->assertFalse($enrollmentModel->hasActiveAccess($memberId, $courseId));

            // 3. Free enrollment activates immediately
            $enrollmentId = $enrollmentModel->enrollFree($memberId, $courseId);
            $this->assertNotFalse($enrollmentId);
            $this->assertTrue($enrollmentModel->hasActiveAccess($memberId, $courseId));

            // 4. Complete all lessons in course
            $lessons = $courseModel->getOrderedLessons($courseId, true);
            $this->assertNotEmpty($lessons);
            foreach ($lessons as $l) {
                $enrollmentModel->markLessonCompleted((int)$enrollmentId, $memberId, $courseId, (int)$l['id']);
            }

            // 5. Submit passing answers to all required assessments
            $assessments = $assessmentModel->getCourseAssessments($courseId);
            foreach ($assessments as $a) {
                $questions = $assessmentModel->getQuestions((int)$a['id']);
                $answers = [];
                foreach ($questions as $q) {
                    $answers[(int)$q['id']] = (int)$q['correct_option_index'];
                }
                $res = $assessmentModel->submitAttempt((int)$a['id'], (int)$enrollmentId, $memberId, $answers);
                $this->assertTrue($res['ok']);
                $this->assertTrue($res['passed']);
                $this->assertSame(100.0, $res['score_percent']);
            }

            // 6. Verify 100% progress, completed status, and certificate issuance
            $updated = $enrollmentModel->getEnrollment($memberId, $courseId);
            $this->assertSame(100, (int)$updated['progress_percent']);
            $this->assertSame('completed', $updated['enrollment_status']);

            $certCode = $enrollmentModel->ensureCertificate((int)$enrollmentId, $memberId, $courseId);
            $this->assertNotNull($certCode);
            $this->assertStringStartsWith('SPT-CERT-', $certCode);
        } finally {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }
    }

    public function testSeederUpgradePreservesExistingLearnerProgressAndRetiresStarterPlaceholdersSafely(): void
    {
        require_once ROOT_PATH . '/database/seeders/seed_training_platform_courses.php';

        $courseModel = new CourseModel($this->db);
        $webDev = $courseModel->getCourseBySlug('web-development');
        if (!$webDev) {
            $this->markTestSkipped('Web Development course not seeded.');
        }
        $courseId = (int)$webDev['id'];

        $this->db->beginTransaction();
        try {
            // Simulate legacy starter_curriculum state with an enrolled learner who completed a starter lesson & quiz
            $this->db->prepare("UPDATE trainings_tb SET curriculum_source = 'starter_curriculum' WHERE id = ?")
                     ->execute([$courseId]);

            $modId = (int)$this->db->query("SELECT id FROM course_modules WHERE course_id = {$courseId} ORDER BY id ASC LIMIT 1")->fetchColumn();
            $this->db->prepare("
                INSERT INTO course_lessons (module_id, course_id, lesson_code, slug, title, lesson_type, duration_minutes, is_preview, is_published, sort_order)
                VALUES (?, ?, 'wd-m2-q', 'web-dev-foundations-quiz', 'Starter Check', 'assessment', 10, 0, 1, 99)
            ")->execute([$modId, $courseId]);
            $legacyLessonId = (int)$this->db->lastInsertId();

            $this->db->prepare("
                INSERT INTO course_assessments (course_id, module_id, lesson_id, title, assessment_type, passing_score_percent, max_attempts, is_required, is_published)
                VALUES (?, ?, ?, 'Web Development Foundations Quiz', 'quiz', 70, 0, 1, 1)
            ")->execute([$courseId, $modId, $legacyLessonId]);
            $legacyAssessId = (int)$this->db->lastInsertId();

            $this->db->prepare("
                INSERT INTO course_resources (course_id, title, description, resource_type, external_url, sort_order)
                VALUES (?, 'Legacy MDN', 'Old link', 'link', 'https://developer.mozilla.org/en-US/docs/Learn', 1)
            ")->execute([$courseId]);

            $uuid = \Utils::generateUUID();
            $email = 'd6_upgrade_' . bin2hex(random_bytes(4)) . '@example.test';
            $this->db->prepare("
                INSERT INTO members (uuid, username, email, password_hash, name, role, is_verified, terms_accepted)
                VALUES (?, ?, ?, ?, 'Starter Learner', 'Learner', 1, 1)
            ")->execute([$uuid, $email, $email, password_hash('SpiderTech#2026', PASSWORD_DEFAULT)]);
            $memberId = (int)$this->db->lastInsertId();

            $enrollmentModel = new EnrollmentModel($this->db);
            $enrollmentId = (int)$enrollmentModel->enrollFree($memberId, $courseId);
            $this->db->prepare("UPDATE course_enrollments SET last_lesson_id = ? WHERE id = ?")
                     ->execute([$legacyLessonId, $enrollmentId]);
            $this->db->prepare("
                INSERT INTO lesson_progress (enrollment_id, member_id, course_id, lesson_id, status, completed_at)
                VALUES (?, ?, ?, ?, 'completed', NOW())
            ")->execute([$enrollmentId, $memberId, $courseId, $legacyLessonId]);
            $this->db->prepare("
                INSERT INTO assessment_attempts (assessment_id, enrollment_id, member_id, course_id, attempt_number, answers_json, score_points, max_points, score_percent, passed, submitted_at)
                VALUES (?, ?, ?, ?, 1, '{}', 2, 2, 100.00, 1, NOW())
            ")->execute([$legacyAssessId, $enrollmentId, $memberId, $courseId]);

            // Run upgraded seeder inside transaction (capture CLI stdout)
            ob_start();
            \seedCoursePackage($this->db, \getWebDevelopmentCourseSeedData());
            ob_end_clean();

            // 1. Existing enrollment & learner history preserved; dangling last_lesson_id cleared
            $enr = $enrollmentModel->getEnrollment($memberId, $courseId);
            $this->assertNotNull($enr);
            $this->assertNull($enr['last_lesson_id']);

            $progCount = (int)$this->db->query("SELECT COUNT(*) FROM lesson_progress WHERE enrollment_id = {$enrollmentId} AND lesson_id = {$legacyLessonId}")->fetchColumn();
            $this->assertSame(1, $progCount, 'Existing learner lesson_progress must be preserved.');

            $attCount = (int)$this->db->query("SELECT COUNT(*) FROM assessment_attempts WHERE enrollment_id = {$enrollmentId} AND assessment_id = {$legacyAssessId}")->fetchColumn();
            $this->assertSame(1, $attCount, 'Existing learner assessment_attempts must be preserved.');

            // 2. Legacy starter lesson & assessment archived (not published, not required)
            $legacyLesRow = $this->db->query("SELECT is_published, is_preview FROM course_lessons WHERE id = {$legacyLessonId}")->fetch(PDO::FETCH_ASSOC);
            $this->assertSame(0, (int)$legacyLesRow['is_published']);
            $this->assertSame(0, (int)$legacyLesRow['is_preview']);

            $legacyAssRow = $this->db->query("SELECT is_published, is_required, lesson_id FROM course_assessments WHERE id = {$legacyAssessId}")->fetch(PDO::FETCH_ASSOC);
            $this->assertSame(0, (int)$legacyAssRow['is_published']);
            $this->assertSame(0, (int)$legacyAssRow['is_required']);
            $this->assertNull($legacyAssRow['lesson_id']);

            // 3. Legacy MDN URL removed, archived lessons excluded from dashboard completed_lessons, and published curriculum has exact 38 lessons
            $oldUrlCount = (int)$this->db->query("SELECT COUNT(*) FROM course_resources WHERE course_id = {$courseId} AND external_url = 'https://developer.mozilla.org/en-US/docs/Learn'")->fetchColumn();
            $this->assertSame(0, $oldUrlCount);
            $this->assertCount(38, $courseModel->getOrderedLessons($courseId, true));

            $learnerEnrollments = $enrollmentModel->getLearnerEnrollments($memberId);
            $this->assertCount(1, $learnerEnrollments);
            $this->assertSame(38, (int)$learnerEnrollments[0]['total_lessons']);
            $this->assertSame(0, (int)$learnerEnrollments[0]['completed_lessons'], 'Archived/unpublished lessons must not inflate dashboard completed_lessons.');
        } finally {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }
    }
}
