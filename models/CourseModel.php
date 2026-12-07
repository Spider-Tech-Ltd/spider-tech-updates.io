<?php

/**
 * CourseModel - Manages structured courses, modules, lessons, and resources
 * Extends `trainings_tb` non-destructively with curriculum tables.
 */
class CourseModel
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
     * Fetch published courses/trainings for the public catalogue with optional filters.
     * Gracefully degrades if LMS columns or tables have not yet been migrated.
     *
     * @param array<string, string> $filters
     * @return array<int, array<string, mixed>>
     */
    public function getPublishedCatalogue(array $filters = []): array
    {
        if (!$this->db) {
            return [];
        }

        $where = ["(t.course_status = 'published' OR t.course_status IS NULL)"];
        $params = [];

        if (!empty($filters['level']) && $filters['level'] !== 'all') {
            $where[] = "t.skill_level = :level";
            $params[':level'] = $filters['level'];
        }
        if (!empty($filters['mode']) && $filters['mode'] === 'online') {
            $where[] = "t.is_online_course = 1";
        } elseif (!empty($filters['mode']) && $filters['mode'] === 'cohort') {
            $where[] = "t.is_online_course = 0";
        }
        if (!empty($filters['q'])) {
            $where[] = "(t.training_name LIKE :q OR t.training_description LIKE :q)";
            $params[':q'] = '%' . trim($filters['q']) . '%';
        }

        $whereSql = implode(' AND ', $where);

        try {
            $sql = "SELECT t.*,
                           (SELECT COUNT(*) FROM course_modules cm WHERE cm.course_id = t.id AND cm.is_published = 1) AS module_count,
                           (SELECT COUNT(*) FROM course_lessons cl WHERE cl.course_id = t.id AND cl.is_published = 1) AS lesson_count
                    FROM trainings_tb t
                    WHERE {$whereSql}
                    ORDER BY t.is_online_course DESC, t.sort_order ASC, t.id DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            // Safe fallback before LMS migration runs
            try {
                $stmt = $this->db->query("SELECT * FROM trainings_tb WHERE show_on_home = 1 ORDER BY sort_order ASC, id DESC");
                return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            } catch (Throwable $e2) {
                error_log('CourseModel::getPublishedCatalogue error: ' . $e2->getMessage());
                return [];
            }
        }
    }

    /**
     * Fetch a course by slug (public pages enforce published unless $includeAll is true).
     */
    public function getCourseBySlug(string $slug, bool $includeAll = false): ?array
    {
        if (!$this->db || trim($slug) === '') {
            return null;
        }
        try {
            $statusClause = $includeAll ? '' : " AND (course_status = 'published' OR course_status IS NULL)";
            $stmt = $this->db->prepare("SELECT * FROM trainings_tb WHERE slug = ? {$statusClause} LIMIT 1");
            $stmt->execute([trim($slug)]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log('CourseModel::getCourseBySlug error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Fetch a course by numeric ID.
     */
    public function getCourseById(int $courseId): ?array
    {
        if (!$this->db || $courseId <= 0) {
            return null;
        }
        try {
            $stmt = $this->db->prepare("SELECT * FROM trainings_tb WHERE id = ? LIMIT 1");
            $stmt->execute([$courseId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log('CourseModel::getCourseById error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Fetch full curriculum tree: modules -> lessons (with optional assessment linkage).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCurriculumTree(int $courseId, bool $publishedOnly = true): array
    {
        if (!$this->db || $courseId <= 0) {
            return [];
        }
        try {
            $modFilter = $publishedOnly ? ' AND is_published = 1' : '';
            $mStmt = $this->db->prepare("SELECT * FROM course_modules WHERE course_id = ? {$modFilter} ORDER BY sort_order ASC, id ASC");
            $mStmt->execute([$courseId]);
            $modules = $mStmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($modules)) {
                return [];
            }

            $lesFilter = $publishedOnly ? ' AND cl.is_published = 1' : '';
            $lStmt = $this->db->prepare("
                SELECT cl.*, ca.id AS assessment_id, ca.title AS assessment_title, ca.passing_score_percent AS assessment_pass_score
                FROM course_lessons cl
                LEFT JOIN course_assessments ca ON ca.lesson_id = cl.id AND ca.is_published = 1
                WHERE cl.course_id = ? {$lesFilter}
                ORDER BY cl.sort_order ASC, cl.id ASC
            ");
            $lStmt->execute([$courseId]);
            $lessons = $lStmt->fetchAll(PDO::FETCH_ASSOC);

            $byModule = [];
            foreach ($lessons as $lesson) {
                $byModule[(int)$lesson['module_id']][] = $lesson;
            }

            foreach ($modules as &$mod) {
                $mod['lessons'] = $byModule[(int)$mod['id']] ?? [];
            }
            unset($mod);

            return $modules;
        } catch (Throwable $e) {
            error_log('CourseModel::getCurriculumTree error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Flatten all published lessons in display order for prev/next navigation.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getOrderedLessons(int $courseId, bool $publishedOnly = true): array
    {
        $tree = $this->getCurriculumTree($courseId, $publishedOnly);
        $flat = [];
        foreach ($tree as $mod) {
            foreach ($mod['lessons'] as $lesson) {
                $lesson['module_title'] = $mod['title'];
                $flat[] = $lesson;
            }
        }
        return $flat;
    }

    /**
     * Fetch a single lesson by course ID and lesson slug.
     */
    public function getLessonBySlug(int $courseId, string $lessonSlug, bool $publishedOnly = true): ?array
    {
        if (!$this->db) {
            return null;
        }
        try {
            $pubClause = $publishedOnly ? ' AND cl.is_published = 1' : '';
            $stmt = $this->db->prepare("
                SELECT cl.*, cm.title AS module_title, cm.module_code,
                       ca.id AS assessment_id, ca.title AS assessment_title, ca.passing_score_percent AS assessment_pass_score
                FROM course_lessons cl
                JOIN course_modules cm ON cm.id = cl.module_id
                LEFT JOIN course_assessments ca ON ca.lesson_id = cl.id AND ca.is_published = 1
                WHERE cl.course_id = ? AND cl.slug = ? {$pubClause}
                LIMIT 1
            ");
            $stmt->execute([$courseId, $lessonSlug]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log('CourseModel::getLessonBySlug error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Fetch a lesson by ID.
     */
    public function getLessonById(int $lessonId): ?array
    {
        if (!$this->db || $lessonId <= 0) {
            return null;
        }
        try {
            $stmt = $this->db->prepare("SELECT * FROM course_lessons WHERE id = ? LIMIT 1");
            $stmt->execute([$lessonId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Fetch downloadable / external resources for a course or lesson.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getResources(int $courseId, ?int $lessonId = null): array
    {
        if (!$this->db) {
            return [];
        }
        try {
            if ($lessonId !== null) {
                $stmt = $this->db->prepare("
                    SELECT * FROM course_resources
                    WHERE course_id = ? AND (lesson_id = ? OR lesson_id IS NULL)
                    ORDER BY lesson_id DESC, sort_order ASC, id ASC
                ");
                $stmt->execute([$courseId, $lessonId]);
            } else {
                $stmt = $this->db->prepare("SELECT * FROM course_resources WHERE course_id = ? ORDER BY sort_order ASC, id ASC");
                $stmt->execute([$courseId]);
            }
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Fetch a single resource by ID.
     */
    public function getResourceById(int $resourceId): ?array
    {
        if (!$this->db || $resourceId <= 0) {
            return null;
        }
        try {
            $stmt = $this->db->prepare("SELECT * FROM course_resources WHERE id = ? LIMIT 1");
            $stmt->execute([$resourceId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * List all courses for the Admin LMS console with stats.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAllCoursesForAdmin(string $statusFilter = 'all', string $search = ''): array
    {
        if (!$this->db) {
            return [];
        }
        $where = [];
        $params = [];

        if (in_array($statusFilter, ['published', 'draft', 'archived'], true)) {
            $where[] = "t.course_status = :status";
            $params[':status'] = $statusFilter;
        }
        if ($search !== '') {
            $where[] = "(t.training_name LIKE :q OR t.slug LIKE :q)";
            $params[':q'] = '%' . $search . '%';
        }
        $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        try {
            $sql = "SELECT t.*,
                           (SELECT COUNT(*) FROM course_modules cm WHERE cm.course_id = t.id) AS module_count,
                           (SELECT COUNT(*) FROM course_lessons cl WHERE cl.course_id = t.id) AS lesson_count,
                           (SELECT COUNT(*) FROM course_assessments ca WHERE ca.course_id = t.id) AS assessment_count,
                           (SELECT COUNT(*) FROM course_enrollments ce WHERE ce.course_id = t.id AND ce.enrollment_status IN ('active','completed')) AS active_learners
                    FROM trainings_tb t
                    {$whereSql}
                    ORDER BY t.is_online_course DESC, t.sort_order ASC, t.id DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('CourseModel::getAllCoursesForAdmin error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Update LMS course metadata and status.
     *
     * @param array<string, mixed> $data
     */
    public function updateCourseMetadata(int $courseId, array $data): bool
    {
        if (!$this->db || $courseId <= 0) {
            return false;
        }
        $slug = !empty($data['slug']) ? Security::slugify((string)$data['slug']) : Security::slugify((string)($data['training_name'] ?? 'course-' . $courseId));
        $status = in_array($data['course_status'] ?? '', ['published', 'draft', 'archived'], true) ? (string)$data['course_status'] : 'published';
        $level = in_array($data['skill_level'] ?? '', ['Beginner', 'Intermediate', 'Advanced', 'All Levels'], true) ? (string)$data['skill_level'] : 'Beginner';

        $objectives = [];
        if (isset($data['learning_objectives_text'])) {
            $lines = preg_split('/\r\n|\r|\n/', (string)$data['learning_objectives_text']) ?: [];
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line !== '') {
                    $objectives[] = $line;
                }
            }
        } elseif (isset($data['learning_objectives']) && is_array($data['learning_objectives'])) {
            $objectives = $data['learning_objectives'];
        }

        $sql = "UPDATE trainings_tb SET
                    training_name = :name,
                    slug = :slug,
                    course_status = :status,
                    is_online_course = :online,
                    skill_level = :level,
                    duration_label = :duration,
                    learning_format = :format,
                    prerequisites = :prereq,
                    learning_objectives = :objectives,
                    certificate_enabled = :cert,
                    passing_score_percent = :pass_score,
                    training_description = :desc,
                    payments_enabled = :pay_enabled,
                    payment_amount = :pay_amount,
                    registration_available = :reg_avail
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':name'        => trim((string)($data['training_name'] ?? '')),
            ':slug'        => $slug,
            ':status'      => $status,
            ':online'      => !empty($data['is_online_course']) ? 1 : 0,
            ':level'       => $level,
            ':duration'    => trim((string)($data['duration_label'] ?? '')),
            ':format'      => trim((string)($data['learning_format'] ?? 'Self-Paced Online')),
            ':prereq'      => trim((string)($data['prerequisites'] ?? '')),
            ':objectives'  => json_encode($objectives),
            ':cert'        => !empty($data['certificate_enabled']) ? 1 : 0,
            ':pass_score'  => max(1, min(100, (int)($data['passing_score_percent'] ?? 70))),
            ':desc'        => trim((string)($data['training_description'] ?? '')),
            ':pay_enabled' => !empty($data['payments_enabled']) ? 1 : 0,
            ':pay_amount'  => max(0, (int)($data['payment_amount_kobo'] ?? 0)),
            ':reg_avail'   => !empty($data['registration_available']) ? 1 : 0,
            ':id'          => $courseId,
        ]);
    }

    /**
     * Quick status change (published / draft / archived).
     */
    public function setCourseStatus(int $courseId, string $status): bool
    {
        if (!$this->db || !in_array($status, ['published', 'draft', 'archived'], true)) {
            return false;
        }
        $stmt = $this->db->prepare("UPDATE trainings_tb SET course_status = ? WHERE id = ?");
        return $stmt->execute([$status, $courseId]);
    }

    /**
     * Save (create or update) a course module.
     *
     * @param array<string, mixed> $data
     */
    public function saveModule(array $data): int|false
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

        if ($id > 0) {
            $stmt = $this->db->prepare("
                UPDATE course_modules
                SET module_code = ?, title = ?, summary = ?, instructor_notes = ?, sort_order = ?, is_published = ?
                WHERE id = ? AND course_id = ?
            ");
            $ok = $stmt->execute([
                trim((string)($data['module_code'] ?? '')) ?: null,
                $title,
                trim((string)($data['summary'] ?? '')),
                trim((string)($data['instructor_notes'] ?? '')) ?: null,
                (int)($data['sort_order'] ?? 0),
                !empty($data['is_published']) ? 1 : 0,
                $id,
                $courseId,
            ]);
            return $ok ? $id : false;
        }

        $nextOrder = (int)$this->db->query("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM course_modules WHERE course_id = {$courseId}")->fetchColumn();
        $stmt = $this->db->prepare("
            INSERT INTO course_modules (course_id, module_code, title, summary, instructor_notes, sort_order, is_published)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $ok = $stmt->execute([
            $courseId,
            trim((string)($data['module_code'] ?? '')) ?: ('m' . $nextOrder),
            $title,
            trim((string)($data['summary'] ?? '')),
            trim((string)($data['instructor_notes'] ?? '')) ?: null,
            isset($data['sort_order']) && $data['sort_order'] !== '' ? (int)$data['sort_order'] : $nextOrder,
            isset($data['is_published']) ? (!empty($data['is_published']) ? 1 : 0) : 1,
        ]);
        return $ok ? (int)$this->db->lastInsertId() : false;
    }

    /**
     * Reorder modules within a course.
     *
     * @param array<int, int> $orderedIds
     */
    public function reorderModules(int $courseId, array $orderedIds): bool
    {
        if (!$this->db || empty($orderedIds)) {
            return false;
        }
        $stmt = $this->db->prepare("UPDATE course_modules SET sort_order = ? WHERE id = ? AND course_id = ?");
        foreach (array_values($orderedIds) as $idx => $modId) {
            $stmt->execute([$idx + 1, (int)$modId, $courseId]);
        }
        return true;
    }

    public function deleteModule(int $moduleId, int $courseId): bool
    {
        if (!$this->db) {
            return false;
        }
        $stmt = $this->db->prepare("DELETE FROM course_modules WHERE id = ? AND course_id = ?");
        return $stmt->execute([$moduleId, $courseId]);
    }

    /**
     * Save (create or update) a course lesson with sanitized structured content blocks.
     *
     * @param array<string, mixed> $data
     */
    public function saveLesson(array $data): int|false
    {
        if (!$this->db) {
            return false;
        }
        $id = (int)($data['id'] ?? 0);
        $courseId = (int)($data['course_id'] ?? 0);
        $moduleId = (int)($data['module_id'] ?? 0);
        $title = trim((string)($data['title'] ?? ''));

        if ($courseId <= 0 || $moduleId <= 0 || $title === '') {
            return false;
        }

        $allowedTypes = ['text', 'video', 'interactive', 'assessment', 'resource', 'assignment'];
        $lessonType = in_array($data['lesson_type'] ?? '', $allowedTypes, true) ? (string)$data['lesson_type'] : 'text';
        $slug = !empty($data['slug']) ? Security::slugify((string)$data['slug']) : Security::slugify($title);

        $rawBlocks = $data['content_blocks'] ?? [];
        if (is_string($rawBlocks)) {
            $decoded = json_decode($rawBlocks, true);
            $rawBlocks = is_array($decoded) ? $decoded : [];
        }
        $sanitizedBlocks = ContentRenderer::sanitizeBlocks(is_array($rawBlocks) ? $rawBlocks : []);
        $blocksJson = json_encode($sanitizedBlocks);

        $videoUrl = null;
        if (!empty($data['video_url'])) {
            $videoUrl = ContentRenderer::normalizeSafeVideoEmbed((string)$data['video_url']);
        }

        if ($id > 0) {
            $stmt = $this->db->prepare("
                UPDATE course_lessons SET
                    module_id = ?, lesson_code = ?, slug = ?, title = ?, lesson_type = ?,
                    duration_minutes = ?, summary = ?, content_blocks = ?, video_url = ?,
                    instructor_objective = ?, instructor_prompt = ?, instructor_tip = ?,
                    is_preview = ?, is_published = ?, sort_order = ?
                WHERE id = ? AND course_id = ?
            ");
            $ok = $stmt->execute([
                $moduleId,
                trim((string)($data['lesson_code'] ?? '')) ?: null,
                $slug,
                $title,
                $lessonType,
                max(1, (int)($data['duration_minutes'] ?? 15)),
                trim((string)($data['summary'] ?? '')),
                $blocksJson,
                $videoUrl,
                trim((string)($data['instructor_objective'] ?? '')) ?: null,
                trim((string)($data['instructor_prompt'] ?? '')) ?: null,
                trim((string)($data['instructor_tip'] ?? '')) ?: null,
                !empty($data['is_preview']) ? 1 : 0,
                !empty($data['is_published']) ? 1 : 0,
                (int)($data['sort_order'] ?? 1),
                $id,
                $courseId,
            ]);
            return $ok ? $id : false;
        }

        // Ensure unique slug within course
        $chk = $this->db->prepare("SELECT id FROM course_lessons WHERE course_id = ? AND slug = ? LIMIT 1");
        $chk->execute([$courseId, $slug]);
        if ($chk->fetch()) {
            $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 4);
        }

        $nextOrder = (int)$this->db->query("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM course_lessons WHERE module_id = {$moduleId}")->fetchColumn();
        $stmt = $this->db->prepare("
            INSERT INTO course_lessons (
                module_id, course_id, lesson_code, slug, title, lesson_type,
                duration_minutes, summary, content_blocks, video_url,
                instructor_objective, instructor_prompt, instructor_tip,
                is_preview, is_published, sort_order
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $ok = $stmt->execute([
            $moduleId,
            $courseId,
            trim((string)($data['lesson_code'] ?? '')) ?: null,
            $slug,
            $title,
            $lessonType,
            max(1, (int)($data['duration_minutes'] ?? 15)),
            trim((string)($data['summary'] ?? '')),
            $blocksJson,
            $videoUrl,
            trim((string)($data['instructor_objective'] ?? '')) ?: null,
            trim((string)($data['instructor_prompt'] ?? '')) ?: null,
            trim((string)($data['instructor_tip'] ?? '')) ?: null,
            !empty($data['is_preview']) ? 1 : 0,
            isset($data['is_published']) ? (!empty($data['is_published']) ? 1 : 0) : 1,
            isset($data['sort_order']) && $data['sort_order'] !== '' ? (int)$data['sort_order'] : $nextOrder,
        ]);
        return $ok ? (int)$this->db->lastInsertId() : false;
    }

    /**
     * Reorder lessons inside a module.
     *
     * @param array<int, int> $orderedIds
     */
    public function reorderLessons(int $moduleId, array $orderedIds): bool
    {
        if (!$this->db || empty($orderedIds)) {
            return false;
        }
        $stmt = $this->db->prepare("UPDATE course_lessons SET sort_order = ? WHERE id = ? AND module_id = ?");
        foreach (array_values($orderedIds) as $idx => $lessonId) {
            $stmt->execute([$idx + 1, (int)$lessonId, $moduleId]);
        }
        return true;
    }

    public function deleteLesson(int $lessonId, int $courseId): bool
    {
        if (!$this->db) {
            return false;
        }
        $stmt = $this->db->prepare("DELETE FROM course_lessons WHERE id = ? AND course_id = ?");
        return $stmt->execute([$lessonId, $courseId]);
    }

    /**
     * Save a downloadable or external course resource.
     *
     * @param array<string, mixed> $data
     */
    public function addResource(array $data): int|false
    {
        if (!$this->db) {
            return false;
        }
        $allowedTypes = ['pdf', 'file', 'link', 'diagram', 'dataset'];
        $type = in_array($data['resource_type'] ?? '', $allowedTypes, true) ? (string)$data['resource_type'] : 'link';
        $stmt = $this->db->prepare("
            INSERT INTO course_resources (course_id, module_id, lesson_id, title, description, resource_type, file_path, external_url, file_size_bytes, sort_order)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $ok = $stmt->execute([
            (int)$data['course_id'],
            !empty($data['module_id']) ? (int)$data['module_id'] : null,
            !empty($data['lesson_id']) ? (int)$data['lesson_id'] : null,
            trim((string)$data['title']),
            trim((string)($data['description'] ?? '')) ?: null,
            $type,
            $data['file_path'] ?? null,
            $data['external_url'] ?? null,
            isset($data['file_size_bytes']) ? (int)$data['file_size_bytes'] : null,
            (int)($data['sort_order'] ?? 0),
        ]);
        return $ok ? (int)$this->db->lastInsertId() : false;
    }

    public function deleteResource(int $resourceId, int $courseId): bool
    {
        if (!$this->db) {
            return false;
        }
        $res = $this->getResourceById($resourceId);
        if (!$res || (int)$res['course_id'] !== $courseId) {
            return false;
        }
        if (!empty($res['file_path'])) {
            $full = ROOT_PATH . '/' . ltrim((string)$res['file_path'], '/');
            if (is_file($full)) {
                @unlink($full);
            }
        }
        $stmt = $this->db->prepare("DELETE FROM course_resources WHERE id = ? AND course_id = ?");
        return $stmt->execute([$resourceId, $courseId]);
    }
}
