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
}
