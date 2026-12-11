<?php

/**
 * EnrollmentModel - Authoritative learner enrollment, progress calculation,
 * lesson completion persistence, and certificate issuance.
 */
class EnrollmentModel
{
    private ?PDO $db;

    public function __construct(?PDO $db = null)
    {
        if ($db) {
            $this->db = $db;
        } else {
            $this->db = (new Database())->getConnection();
        }
    }

    /**
     * Pure deterministic progress calculation helper (unit-testable without DB).
     */
    public static function calculateProgressPercent(
        int $completedLessons,
        int $totalLessons,
        int $passedRequiredAssessments = 0,
        int $totalRequiredAssessments = 0
    ): int {
        $totalUnits = max(0, $totalLessons) + max(0, $totalRequiredAssessments);
        if ($totalUnits === 0) {
            return 0;
        }
        $completedUnits = min($totalLessons, max(0, $completedLessons))
            + min($totalRequiredAssessments, max(0, $passedRequiredAssessments));
        return (int)min(100, round(($completedUnits / $totalUnits) * 100));
    }

    /**
     * Retrieve a learner's enrollment for a specific course.
     */
    public function getEnrollment(int $memberId, int $courseId): ?array
    {
        if (!$this->db || $memberId <= 0 || $courseId <= 0) {
            return null;
        }
        try {
            $stmt = $this->db->prepare("SELECT * FROM course_enrollments WHERE member_id = ? AND course_id = ? LIMIT 1");
            $stmt->execute([$memberId, $courseId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log('EnrollmentModel::getEnrollment error: ' . $e->getMessage());
            return null;
        }
    }

    public function getEnrollmentById(int $enrollmentId): ?array
    {
        if (!$this->db || $enrollmentId <= 0) {
            return null;
        }
        try {
            $stmt = $this->db->prepare("
                SELECT ce.*, t.training_name, t.slug AS course_slug, t.certificate_enabled,
                       m.name AS member_name, m.email AS member_email
                FROM course_enrollments ce
                JOIN trainings_tb t ON t.id = ce.course_id
                JOIN members m ON m.id = ce.member_id
                WHERE ce.id = ? LIMIT 1
            ");
            $stmt->execute([$enrollmentId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    public function getEnrollmentByReference(string $reference): ?array
    {
        if (!$this->db || $reference === '') {
            return null;
        }
        try {
            $stmt = $this->db->prepare("
                SELECT ce.*, t.training_name, t.slug AS course_slug, t.training_image, t.training_description, t.training_time,
                       m.name AS member_name, m.email AS member_email
                FROM course_enrollments ce
                JOIN trainings_tb t ON t.id = ce.course_id
                JOIN members m ON m.id = ce.member_id
                WHERE ce.payment_reference = ? LIMIT 1
            ");
            $stmt->execute([$reference]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Authoritative server-side access check for protected lessons, quizzes, and resources.
     */
    public function hasActiveAccess(int $memberId, int $courseId): bool
    {
        $enrollment = $this->getEnrollment($memberId, $courseId);
        if (!$enrollment) {
            return false;
        }
        return in_array($enrollment['enrollment_status'], ['active', 'completed'], true);
    }

    /**
     * Create or update a free enrollment (immediately active).
     */
    public function enrollFree(int $memberId, int $courseId, ?int $cohortId = null): int|false
    {
        if (!$this->db || $memberId <= 0 || $courseId <= 0) {
            return false;
        }
        $existing = $this->getEnrollment($memberId, $courseId);
        if ($existing) {
            if (in_array($existing['enrollment_status'], ['active', 'completed'], true)) {
                return (int)$existing['id'];
            }
            $stmt = $this->db->prepare("
                UPDATE course_enrollments
                SET enrollment_status = 'active', payment_status = 'not_required', enrolled_at = COALESCE(enrolled_at, NOW()), cohort_id = COALESCE(?, cohort_id)
                WHERE id = ?
            ");
            return $stmt->execute([$cohortId, $existing['id']]) ? (int)$existing['id'] : false;
        }

        $stmt = $this->db->prepare("
            INSERT INTO course_enrollments (
                member_id, course_id, cohort_id, enrollment_status, payment_status, amount_paid, currency, enrolled_at
            ) VALUES (?, ?, ?, 'active', 'not_required', 0, 'NGN', NOW())
        ");
        return $stmt->execute([$memberId, $courseId, $cohortId]) ? (int)$this->db->lastInsertId() : false;
    }

    /**
     * Create or refresh a pending paid enrollment awaiting Paystack backend verification.
     */
    public function createPendingPaidEnrollment(
        int $memberId,
        int $courseId,
        string $reference,
        ?int $cohortId = null
    ): int|false {
        if (!$this->db || $memberId <= 0 || $courseId <= 0 || $reference === '') {
            return false;
        }
        $existing = $this->getEnrollment($memberId, $courseId);
        if ($existing) {
            if (in_array($existing['enrollment_status'], ['active', 'completed'], true)) {
                return (int)$existing['id'];
            }
            $stmt = $this->db->prepare("
                UPDATE course_enrollments
                SET enrollment_status = 'pending', payment_status = 'pending', payment_reference = ?, cohort_id = COALESCE(?, cohort_id)
                WHERE id = ?
            ");
            return $stmt->execute([$reference, $cohortId, $existing['id']]) ? (int)$existing['id'] : false;
        }

        $stmt = $this->db->prepare("
            INSERT INTO course_enrollments (
                member_id, course_id, cohort_id, enrollment_status, payment_status, payment_reference, amount_paid, currency
            ) VALUES (?, ?, ?, 'pending', 'pending', ?, 0, 'NGN')
        ");
        return $stmt->execute([$memberId, $courseId, $cohortId, $reference]) ? (int)$this->db->lastInsertId() : false;
    }

    /**
     * Activate a paid enrollment ONLY after server-side Paystack verification succeeds.
     */
    public function activatePaidEnrollment(string $reference, int $amountKobo): bool
    {
        if (!$this->db || $reference === '') {
            return false;
        }
        $stmt = $this->db->prepare("
            UPDATE course_enrollments
            SET enrollment_status = CASE WHEN enrollment_status = 'completed' THEN 'completed' ELSE 'active' END,
                payment_status = 'success',
                amount_paid = ?,
                enrolled_at = COALESCE(enrolled_at, NOW())
            WHERE payment_reference = ?
        ");
        return $stmt->execute([$amountKobo, $reference]);
    }

    /**
     * Fetch all enrollments for a learner with course metadata, lesson counts, and certificates.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getLearnerEnrollments(int $memberId): array
    {
        if (!$this->db || $memberId <= 0) {
            return [];
        }
        try {
            $stmt = $this->db->prepare("
                SELECT ce.*,
                       t.training_name, t.slug AS course_slug, t.training_image, t.skill_level, t.duration_label, t.learning_format, t.certificate_enabled,
                       (SELECT COUNT(*) FROM course_lessons cl WHERE cl.course_id = ce.course_id AND cl.is_published = 1) AS total_lessons,
                       (SELECT COUNT(*) FROM lesson_progress lp JOIN course_lessons clp ON clp.id = lp.lesson_id AND clp.is_published = 1 WHERE lp.enrollment_id = ce.id AND lp.status = 'completed') AS completed_lessons,
                       (SELECT slug FROM course_lessons cl2 WHERE cl2.id = ce.last_lesson_id LIMIT 1) AS last_lesson_slug,
                       cc.certificate_code, cc.issued_at AS certificate_issued_at
                FROM course_enrollments ce
                JOIN trainings_tb t ON t.id = ce.course_id
                LEFT JOIN course_certificates cc ON cc.enrollment_id = ce.id
                WHERE ce.member_id = ?
                ORDER BY FIELD(ce.enrollment_status, 'active', 'completed', 'pending', 'cancelled'), ce.updated_at DESC
            ");
            $stmt->execute([$memberId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('EnrollmentModel::getLearnerEnrollments error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Map of completed lesson IDs for a specific enrollment.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getLessonProgressMap(int $enrollmentId): array
    {
        if (!$this->db || $enrollmentId <= 0) {
            return [];
        }
        try {
            $stmt = $this->db->prepare("SELECT lesson_id, status, activity_state_json, completed_at FROM lesson_progress WHERE enrollment_id = ?");
            $stmt->execute([$enrollmentId]);
            $map = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $map[(int)$row['lesson_id']] = $row;
            }
            return $map;
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Record last accessed lesson timestamp for Continue Learning UX.
     */
    public function touchLessonAccess(int $enrollmentId, int $memberId, int $courseId, int $lessonId): void
    {
        if (!$this->db) {
            return;
        }
        try {
            $this->db->prepare("UPDATE course_enrollments SET last_lesson_id = ?, last_accessed_at = NOW() WHERE id = ? AND member_id = ?")
                     ->execute([$lessonId, $enrollmentId, $memberId]);

            $this->db->prepare("
                INSERT INTO lesson_progress (enrollment_id, member_id, course_id, lesson_id, status)
                VALUES (?, ?, ?, ?, 'in_progress')
                ON DUPLICATE KEY UPDATE status = IF(status = 'completed', 'completed', 'in_progress')
            ")->execute([$enrollmentId, $memberId, $courseId, $lessonId]);
        } catch (Throwable $e) {
            error_log('EnrollmentModel::touchLessonAccess error: ' . $e->getMessage());
        }
    }

    /**
     * Persist interactive activity state on backend.
     *
     * @param array<string, mixed> $state
     */
    public function saveActivityState(int $enrollmentId, int $memberId, int $courseId, int $lessonId, array $state): bool
    {
        if (!$this->db) {
            return false;
        }
        $json = json_encode($state);
        $stmt = $this->db->prepare("
            INSERT INTO lesson_progress (enrollment_id, member_id, course_id, lesson_id, status, activity_state_json)
            VALUES (?, ?, ?, ?, 'in_progress', ?)
            ON DUPLICATE KEY UPDATE activity_state_json = VALUES(activity_state_json)
        ");
        return $stmt->execute([$enrollmentId, $memberId, $courseId, $lessonId, $json]);
    }

    /**
     * Mark a lesson completed and authoritatively recalculate course progress & certificate eligibility.
     *
     * @return array{progress_percent: int, course_completed: bool, certificate_code: ?string}
     */
    public function markLessonCompleted(int $enrollmentId, int $memberId, int $courseId, int $lessonId): array
    {
        if (!$this->db) {
            return ['progress_percent' => 0, 'course_completed' => false, 'certificate_code' => null];
        }

        $stmt = $this->db->prepare("
            INSERT INTO lesson_progress (enrollment_id, member_id, course_id, lesson_id, status, completed_at)
            VALUES (?, ?, ?, ?, 'completed', NOW())
            ON DUPLICATE KEY UPDATE status = 'completed', completed_at = COALESCE(completed_at, NOW())
        ");
        $stmt->execute([$enrollmentId, $memberId, $courseId, $lessonId]);

        return $this->recalculateProgress($enrollmentId, $memberId, $courseId);
    }

    /**
     * Authoritatively recalculate progress percentage from DB state (never trusts client values).
     *
     * @return array{progress_percent: int, course_completed: bool, certificate_code: ?string}
     */
    public function recalculateProgress(int $enrollmentId, int $memberId, int $courseId): array
    {
        if (!$this->db) {
            return ['progress_percent' => 0, 'course_completed' => false, 'certificate_code' => null];
        }

        $totalLessonsStmt = $this->db->prepare("SELECT COUNT(*) FROM course_lessons WHERE course_id = ? AND is_published = 1");
        $totalLessonsStmt->execute([$courseId]);
        $totalLessons = (int)$totalLessonsStmt->fetchColumn();

        $completedLessonsStmt = $this->db->prepare("
            SELECT COUNT(*) FROM lesson_progress lp
            JOIN course_lessons cl ON cl.id = lp.lesson_id AND cl.is_published = 1
            WHERE lp.enrollment_id = ? AND lp.member_id = ? AND lp.status = 'completed'
        ");
        $completedLessonsStmt->execute([$enrollmentId, $memberId]);
        $completedLessons = (int)$completedLessonsStmt->fetchColumn();

        $reqAssessStmt = $this->db->prepare("SELECT COUNT(*) FROM course_assessments WHERE course_id = ? AND is_published = 1 AND is_required = 1");
        $reqAssessStmt->execute([$courseId]);
        $totalReqAssess = (int)$reqAssessStmt->fetchColumn();

        $passedAssessStmt = $this->db->prepare("
            SELECT COUNT(DISTINCT aa.assessment_id)
            FROM assessment_attempts aa
            JOIN course_assessments ca ON ca.id = aa.assessment_id AND ca.is_published = 1 AND ca.is_required = 1
            WHERE aa.enrollment_id = ? AND aa.member_id = ? AND aa.passed = 1
        ");
        $passedAssessStmt->execute([$enrollmentId, $memberId]);
        $passedReqAssess = (int)$passedAssessStmt->fetchColumn();

        $percent = self::calculateProgressPercent($completedLessons, $totalLessons, $passedReqAssess, $totalReqAssess);
        $isComplete = ($totalLessons > 0 && $completedLessons >= $totalLessons && $passedReqAssess >= $totalReqAssess);

        if ($isComplete) {
            $this->db->prepare("
                UPDATE course_enrollments
                SET progress_percent = 100, enrollment_status = 'completed', completed_at = COALESCE(completed_at, NOW())
                WHERE id = ? AND member_id = ?
            ")->execute([$enrollmentId, $memberId]);
            $percent = 100;
        } else {
            $this->db->prepare("UPDATE course_enrollments SET progress_percent = ? WHERE id = ? AND member_id = ?")
                     ->execute([$percent, $enrollmentId, $memberId]);
        }

        $certCode = null;
        if ($isComplete) {
            $certCode = $this->ensureCertificate($enrollmentId, $memberId, $courseId);
        }

        return [
            'progress_percent' => $percent,
            'course_completed' => $isComplete,
            'certificate_code' => $certCode,
        ];
    }

    /**
     * Issue a unique completion certificate when course certificate_enabled = 1.
     */
    public function ensureCertificate(int $enrollmentId, int $memberId, int $courseId): ?string
    {
        if (!$this->db) {
            return null;
        }
        $chkCourse = $this->db->prepare("SELECT certificate_enabled FROM trainings_tb WHERE id = ? LIMIT 1");
        $chkCourse->execute([$courseId]);
        if (!(int)$chkCourse->fetchColumn()) {
            return null;
        }

        $existing = $this->db->prepare("SELECT certificate_code FROM course_certificates WHERE enrollment_id = ? LIMIT 1");
        $existing->execute([$enrollmentId]);
        $code = $existing->fetchColumn();
        if ($code) {
            return (string)$code;
        }

        $newCode = 'SPT-CERT-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
        $ins = $this->db->prepare("INSERT INTO course_certificates (enrollment_id, member_id, course_id, certificate_code) VALUES (?, ?, ?, ?)");
        $ins->execute([$enrollmentId, $memberId, $courseId, $newCode]);
        return $newCode;
    }

    /**
     * Look up a certificate by its unique verification code.
     */
    public function getCertificateByCode(string $code): ?array
    {
        if (!$this->db || trim($code) === '') {
            return null;
        }
        try {
            $stmt = $this->db->prepare("
                SELECT cc.*, m.name AS learner_name, m.email AS learner_email,
                       t.training_name AS course_title, t.duration_label, t.skill_level,
                       ce.completed_at, ce.progress_percent
                FROM course_certificates cc
                JOIN members m ON m.id = cc.member_id
                JOIN trainings_tb t ON t.id = cc.course_id
                JOIN course_enrollments ce ON ce.id = cc.enrollment_id
                WHERE cc.certificate_code = ?
                LIMIT 1
            ");
            $stmt->execute([trim($code)]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Admin view: list all learner enrollments with filters.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAdminEnrollments(?int $courseId = null, string $status = 'all', string $search = ''): array
    {
        if (!$this->db) {
            return [];
        }
        $where = [];
        $params = [];

        if ($courseId !== null && $courseId > 0) {
            $where[] = "ce.course_id = :cid";
            $params[':cid'] = $courseId;
        }
        if (in_array($status, ['pending', 'active', 'completed', 'cancelled'], true)) {
            $where[] = "ce.enrollment_status = :status";
            $params[':status'] = $status;
        }
        if ($search !== '') {
            $where[] = "(m.name LIKE :q OR m.email LIKE :q OR t.training_name LIKE :q OR ce.payment_reference LIKE :q)";
            $params[':q'] = '%' . $search . '%';
        }
        $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        try {
            $sql = "SELECT ce.*, m.name AS learner_name, m.email AS learner_email, m.phone AS learner_phone,
                           t.training_name AS course_title, t.slug AS course_slug,
                           cc.certificate_code,
                           (SELECT COUNT(*) FROM assessment_attempts aa WHERE aa.enrollment_id = ce.id) AS quiz_attempts,
                           (SELECT MAX(aa2.score_percent) FROM assessment_attempts aa2 WHERE aa2.enrollment_id = ce.id) AS best_score
                    FROM course_enrollments ce
                    JOIN members m ON m.id = ce.member_id
                    JOIN trainings_tb t ON t.id = ce.course_id
                    LEFT JOIN course_certificates cc ON cc.enrollment_id = ce.id
                    {$whereSql}
                    ORDER BY ce.created_at DESC
                    LIMIT 200";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('EnrollmentModel::getAdminEnrollments error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Admin override to change an enrollment status safely.
     */
    public function updateEnrollmentStatus(int $enrollmentId, string $newStatus): bool
    {
        if (!$this->db || !in_array($newStatus, ['pending', 'active', 'completed', 'cancelled'], true)) {
            return false;
        }
        $extra = '';
        if ($newStatus === 'active') {
            $extra = ', enrolled_at = COALESCE(enrolled_at, NOW())';
        } elseif ($newStatus === 'completed') {
            $extra = ', completed_at = COALESCE(completed_at, NOW()), progress_percent = 100';
        }
        $stmt = $this->db->prepare("UPDATE course_enrollments SET enrollment_status = ? {$extra} WHERE id = ?");
        return $stmt->execute([$newStatus, $enrollmentId]);
    }
}
