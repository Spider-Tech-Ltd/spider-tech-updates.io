<?php

/**
 * AdminLmsController - Extends the existing Admin Console with full
 * Course, Curriculum, Resource, Assessment, Enrollment, and Audit Log management.
 */
class AdminLmsController extends AdminBaseController
{
    private CourseModel $courseModel;
    private EnrollmentModel $enrollmentModel;
    private AssessmentModel $assessmentModel;

    public function __construct()
    {
        parent::__construct();
        $this->courseModel     = new CourseModel($this->db);
        $this->enrollmentModel = new EnrollmentModel($this->db);
        $this->assessmentModel = new AssessmentModel($this->db);
    }

    /**
     * Course Catalogue & Lifecycle Console (/admin/lms/courses)
     */
    public function courses(): void
    {
        $this->requireRole(['Super Admin', 'Admin', 'Editor', 'Moderator']);

        $rawStatus = trim((string)($_GET['status'] ?? 'all'));
        $statusFilter = in_array($rawStatus, ['all', 'published', 'draft', 'archived'], true) ? $rawStatus : 'all';
        $search = trim((string)($_GET['q'] ?? ''));
        $courses = $this->courseModel->getAllCoursesForAdmin($statusFilter, $search);

        $allCourses = ($statusFilter === 'all' && $search === '')
            ? $courses
            : $this->courseModel->getAllCoursesForAdmin('all', '');

        $courseStats = [
            'total_courses'     => count($allCourses),
            'published_courses' => 0,
            'total_lessons'     => 0,
            'active_learners'   => 0,
        ];
        foreach ($allCourses as $c) {
            if (($c['course_status'] ?? 'published') === 'published') {
                $courseStats['published_courses']++;
            }
            $courseStats['total_lessons'] += (int)($c['lesson_count'] ?? 0);
            $courseStats['active_learners'] += (int)($c['active_learners'] ?? 0);
        }

        $flashSuccess = $_SESSION['admin_lms_success'] ?? '';
        $flashError   = $_SESSION['admin_lms_error'] ?? '';
        unset($_SESSION['admin_lms_success'], $_SESSION['admin_lms_error']);

        $this->renderAdmin('lms_courses', [
            'courses'        => $courses,
            'stats'          => $courseStats,
            'current_status' => $statusFilter,
            'search_query'   => $search,
            'flash_success'  => $flashSuccess,
            'flash_error'    => $flashError,
            'csrf_token'     => CSRF::generateToken(),
        ]);
    }

    /**
     * Quick Course Status Change (published / draft / archived)
     */
    public function setCourseStatus(): void
    {
        $this->requireRole(['Super Admin', 'Admin', 'Editor']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('admin/lms/courses');
        }
        $this->requireAdminCsrf();

        $courseId = (int)($_POST['course_id'] ?? 0);
        $status   = trim((string)($_POST['course_status'] ?? ''));

        if ($courseId > 0 && $this->courseModel->setCourseStatus($courseId, $status)) {
            $this->auditLog('course.status_change', 'course', $courseId, ['status' => $status]);
            $_SESSION['admin_lms_success'] = "Course status updated to '{$status}'.";
        } else {
            $_SESSION['admin_lms_error'] = 'Failed to update course status.';
        }
        $this->redirect('admin/lms/courses');
    }

    /**
     * Course Curriculum Studio (/admin/lms/course/{id}/curriculum)
     */
    public function curriculum(string $id = ''): void
    {
        $this->requireRole(['Super Admin', 'Admin', 'Editor']);
        $courseId = (int)$id;
        $course = $this->courseModel->getCourseById($courseId);
        if (!$course) {
            $_SESSION['admin_lms_error'] = 'Course not found.';
            $this->redirect('admin/lms/courses');
        }

        $modules   = $this->courseModel->getCurriculumTree($courseId, false);
        $resources = $this->courseModel->getResources($courseId);
        $objectives = json_decode((string)($course['learning_objectives'] ?? '[]'), true);
        if (!is_array($objectives)) {
            $objectives = [];
        }

        $flashSuccess = $_SESSION['admin_lms_success'] ?? '';
        $flashError   = $_SESSION['admin_lms_error'] ?? '';
        unset($_SESSION['admin_lms_success'], $_SESSION['admin_lms_error']);

        $this->renderAdmin('lms_curriculum', [
            'course'           => $course,
            'modules'          => $modules,
            'resources'        => $resources,
            'objectives_text'  => implode("\n", array_map('strval', $objectives)),
            'flash_success'    => $flashSuccess,
            'flash_error'      => $flashError,
            'csrf_token'       => CSRF::generateToken(),
        ]);
    }

    /**
     * Save Course LMS Metadata (POST /admin/lms/course/save)
     */
    public function saveCourse(): void
    {
        $this->requireRole(['Super Admin', 'Admin', 'Editor']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('admin/lms/courses');
        }
        $this->requireAdminCsrf();

        $courseId = (int)($_POST['course_id'] ?? 0);
        if ($courseId <= 0) {
            $_SESSION['admin_lms_error'] = 'Invalid course ID.';
            $this->redirect('admin/lms/courses');
        }

        $feeNaira = isset($_POST['payment_amount_naira']) && is_numeric($_POST['payment_amount_naira'])
            ? max(0.0, (float)$_POST['payment_amount_naira'])
            : 0.0;

        $payload = $_POST;
        $payload['payment_amount_kobo'] = PaystackService::nairaToKobo($feeNaira);

        if ($this->courseModel->updateCourseMetadata($courseId, $payload)) {
            $this->auditLog('course.update', 'course', $courseId, [
                'name'   => $_POST['training_name'] ?? '',
                'status' => $_POST['course_status'] ?? 'published',
            ]);
            $_SESSION['admin_lms_success'] = 'Course details updated successfully.';
        } else {
            $_SESSION['admin_lms_error'] = 'Failed to update course details.';
        }

        $this->redirect('admin/lms/course/' . $courseId . '/curriculum');
    }

    /**
     * Save Module (POST /admin/lms/module/save)
     */
    public function saveModule(): void
    {
        $this->requireRole(['Super Admin', 'Admin', 'Editor']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('admin/lms/courses');
        }
        $this->requireAdminCsrf();

        $courseId = (int)($_POST['course_id'] ?? 0);
        $modId = $this->courseModel->saveModule($_POST);

        if ($modId) {
            $action = !empty($_POST['id']) ? 'module.update' : 'module.create';
            $this->auditLog($action, 'course_module', $modId, ['course_id' => $courseId, 'title' => $_POST['title'] ?? '']);
            $_SESSION['admin_lms_success'] = 'Module saved successfully.';
        } else {
            $_SESSION['admin_lms_error'] = 'Could not save module. Ensure title is filled.';
        }

        $this->redirect('admin/lms/course/' . $courseId . '/curriculum');
    }

    /**
     * Reorder Modules (POST /admin/lms/module/reorder)
     */
    public function reorderModules(): void
    {
        $this->requireRole(['Super Admin', 'Admin', 'Editor']);
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
            exit();
        }
        $this->requireAdminCsrf();

        $courseId = (int)($_POST['course_id'] ?? 0);
        $orderRaw = (string)($_POST['order'] ?? '');
        $ids = array_values(array_filter(array_map('intval', explode(',', $orderRaw)), static fn($v) => $v > 0));

        $ok = $courseId > 0 && $this->courseModel->reorderModules($courseId, $ids);
        if ($ok) {
            $this->auditLog('module.reorder', 'course', $courseId, ['order' => $ids]);
        }
        echo json_encode(['status' => $ok ? 'success' : 'error']);
        exit();
    }

    /**
     * Delete Module (POST /admin/lms/module/delete)
     */
    public function deleteModule(): void
    {
        $this->requireRole(['Super Admin', 'Admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('admin/lms/courses');
        }
        $this->requireAdminCsrf();

        $courseId = (int)($_POST['course_id'] ?? 0);
        $moduleId = (int)($_POST['module_id'] ?? 0);

        if ($this->courseModel->deleteModule($moduleId, $courseId)) {
            $this->auditLog('module.delete', 'course_module', $moduleId, ['course_id' => $courseId]);
            $_SESSION['admin_lms_success'] = 'Module removed.';
        } else {
            $_SESSION['admin_lms_error'] = 'Could not delete module.';
        }
        $this->redirect('admin/lms/course/' . $courseId . '/curriculum');
    }

    /**
     * Save Lesson with Safe Structured Content Blocks (POST /admin/lms/lesson/save)
     */
    public function saveLesson(): void
    {
        $this->requireRole(['Super Admin', 'Admin', 'Editor']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('admin/lms/courses');
        }
        $this->requireAdminCsrf();

        $courseId = (int)($_POST['course_id'] ?? 0);
        $payload = $_POST;

        // Allow convenient plain paragraphs input OR structured JSON blocks
        $blocksJsonRaw = trim((string)($_POST['content_blocks_json'] ?? ''));
        if ($blocksJsonRaw !== '') {
            $decoded = json_decode($blocksJsonRaw, true);
            $payload['content_blocks'] = is_array($decoded) ? $decoded : [];
        } else {
            $bodyText = trim((string)($_POST['lesson_body_text'] ?? ''));
            $blocks = [];
            if ($bodyText !== '') {
                foreach (preg_split('/\R{2,}/', $bodyText) ?: [] as $para) {
                    $para = trim($para);
                    if ($para !== '') {
                        $blocks[] = ['type' => 'paragraph', 'text' => $para];
                    }
                }
            }
            $payload['content_blocks'] = $blocks;
        }

        $lessonId = $this->courseModel->saveLesson($payload);
        if ($lessonId) {
            $action = !empty($_POST['id']) ? 'lesson.update' : 'lesson.create';
            $this->auditLog($action, 'course_lesson', $lessonId, ['course_id' => $courseId, 'title' => $_POST['title'] ?? '']);
            $_SESSION['admin_lms_success'] = 'Lesson saved safely.';
        } else {
            $_SESSION['admin_lms_error'] = 'Could not save lesson. Check required fields.';
        }

        $this->redirect('admin/lms/course/' . $courseId . '/curriculum');
    }

    /**
     * Reorder Lessons (POST /admin/lms/lesson/reorder)
     */
    public function reorderLessons(): void
    {
        $this->requireRole(['Super Admin', 'Admin', 'Editor']);
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['status' => 'error']);
            exit();
        }
        $this->requireAdminCsrf();

        $moduleId = (int)($_POST['module_id'] ?? 0);
        $orderRaw = (string)($_POST['order'] ?? '');
        $ids = array_values(array_filter(array_map('intval', explode(',', $orderRaw)), static fn($v) => $v > 0));

        $ok = $moduleId > 0 && $this->courseModel->reorderLessons($moduleId, $ids);
        if ($ok) {
            $this->auditLog('lesson.reorder', 'course_module', $moduleId, ['order' => $ids]);
        }
        echo json_encode(['status' => $ok ? 'success' : 'error']);
        exit();
    }

    /**
     * Delete Lesson (POST /admin/lms/lesson/delete)
     */
    public function deleteLesson(): void
    {
        $this->requireRole(['Super Admin', 'Admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('admin/lms/courses');
        }
        $this->requireAdminCsrf();

        $courseId = (int)($_POST['course_id'] ?? 0);
        $lessonId = (int)($_POST['lesson_id'] ?? 0);

        if ($this->courseModel->deleteLesson($lessonId, $courseId)) {
            $this->auditLog('lesson.delete', 'course_lesson', $lessonId, ['course_id' => $courseId]);
            $_SESSION['admin_lms_success'] = 'Lesson deleted.';
        } else {
            $_SESSION['admin_lms_error'] = 'Could not delete lesson.';
        }
        $this->redirect('admin/lms/course/' . $courseId . '/curriculum');
    }

    /**
     * Add Course / Lesson Resource (File Upload or External Link)
     */
    public function saveResource(): void
    {
        $this->requireRole(['Super Admin', 'Admin', 'Editor']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('admin/lms/courses');
        }
        $this->requireAdminCsrf();

        $courseId = (int)($_POST['course_id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $type = trim((string)($_POST['resource_type'] ?? 'link'));

        if ($courseId <= 0 || $title === '') {
            $_SESSION['admin_lms_error'] = 'Resource title is required.';
            $this->redirect('admin/lms/course/' . $courseId . '/curriculum');
        }

        $filePath = null;
        $fileSize = null;
        $externalUrl = null;

        if ($type === 'link') {
            $externalUrl = Security::sanitizeExternalUrl((string)($_POST['external_url'] ?? ''));
            if ($externalUrl === null) {
                $_SESSION['admin_lms_error'] = 'Please provide a valid http(s) URL for external resources.';
                $this->redirect('admin/lms/course/' . $courseId . '/curriculum');
            }
        } else {
            if (empty($_FILES['resource_file'])) {
                $_SESSION['admin_lms_error'] = 'Please attach a file to upload.';
                $this->redirect('admin/lms/course/' . $courseId . '/curriculum');
            }
            $check = Security::validateUploadedFile($_FILES['resource_file'], ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'csv', 'txt', 'zip', 'docx', 'xlsx'], 15728640);
            if (!$check['ok']) {
                $_SESSION['admin_lms_error'] = (string)$check['error'];
                $this->redirect('admin/lms/course/' . $courseId . '/curriculum');
            }

            $targetDir = ROOT_PATH . '/storage/course_resources';
            if (!is_dir($targetDir)) {
                @mkdir($targetDir, 0755, true);
            }
            $safeName = 'res_' . $courseId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $check['ext'];
            if (!move_uploaded_file((string)$_FILES['resource_file']['tmp_name'], $targetDir . '/' . $safeName)) {
                $_SESSION['admin_lms_error'] = 'Failed to store uploaded file.';
                $this->redirect('admin/lms/course/' . $courseId . '/curriculum');
            }
            $filePath = 'storage/course_resources/' . $safeName;
            $fileSize = (int)($_FILES['resource_file']['size'] ?? 0);
        }

        $resId = $this->courseModel->addResource([
            'course_id'       => $courseId,
            'lesson_id'       => !empty($_POST['lesson_id']) ? (int)$_POST['lesson_id'] : null,
            'title'           => $title,
            'description'     => trim((string)($_POST['description'] ?? '')),
            'resource_type'   => $type,
            'file_path'       => $filePath,
            'external_url'    => $externalUrl,
            'file_size_bytes' => $fileSize,
        ]);

        if ($resId) {
            $this->auditLog('resource.create', 'course_resource', $resId, ['course_id' => $courseId, 'title' => $title]);
            $_SESSION['admin_lms_success'] = 'Resource added successfully.';
        } else {
            $_SESSION['admin_lms_error'] = 'Could not save resource.';
        }

        $this->redirect('admin/lms/course/' . $courseId . '/curriculum');
    }

    public function deleteResource(): void
    {
        $this->requireRole(['Super Admin', 'Admin', 'Editor']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('admin/lms/courses');
        }
        $this->requireAdminCsrf();

        $courseId = (int)($_POST['course_id'] ?? 0);
        $resourceId = (int)($_POST['resource_id'] ?? 0);

        if ($this->courseModel->deleteResource($resourceId, $courseId)) {
            $this->auditLog('resource.delete', 'course_resource', $resourceId, ['course_id' => $courseId]);
            $_SESSION['admin_lms_success'] = 'Resource removed.';
        } else {
            $_SESSION['admin_lms_error'] = 'Could not remove resource.';
        }
        $this->redirect('admin/lms/course/' . $courseId . '/curriculum');
    }

    /**
     * Course Assessments & Questions Manager (/admin/lms/course/{id}/assessments)
     */
    public function assessments(string $id = ''): void
    {
        $this->requireRole(['Super Admin', 'Admin', 'Editor']);
        $courseId = (int)$id;
        $course = $this->courseModel->getCourseById($courseId);
        if (!$course) {
            $_SESSION['admin_lms_error'] = 'Course not found.';
            $this->redirect('admin/lms/courses');
        }

        $assessments = $this->assessmentModel->getCourseAssessments($courseId);
        foreach ($assessments as &$a) {
            $a['questions'] = $this->assessmentModel->getQuestions((int)$a['id']);
        }
        unset($a);

        $modules = $this->courseModel->getCurriculumTree($courseId, false);
        $flashSuccess = $_SESSION['admin_lms_success'] ?? '';
        $flashError   = $_SESSION['admin_lms_error'] ?? '';
        unset($_SESSION['admin_lms_success'], $_SESSION['admin_lms_error']);

        $this->renderAdmin('lms_assessments', [
            'course'        => $course,
            'assessments'   => $assessments,
            'modules'       => $modules,
            'flash_success' => $flashSuccess,
            'flash_error'   => $flashError,
            'csrf_token'    => CSRF::generateToken(),
        ]);
    }

    public function saveAssessment(): void
    {
        $this->requireRole(['Super Admin', 'Admin', 'Editor']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('admin/lms/courses');
        }
        $this->requireAdminCsrf();

        $courseId = (int)($_POST['course_id'] ?? 0);
        $assessId = $this->assessmentModel->saveAssessment($_POST);
        if ($assessId) {
            $this->auditLog('assessment.save', 'course_assessment', $assessId, ['course_id' => $courseId, 'title' => $_POST['title'] ?? '']);
            $_SESSION['admin_lms_success'] = 'Assessment saved successfully.';
        } else {
            $_SESSION['admin_lms_error'] = 'Failed to save assessment.';
        }
        $this->redirect('admin/lms/course/' . $courseId . '/assessments');
    }

    public function deleteAssessment(): void
    {
        $this->requireRole(['Super Admin', 'Admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('admin/lms/courses');
        }
        $this->requireAdminCsrf();

        $courseId = (int)($_POST['course_id'] ?? 0);
        $assessmentId = (int)($_POST['assessment_id'] ?? 0);
        if ($this->assessmentModel->deleteAssessment($assessmentId, $courseId)) {
            $this->auditLog('assessment.delete', 'course_assessment', $assessmentId, ['course_id' => $courseId]);
            $_SESSION['admin_lms_success'] = 'Assessment deleted.';
        } else {
            $_SESSION['admin_lms_error'] = 'Failed to delete assessment.';
        }
        $this->redirect('admin/lms/course/' . $courseId . '/assessments');
    }

    public function saveQuestion(): void
    {
        $this->requireRole(['Super Admin', 'Admin', 'Editor']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('admin/lms/courses');
        }
        $this->requireAdminCsrf();

        $courseId = (int)($_POST['course_id'] ?? 0);
        $qId = $this->assessmentModel->saveQuestion($_POST);
        if ($qId) {
            $this->auditLog('question.save', 'assessment_question', $qId, ['assessment_id' => $_POST['assessment_id'] ?? 0]);
            $_SESSION['admin_lms_success'] = 'Question saved.';
        } else {
            $_SESSION['admin_lms_error'] = 'Question requires text and at least 2 answer options.';
        }
        $this->redirect('admin/lms/course/' . $courseId . '/assessments');
    }

    public function deleteQuestion(): void
    {
        $this->requireRole(['Super Admin', 'Admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('admin/lms/courses');
        }
        $this->requireAdminCsrf();

        $courseId = (int)($_POST['course_id'] ?? 0);
        $questionId = (int)($_POST['question_id'] ?? 0);
        $assessmentId = (int)($_POST['assessment_id'] ?? 0);
        if ($this->assessmentModel->deleteQuestion($questionId, $assessmentId)) {
            $this->auditLog('question.delete', 'assessment_question', $questionId, ['assessment_id' => $assessmentId]);
            $_SESSION['admin_lms_success'] = 'Question deleted.';
        } else {
            $_SESSION['admin_lms_error'] = 'Could not delete question.';
        }
        $this->redirect('admin/lms/course/' . $courseId . '/assessments');
    }

    /**
     * Learner Enrollments, Payments & Progress Monitor (/admin/lms/enrollments)
     */
    public function enrollments(): void
    {
        $this->requireRole(['Super Admin', 'Admin', 'Editor', 'Moderator']);

        $courseFilter = isset($_GET['course']) && ctype_digit((string)$_GET['course']) ? (int)$_GET['course'] : null;
        $rawStatus = trim((string)($_GET['status'] ?? 'all'));
        $statusFilter = in_array($rawStatus, ['all', 'active', 'completed', 'pending', 'cancelled'], true) ? $rawStatus : 'all';
        $search = trim((string)($_GET['q'] ?? ''));

        $enrollments = $this->enrollmentModel->getAdminEnrollments($courseFilter, $statusFilter, $search);
        $courses = $this->courseModel->getAllCoursesForAdmin('all', '');

        $allEnrollments = ($courseFilter === null && $statusFilter === 'all' && $search === '')
            ? $enrollments
            : $this->enrollmentModel->getAdminEnrollments(null, 'all', '');

        $enrollmentStats = [
            'total_enrollments'     => count($allEnrollments),
            'active_learners'       => 0,
            'completed_courses'     => 0,
            'verified_revenue_kobo' => 0,
            'paid_count'            => 0,
        ];
        foreach ($allEnrollments as $enr) {
            $st = (string)($enr['enrollment_status'] ?? '');
            if ($st === 'active') {
                $enrollmentStats['active_learners']++;
            } elseif ($st === 'completed') {
                $enrollmentStats['completed_courses']++;
            }
            if (($enr['payment_status'] ?? '') === 'success') {
                $enrollmentStats['verified_revenue_kobo'] += (int)($enr['amount_paid'] ?? 0);
                $enrollmentStats['paid_count']++;
            }
        }

        $flashSuccess = $_SESSION['admin_lms_success'] ?? '';
        $flashError   = $_SESSION['admin_lms_error'] ?? '';
        unset($_SESSION['admin_lms_success'], $_SESSION['admin_lms_error']);

        $this->renderAdmin('lms_enrollments', [
            'enrollments'    => $enrollments,
            'stats'          => $enrollmentStats,
            'courses'        => $courses,
            'current_course' => $courseFilter,
            'current_status' => $statusFilter,
            'search_query'   => $search,
            'flash_success'  => $flashSuccess,
            'flash_error'    => $flashError,
            'csrf_token'     => CSRF::generateToken(),
        ]);
    }

    /**
     * Admin Enrollment Status Override (POST /admin/lms/enrollment/status)
     */
    public function updateEnrollmentStatus(): void
    {
        $this->requireRole(['Super Admin', 'Admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('admin/lms/enrollments');
        }
        $this->requireAdminCsrf();

        $enrollmentId = (int)($_POST['enrollment_id'] ?? 0);
        $newStatus    = trim((string)($_POST['enrollment_status'] ?? ''));

        if ($enrollmentId > 0 && $this->enrollmentModel->updateEnrollmentStatus($enrollmentId, $newStatus)) {
            $this->auditLog('enrollment.status_change', 'course_enrollment', $enrollmentId, ['new_status' => $newStatus]);
            $_SESSION['admin_lms_success'] = "Enrollment #{$enrollmentId} updated to '{$newStatus}'.";
        } else {
            $_SESSION['admin_lms_error'] = 'Could not update enrollment status.';
        }
        $this->redirect('admin/lms/enrollments');
    }

    /**
     * Administrative Audit Log Viewer (/admin/lms/audit-logs)
     */
    public function auditLogs(): void
    {
        $this->requireRole(['Super Admin', 'Admin']);
        $auditModel = new AuditLogModel($this->db);
        $logs = $auditModel->getRecentLogs(150);

        $this->renderAdmin('lms_audit_logs', [
            'logs' => $logs,
        ]);
    }
}
