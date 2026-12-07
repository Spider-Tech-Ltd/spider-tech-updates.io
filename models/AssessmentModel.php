<?php

/**
 * AssessmentModel - Manages quizzes, knowledge checks, MCQ questions,
 * server-side grading, and learner attempt histories.
 */
class AssessmentModel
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
     * Pure server-side grading engine (unit-testable without database).
     *
     * @param array<int, array<string, mixed>> $questions
     * @param array<int|string, mixed> $submittedAnswers Map of question_id => selected_option_index
     * @param int $passingPercent
     * @return array{score_points: int, max_points: int, score_percent: float, passed: bool, breakdown: array<int, array<string, mixed>>}
     */
    public static function gradeAnswers(array $questions, array $submittedAnswers, int $passingPercent = 70): array
    {
        $scorePoints = 0;
        $maxPoints = 0;
        $breakdown = [];

        foreach ($questions as $q) {
            $qId = (int)$q['id'];
            $points = max(1, (int)($q['points'] ?? 1));
            $correctIdx = (int)$q['correct_option_index'];
            $maxPoints += $points;

            $hasAnswer = array_key_exists($qId, $submittedAnswers) || array_key_exists((string)$qId, $submittedAnswers);
            $rawSelected = $submittedAnswers[$qId] ?? ($submittedAnswers[(string)$qId] ?? null);
            $selectedIdx = ($hasAnswer && $rawSelected !== '' && $rawSelected !== null && is_numeric($rawSelected))
                ? (int)$rawSelected
                : -1;

            $isCorrect = ($selectedIdx === $correctIdx);
            if ($isCorrect) {
                $scorePoints += $points;
            }

            $breakdown[$qId] = [
                'question_id'    => $qId,
                'selected_index' => $selectedIdx,
                'correct_index'  => $correctIdx,
                'is_correct'     => $isCorrect,
                'points_earned'  => $isCorrect ? $points : 0,
                'explanation'    => (string)($q['explanation'] ?? ''),
            ];
        }

        $scorePercent = $maxPoints > 0 ? round(($scorePoints / $maxPoints) * 100, 2) : 0.0;
        $passed = ($maxPoints > 0 && $scorePercent >= $passingPercent);

        return [
            'score_points'  => $scorePoints,
            'max_points'    => $maxPoints,
            'score_percent' => $scorePercent,
            'passed'        => $passed,
            'breakdown'     => $breakdown,
        ];
    }

    public function getAssessmentById(int $assessmentId): ?array
    {
        if (!$this->db || $assessmentId <= 0) {
            return null;
        }
        try {
            $stmt = $this->db->prepare("
                SELECT ca.*, t.training_name AS course_title, t.slug AS course_slug,
                       cl.slug AS lesson_slug, cl.title AS lesson_title
                FROM course_assessments ca
                JOIN trainings_tb t ON t.id = ca.course_id
                LEFT JOIN course_lessons cl ON cl.id = ca.lesson_id
                WHERE ca.id = ? LIMIT 1
            ");
            $stmt->execute([$assessmentId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getQuestions(int $assessmentId): array
    {
        if (!$this->db || $assessmentId <= 0) {
            return [];
        }
        try {
            $stmt = $this->db->prepare("SELECT * FROM assessment_questions WHERE assessment_id = ? ORDER BY sort_order ASC, id ASC");
            $stmt->execute([$assessmentId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$r) {
                $decoded = json_decode((string)($r['options_json'] ?? '[]'), true);
                $r['options'] = is_array($decoded) ? $decoded : [];
            }
            unset($r);
            return $rows;
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getCourseAssessments(int $courseId): array
    {
        if (!$this->db || $courseId <= 0) {
            return [];
        }
        try {
            $stmt = $this->db->prepare("
                SELECT ca.*, cm.title AS module_title, cl.title AS lesson_title,
                       (SELECT COUNT(*) FROM assessment_questions aq WHERE aq.assessment_id = ca.id) AS question_count,
                       (SELECT COUNT(*) FROM assessment_attempts aa WHERE aa.assessment_id = ca.id) AS attempt_count
                FROM course_assessments ca
                LEFT JOIN course_modules cm ON cm.id = ca.module_id
                LEFT JOIN course_lessons cl ON cl.id = ca.lesson_id
                WHERE ca.course_id = ?
                ORDER BY ca.id ASC
            ");
            $stmt->execute([$courseId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Fetch attempt history scoped strictly to one learner (prevents cross-user access).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getLearnerAttempts(int $memberId, ?int $assessmentId = null, ?int $courseId = null): array
    {
        if (!$this->db || $memberId <= 0) {
            return [];
        }
        $where = ["aa.member_id = :mid"];
        $params = [':mid' => $memberId];

        if ($assessmentId !== null) {
            $where[] = "aa.assessment_id = :aid";
            $params[':aid'] = $assessmentId;
        }
        if ($courseId !== null) {
            $where[] = "aa.course_id = :cid";
            $params[':cid'] = $courseId;
        }

        try {
            $sql = "SELECT aa.*, ca.title AS assessment_title, ca.passing_score_percent, t.training_name AS course_title, t.slug AS course_slug
                    FROM assessment_attempts aa
                    JOIN course_assessments ca ON ca.id = aa.assessment_id
                    JOIN trainings_tb t ON t.id = aa.course_id
                    WHERE " . implode(' AND ', $where) . "
                    ORDER BY aa.submitted_at DESC, aa.id DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Validate attempt limits, grade server-side, persist attempt, and mark linked lesson complete if passed.
     *
     * @param array<int|string, mixed> $submittedAnswers
     * @return array<string, mixed>
     */
    public function submitAttempt(int $assessmentId, int $enrollmentId, int $memberId, array $submittedAnswers): array
    {
        if (!$this->db) {
            return ['ok' => false, 'message' => 'Database unavailable.'];
        }

        $assessment = $this->getAssessmentById($assessmentId);
        if (!$assessment || empty($assessment['is_published'])) {
            return ['ok' => false, 'message' => 'Assessment not found or unavailable.'];
        }

        $existingAttempts = $this->getLearnerAttempts($memberId, $assessmentId);
        $maxAttempts = (int)($assessment['max_attempts'] ?? 0);
        if ($maxAttempts > 0 && count($existingAttempts) >= $maxAttempts) {
            return ['ok' => false, 'message' => "Maximum attempts ({$maxAttempts}) reached for this assessment."];
        }

        $questions = $this->getQuestions($assessmentId);
        if (empty($questions)) {
            return ['ok' => false, 'message' => 'This assessment has no questions configured yet.'];
        }

        $passingScore = (int)($assessment['passing_score_percent'] ?? 70);
        $result = self::gradeAnswers($questions, $submittedAnswers, $passingScore);
        $attemptNumber = count($existingAttempts) + 1;

        $ins = $this->db->prepare("
            INSERT INTO assessment_attempts (
                assessment_id, enrollment_id, member_id, course_id, attempt_number,
                answers_json, score_points, max_points, score_percent, passed, submitted_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $ins->execute([
            $assessmentId,
            $enrollmentId,
            $memberId,
            (int)$assessment['course_id'],
            $attemptNumber,
            json_encode($result['breakdown']),
            $result['score_points'],
            $result['max_points'],
            $result['score_percent'],
            $result['passed'] ? 1 : 0,
        ]);
        $attemptId = (int)$this->db->lastInsertId();

        // Update linked lesson progress & course completion when passed
        $enrollmentModel = new EnrollmentModel($this->db);
        if ($result['passed'] && !empty($assessment['lesson_id'])) {
            $progress = $enrollmentModel->markLessonCompleted($enrollmentId, $memberId, (int)$assessment['course_id'], (int)$assessment['lesson_id']);
        } else {
            $progress = $enrollmentModel->recalculateProgress($enrollmentId, $memberId, (int)$assessment['course_id']);
        }

        return [
            'ok'             => true,
            'attempt_id'     => $attemptId,
            'attempt_number' => $attemptNumber,
            'score_points'   => $result['score_points'],
            'max_points'     => $result['max_points'],
            'score_percent'  => $result['score_percent'],
            'passing_score'  => $passingScore,
            'passed'         => $result['passed'],
            'breakdown'      => $result['breakdown'],
            'progress'       => $progress,
        ];
    }

    /**
     * Admin CRUD: Save an assessment.
     *
     * @param array<string, mixed> $data
     */
    public function saveAssessment(array $data): int|false
    {
        if (!$this->db) {
            return false;
        }
        $id = (int)($data['id'] ?? 0);
        $courseId = (int)($data['course_id'] ?? 0);
        $title = trim((string)($data['title'] ?? ''));
        if ($courseId <= 0 || $title === '') {
            return false;
        }
        $type = in_array($data['assessment_type'] ?? '', ['quiz', 'knowledge_check', 'final_exam', 'assignment'], true)
            ? (string)$data['assessment_type']
            : 'quiz';
        $pass = max(1, min(100, (int)($data['passing_score_percent'] ?? 70)));
        $maxAtt = max(0, (int)($data['max_attempts'] ?? 0));

        if ($id > 0) {
            $stmt = $this->db->prepare("
                UPDATE course_assessments
                SET module_id = ?, lesson_id = ?, title = ?, description = ?, assessment_type = ?,
                    passing_score_percent = ?, max_attempts = ?, is_required = ?, is_published = ?
                WHERE id = ? AND course_id = ?
            ");
            $ok = $stmt->execute([
                !empty($data['module_id']) ? (int)$data['module_id'] : null,
                !empty($data['lesson_id']) ? (int)$data['lesson_id'] : null,
                $title,
                trim((string)($data['description'] ?? '')),
                $type,
                $pass,
                $maxAtt,
                !empty($data['is_required']) ? 1 : 0,
                !empty($data['is_published']) ? 1 : 0,
                $id,
                $courseId,
            ]);
            return $ok ? $id : false;
        }

        $stmt = $this->db->prepare("
            INSERT INTO course_assessments (course_id, module_id, lesson_id, title, description, assessment_type, passing_score_percent, max_attempts, is_required, is_published)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $ok = $stmt->execute([
            $courseId,
            !empty($data['module_id']) ? (int)$data['module_id'] : null,
            !empty($data['lesson_id']) ? (int)$data['lesson_id'] : null,
            $title,
            trim((string)($data['description'] ?? '')),
            $type,
            $pass,
            $maxAtt,
            isset($data['is_required']) ? (!empty($data['is_required']) ? 1 : 0) : 1,
            isset($data['is_published']) ? (!empty($data['is_published']) ? 1 : 0) : 1,
        ]);
        return $ok ? (int)$this->db->lastInsertId() : false;
    }

    public function deleteAssessment(int $assessmentId, int $courseId): bool
    {
        if (!$this->db) {
            return false;
        }
        $stmt = $this->db->prepare("DELETE FROM course_assessments WHERE id = ? AND course_id = ?");
        return $stmt->execute([$assessmentId, $courseId]);
    }

    /**
     * Admin CRUD: Save an MCQ question.
     *
     * @param array<string, mixed> $data
     */
    public function saveQuestion(array $data): int|false
    {
        if (!$this->db) {
            return false;
        }
        $id = (int)($data['id'] ?? 0);
        $assessmentId = (int)($data['assessment_id'] ?? 0);
        $text = trim((string)($data['question_text'] ?? ''));
        $options = $data['options'] ?? [];
        if (is_string($options)) {
            $options = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $options) ?: [])));
        }
        if ($assessmentId <= 0 || $text === '' || count($options) < 2) {
            return false;
        }
        $correctIdx = max(0, min(count($options) - 1, (int)($data['correct_option_index'] ?? 0)));
        $points = max(1, (int)($data['points'] ?? 1));
        $explanation = trim((string)($data['explanation'] ?? ''));

        if ($id > 0) {
            $stmt = $this->db->prepare("
                UPDATE assessment_questions
                SET question_text = ?, options_json = ?, correct_option_index = ?, explanation = ?, points = ?
                WHERE id = ? AND assessment_id = ?
            ");
            $ok = $stmt->execute([$text, json_encode(array_values($options)), $correctIdx, $explanation, $points, $id, $assessmentId]);
            return $ok ? $id : false;
        }

        $nextOrder = (int)$this->db->query("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM assessment_questions WHERE assessment_id = {$assessmentId}")->fetchColumn();
        $stmt = $this->db->prepare("
            INSERT INTO assessment_questions (assessment_id, question_text, question_type, options_json, correct_option_index, explanation, points, sort_order)
            VALUES (?, ?, 'mcq', ?, ?, ?, ?, ?)
        ");
        $ok = $stmt->execute([$assessmentId, $text, json_encode(array_values($options)), $correctIdx, $explanation, $points, $nextOrder]);
        return $ok ? (int)$this->db->lastInsertId() : false;
    }

    public function deleteQuestion(int $questionId, int $assessmentId): bool
    {
        if (!$this->db) {
            return false;
        }
        $stmt = $this->db->prepare("DELETE FROM assessment_questions WHERE id = ? AND assessment_id = ?");
        return $stmt->execute([$questionId, $assessmentId]);
    }
}
