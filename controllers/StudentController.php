<?php

/**
 * StudentController - Learner authentication, course enrollment (free & Paystack),
 * learner dashboard, protected lesson player, server-side progress tracking,
 * assessments, protected resources, and completion certificates.
 */
class StudentController extends BaseController
{
    private CourseModel $courseModel;
    private EnrollmentModel $enrollmentModel;
    private AssessmentModel $assessmentModel;
    private AuthModel $authModel;
    private RateLimiter $rateLimiter;

    public function __construct()
    {
        parent::__construct();
        $this->courseModel     = new CourseModel($this->db);
        $this->enrollmentModel = new EnrollmentModel($this->db);
        $this->assessmentModel = new AssessmentModel($this->db);
        $this->authModel       = new AuthModel($this->db);
        $this->rateLimiter     = new RateLimiter();
    }

    /**
     * Require authenticated active learner session.
     */
    private function requireLearnerAuth(?string $returnTo = null): int
    {
        if (!$this->isLoggedIn()) {
            if ($this->isAjax()) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode(['ok' => false, 'message' => 'Authentication required. Please sign in.']);
                exit();
            }
            $qs = $returnTo ? ('?return_to=' . urlencode($returnTo)) : '';
            header('Location: ' . BASE_URL . '/student/login' . $qs);
            exit();
        }
        return (int)$_SESSION['member_id'];
    }

    /**
     * Learner Sign-In (reuses existing `members` table)
     */
    public function login(): void
    {
        $returnTo = Security::sanitizeLocalRedirect($_GET['return_to'] ?? $_POST['return_to'] ?? null);
        if ($this->isLoggedIn()) {
            $this->redirect($returnTo ?: 'student/dashboard');
        }

        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Security::validateCsrfRequest()) {
                $error = 'Invalid or expired security token. Please refresh and try again.';
            } else {
                $ip = Security::getClientIp();
                $limit = $this->rateLimiter->attempt('student_login', $ip, 10, 900);
                if (!$limit['allowed']) {
                    $mins = (int)ceil($limit['retry_after'] / 60);
                    $error = "Too many login attempts. Please wait {$mins} minute(s) before trying again.";
                } else {
                    $email = strtolower(trim((string)($_POST['email'] ?? '')));
                    $password = (string)($_POST['password'] ?? '');
                    $member = $email !== '' ? $this->authModel->findByEmail($email) : false;

                    if ($member && password_verify($password, (string)$member['password_hash'])) {
                        if (($member['status'] ?? 'Active') === 'Suspended') {
                            $error = 'Your account is currently suspended. Please contact Spider Technologies support.';
                        } elseif (empty($member['is_verified'])) {
                            $error = 'Please verify your email address before signing in.';
                        } else {
                            $this->rateLimiter->clear('student_login', $ip);
                            Security::regenerateSession();

                            $_SESSION['member_id']      = (int)$member['id'];
                            $_SESSION['member_uuid']    = $member['uuid'];
                            $_SESSION['member_name']    = $member['name'] ?? $member['username'];
                            $_SESSION['member_email']   = $member['email'];
                            $_SESSION['member_status']  = $member['status'] ?? 'Active';
                            $_SESSION['terms_accepted'] = (int)($member['terms_accepted'] ?? 1);

                            $this->redirect($returnTo ?: 'student/dashboard');
                        }
                    } else {
                        $error = 'Incorrect email address or password.';
                    }
                }
            }
        }

        $success = $_SESSION['student_success'] ?? '';
        unset($_SESSION['student_success']);

        $this->render('student/login', [
            'error'      => $error,
            'success'    => $success,
            'return_to'  => $returnTo,
            'csrf_token' => CSRF::generateToken(),
            'og_title'   => 'Learner Sign In',
        ]);
    }

    /**
     * Learner Registration (reuses existing `members` table, prevents duplicate emails)
     */
    public function register(): void
    {
        $returnTo = Security::sanitizeLocalRedirect($_GET['return_to'] ?? $_POST['return_to'] ?? null);
        if ($this->isLoggedIn()) {
            $this->redirect($returnTo ?: 'student/dashboard');
        }

        $error = '';
        $old = ['name' => '', 'email' => '', 'phone' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old['name']  = trim((string)($_POST['name'] ?? ''));
            $old['email'] = strtolower(trim((string)($_POST['email'] ?? '')));
            $old['phone'] = trim((string)($_POST['phone'] ?? ''));
            $password     = (string)($_POST['password'] ?? '');
            $confirm      = (string)($_POST['confirm_password'] ?? '');
            $acceptTerms  = !empty($_POST['accept_terms']);

            if (!Security::validateCsrfRequest()) {
                $error = 'Invalid or expired security token. Please refresh and try again.';
            } else {
                $ip = Security::getClientIp();
                $limit = $this->rateLimiter->attempt('student_register', $ip, 5, 900);
                if (!$limit['allowed']) {
                    $mins = (int)ceil($limit['retry_after'] / 60);
                    $error = "Too many registration attempts. Please try again in {$mins} minute(s).";
                } elseif ($old['name'] === '' || mb_strlen($old['name']) < 2) {
                    $error = 'Please enter your full name.';
                } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
                    $error = 'Please enter a valid email address.';
                } elseif (!Security::isStrongPassword($password)) {
                    $error = 'Password must be at least 8 characters and include uppercase, lowercase, a number, and a special character.';
                } elseif ($password !== $confirm) {
                    $error = 'Passwords do not match.';
                } elseif (!$acceptTerms) {
                    $error = 'You must agree to the learning platform terms of use.';
                } elseif ($this->authModel->findByEmail($old['email'])) {
                    $error = 'An account with this email already exists. Please sign in instead.';
                } else {
                    try {
                        $uuid = Utils::generateUUID();
                        $hash = password_hash($password, PASSWORD_DEFAULT);

                        // Support databases both with and without optional `phone` column
                        try {
                            $stmt = $this->db->prepare("
                                INSERT INTO members (uuid, username, email, phone, password_hash, name, role, is_verified, terms_accepted, status)
                                VALUES (?, ?, ?, ?, ?, ?, 'Learner', 1, 1, 'Active')
                            ");
                            $ok = $stmt->execute([$uuid, $old['email'], $old['email'], $old['phone'] ?: null, $hash, $old['name']]);
                        } catch (PDOException $colEx) {
                            $stmt = $this->db->prepare("
                                INSERT INTO members (uuid, username, email, password_hash, name, role, is_verified, terms_accepted)
                                VALUES (?, ?, ?, ?, ?, 'Learner', 1, 1)
                            ");
                            $ok = $stmt->execute([$uuid, $old['email'], $old['email'], $hash, $old['name']]);
                        }

                        if ($ok) {
                            $memberId = (int)$this->db->lastInsertId();
                            Security::regenerateSession();
                            $_SESSION['member_id']      = $memberId;
                            $_SESSION['member_uuid']    = $uuid;
                            $_SESSION['member_name']    = $old['name'];
                            $_SESSION['member_email']   = $old['email'];
                            $_SESSION['member_status']  = 'Active';
                            $_SESSION['terms_accepted'] = 1;

                            try {
                                $adminModel = new AdminModel();
                                $adminModel->addNotification('New Learner', "{$old['name']} created a learning portal account.", 'admin/lms/enrollments');
                            } catch (Throwable $ne) {
                                error_log('StudentController::register notify error: ' . $ne->getMessage());
                            }

                            $_SESSION['student_success'] = 'Welcome to Spider Technologies Learning Platform! Your account is ready.';
                            $this->redirect($returnTo ?: 'student/dashboard');
                        } else {
                            $error = 'Could not create your account. Please try again.';
                        }
                    } catch (Throwable $e) {
                        error_log('StudentController::register error: ' . $e->getMessage());
                        $error = 'An unexpected error occurred while creating your account.';
                    }
                }
            }
        }

        $this->render('student/register', [
            'error'      => $error,
            'old'        => $old,
            'return_to'  => $returnTo,
            'csrf_token' => CSRF::generateToken(),
            'og_title'   => 'Create Learner Account',
        ]);
    }

    /**
     * Secure learner sign-out
     */
    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'] ?? '/',
                $params['domain'] ?? '',
                (bool)($params['secure'] ?? false),
                (bool)($params['httponly'] ?? true)
            );
        }
        session_destroy();
        $this->redirect('trainings');
    }

    /**
     * Enroll authenticated learner in a course (Free instant activation or Paystack checkout)
     */
    public function enroll(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('trainings');
        }

        $courseId = (int)($_POST['course_id'] ?? 0);
        $course = $this->courseModel->getCourseById($courseId);
        if (!$course || (($course['course_status'] ?? 'published') !== 'published')) {
            $_SESSION['student_error'] = 'The selected course is not currently available for enrollment.';
            $this->redirect('trainings');
        }

        $courseSlug = trim((string)($course['slug'] ?? ''));
        $returnPath = $courseSlug !== '' ? ('trainings/' . $courseSlug) : ('trainings/detail?id=' . $courseId);
        $memberId = $this->requireLearnerAuth($returnPath);

        if (!Security::validateCsrfRequest()) {
            $_SESSION['student_error'] = 'Invalid security token. Please try enrolling again.';
            $this->redirect($returnPath);
        }

        // Check existing active enrollment
        if ($this->enrollmentModel->hasActiveAccess($memberId, $courseId)) {
            $this->redirect('student/course/' . rawurlencode($courseSlug));
        }

        // Authoritative backend fee calculation (never trust frontend POST values)
        $trainingModel = new TrainingModel($this->db);
        $cohortModel = new CohortModel($this->db);
        $activeCohort = $cohortModel->getActiveCohort($courseId);
        $cohortId = $activeCohort ? (int)$activeCohort['id'] : null;
        $feeInfo = $trainingModel->getEffectivePaymentAmount($courseId, $cohortId);

        $paymentsEnabled = !empty($feeInfo['payments_enabled']);
        $requiredAmountKobo = (int)($feeInfo['amount_kobo'] ?? 0);

        // Fetch learner details from DB
        $mStmt = $this->db->prepare("SELECT id, name, email FROM members WHERE id = ? LIMIT 1");
        $mStmt->execute([$memberId]);
        $member = $mStmt->fetch(PDO::FETCH_ASSOC);
        if (!$member) {
            $this->redirect('student/logout');
        }

        // PATH A: Free course enrollment -> activate immediately
        if (!$paymentsEnabled || $requiredAmountKobo <= 0) {
            $enrollmentId = $this->enrollmentModel->enrollFree($memberId, $courseId, $cohortId);
            if ($enrollmentId) {
                try {
                    $adminModel = new AdminModel();
                    $adminModel->addNotification(
                        'New Course Enrollment',
                        "{$member['name']} enrolled in {$course['training_name']}.",
                        'admin/lms/enrollments'
                    );
                } catch (Throwable $ne) {
                    error_log('StudentController::enroll notify error: ' . $ne->getMessage());
                }
                $_SESSION['student_success'] = "You are now enrolled in {$course['training_name']}. Happy learning!";
                $this->redirect('student/course/' . rawurlencode($courseSlug));
            }
            $_SESSION['student_error'] = 'Could not complete enrollment. Please try again.';
            $this->redirect($returnPath);
        }

        // PATH B: Paid course enrollment -> initialize Paystack backend checkout
        $limit = $this->rateLimiter->attempt('student_pay_init', Security::getClientIp(), 10, 900);
        if (!$limit['allowed']) {
            $_SESSION['student_error'] = 'Too many payment attempts. Please wait a few minutes and try again.';
            $this->redirect($returnPath);
        }

        if (!PaystackService::isConfigured()) {
            $_SESSION['student_error'] = 'Online payments are temporarily undergoing maintenance. Please contact support.';
            $this->redirect($returnPath);
        }

        $reference = 'STE_' . $courseId . '_' . $memberId . '_' . time() . '_' . substr(bin2hex(random_bytes(4)), 0, 8);
        $enrollmentId = $this->enrollmentModel->createPendingPaidEnrollment($memberId, $courseId, $reference, $cohortId);

        if (!$enrollmentId) {
            $_SESSION['student_error'] = 'Could not create enrollment record. Please try again.';
            $this->redirect($returnPath);
        }

        $initPayload = [
            'email'        => (string)$member['email'],
            'amount'       => $requiredAmountKobo,
            'reference'    => $reference,
            'callback_url' => BASE_URL . '/trainings/payment/callback',
            'metadata'     => [
                'enrollment_id' => $enrollmentId,
                'member_id'     => $memberId,
                'course_id'     => $courseId,
                'course_slug'   => $courseSlug,
                'course_name'   => $course['training_name'],
                'learner_name'  => $member['name'],
                'cancel_action' => BASE_URL . '/' . $returnPath,
            ],
        ];

        $initResult = PaystackService::initializeTransaction($initPayload);
        $payModel = new PaymentModel($this->db);

        if (!$initResult['success'] || empty($initResult['authorization_url'])) {
            $_SESSION['student_error'] = 'Could not initialize Paystack checkout: ' . ($initResult['message'] ?? 'Please try again.');
            $this->redirect($returnPath);
        }

        $payModel->createEnrollmentTransaction(
            $enrollmentId,
            $memberId,
            $courseId,
            $cohortId,
            $reference,
            $requiredAmountKobo,
            (string)$member['email'],
            $initPayload['metadata']
        );

        header('Location: ' . $initResult['authorization_url']);
        exit();
    }

    /**
     * Learner Dashboard (/student/dashboard)
     */
    public function dashboard(): void
    {
        $memberId = $this->requireLearnerAuth('student/dashboard');

        $mStmt = $this->db->prepare("SELECT id, uuid, name, email, status, created_at FROM members WHERE id = ? LIMIT 1");
        $mStmt->execute([$memberId]);
        $member = $mStmt->fetch(PDO::FETCH_ASSOC) ?: [
            'id'    => $memberId,
            'name'  => $_SESSION['member_name'] ?? 'Learner',
            'email' => $_SESSION['member_email'] ?? '',
        ];

        $enrollments = $this->enrollmentModel->getLearnerEnrollments($memberId);
        $attempts = $this->assessmentModel->getLearnerAttempts($memberId);

        $activeCourses = 0;
        $completedCourses = 0;
        $totalCompletedLessons = 0;
        $certificates = [];

        foreach ($enrollments as $enr) {
            if ($enr['enrollment_status'] === 'active') {
                $activeCourses++;
            } elseif ($enr['enrollment_status'] === 'completed') {
                $completedCourses++;
            }
            $totalCompletedLessons += (int)($enr['completed_lessons'] ?? 0);
            if (!empty($enr['certificate_code'])) {
                $certificates[] = $enr;
            }
        }

        $avgScore = null;
        if (!empty($attempts)) {
            $sum = 0.0;
            foreach ($attempts as $att) {
                $sum += (float)$att['score_percent'];
            }
            $avgScore = round($sum / count($attempts), 1);
        }

        $success = $_SESSION['student_success'] ?? '';
        $error = $_SESSION['student_error'] ?? '';
        unset($_SESSION['student_success'], $_SESSION['student_error']);

        $this->render('student/dashboard', [
            'member'                  => $member,
            'enrollments'             => $enrollments,
            'attempts'                => array_slice($attempts, 0, 12),
            'certificates'            => $certificates,
            'stats'                   => [
                'active_courses'    => $activeCourses,
                'completed_courses' => $completedCourses,
                'completed_lessons' => $totalCompletedLessons,
                'avg_score'         => $avgScore,
                'certificates'      => count($certificates),
            ],
            'success'                 => $success,
            'error'                   => $error,
            'csrf_token'              => CSRF::generateToken(),
            'og_title'                => 'My Learning Dashboard',
        ]);
    }

    /**
     * Course launch / resume route (/student/course/{slug})
     */
    public function course(string $slug = ''): void
    {
        $course = $this->courseModel->getCourseBySlug($slug);
        if (!$course) {
            $_SESSION['student_error'] = 'Course not found.';
            $this->redirect('trainings');
        }

        $courseId = (int)$course['id'];
        $orderedLessons = $this->courseModel->getOrderedLessons($courseId, true);
        if (empty($orderedLessons)) {
            $_SESSION['student_error'] = 'Curriculum lessons are being prepared for this course.';
            $this->redirect('trainings/' . rawurlencode($slug));
        }

        $memberId = $this->isLoggedIn() ? (int)$_SESSION['member_id'] : 0;
        $enrollment = $memberId > 0 ? $this->enrollmentModel->getEnrollment($memberId, $courseId) : null;
        $hasAccess = $enrollment && in_array($enrollment['enrollment_status'], ['active', 'completed'], true);

        if (!$hasAccess) {
            // Check for a free preview lesson, otherwise send back to course detail page
            foreach ($orderedLessons as $l) {
                if (!empty($l['is_preview'])) {
                    $this->redirect('student/course/' . rawurlencode($slug) . '/lesson/' . rawurlencode((string)$l['slug']));
                }
            }
            $_SESSION['student_error'] = 'Please enroll in this course to access its lessons.';
            $this->redirect('trainings/' . rawurlencode($slug));
        }

        // Resume at last accessed lesson or first incomplete lesson
        $progressMap = $this->enrollmentModel->getLessonProgressMap((int)$enrollment['id']);
        $targetLesson = null;

        if (!empty($enrollment['last_lesson_id'])) {
            foreach ($orderedLessons as $l) {
                if ((int)$l['id'] === (int)$enrollment['last_lesson_id']) {
                    $targetLesson = $l;
                    break;
                }
            }
        }
        if (!$targetLesson) {
            foreach ($orderedLessons as $l) {
                $state = $progressMap[(int)$l['id']]['status'] ?? 'not_started';
                if ($state !== 'completed') {
                    $targetLesson = $l;
                    break;
                }
            }
        }
        if (!$targetLesson) {
            $targetLesson = $orderedLessons[0];
        }

        $this->redirect('student/course/' . rawurlencode($slug) . '/lesson/' . rawurlencode((string)$targetLesson['slug']));
    }

    /**
     * Interactive Lesson Player (/student/course/{slug}/lesson/{lessonSlug})
     */
    public function lesson(string $slug = '', string $lessonSlug = ''): void
    {
        $course = $this->courseModel->getCourseBySlug($slug);
        if (!$course) {
            http_response_code(404);
            $_SESSION['student_error'] = 'Course not found.';
            $this->redirect('trainings');
        }

        $courseId = (int)$course['id'];
        $lesson = $this->courseModel->getLessonBySlug($courseId, $lessonSlug, true);
        if (!$lesson) {
            http_response_code(404);
            $_SESSION['student_error'] = 'Lesson not found.';
            $this->redirect('trainings/' . rawurlencode($slug));
        }

        $memberId = $this->isLoggedIn() ? (int)$_SESSION['member_id'] : 0;
        $enrollment = $memberId > 0 ? $this->enrollmentModel->getEnrollment($memberId, $courseId) : null;
        $hasAccess = $enrollment && in_array($enrollment['enrollment_status'], ['active', 'completed'], true);
        $isPreviewMode = !$hasAccess && !empty($lesson['is_preview']);

        // STRICT SERVER-SIDE AUTHORIZATION: block URL guessing of protected lessons
        if (!$hasAccess && !$isPreviewMode) {
            http_response_code(403);
            $_SESSION['student_error'] = 'Enrollment is required to access this lesson.';
            $this->redirect('trainings/' . rawurlencode($slug));
        }

        if ($hasAccess && $enrollment) {
            $this->enrollmentModel->touchLessonAccess((int)$enrollment['id'], $memberId, $courseId, (int)$lesson['id']);
        }

        $curriculumModules = $this->courseModel->getCurriculumTree($courseId, true);
        $orderedLessons    = $this->courseModel->getOrderedLessons($courseId, true);
        $progressMap       = ($hasAccess && $enrollment) ? $this->enrollmentModel->getLessonProgressMap((int)$enrollment['id']) : [];
        $resources         = $this->courseModel->getResources($courseId, (int)$lesson['id']);

        $prevLesson = null;
        $nextLesson = null;
        foreach ($orderedLessons as $idx => $l) {
            if ((int)$l['id'] === (int)$lesson['id']) {
                $prevLesson = $orderedLessons[$idx - 1] ?? null;
                $nextLesson = $orderedLessons[$idx + 1] ?? null;
                break;
            }
        }

        $renderedHtml = ContentRenderer::renderHtml($lesson['content_blocks'] ?? null);
        $isLessonCompleted = isset($progressMap[(int)$lesson['id']]) && ($progressMap[(int)$lesson['id']]['status'] === 'completed');

        $lessonAssessment = null;
        $assessmentAttempts = [];
        if (!empty($lesson['assessment_id'])) {
            $lessonAssessment = $this->assessmentModel->getAssessmentById((int)$lesson['assessment_id']);
            if ($hasAccess && $memberId > 0) {
                $assessmentAttempts = $this->assessmentModel->getLearnerAttempts($memberId, (int)$lesson['assessment_id']);
            }
        }

        $this->render('student/lesson', [
            'course'              => $course,
            'lesson'              => $lesson,
            'rendered_content'    => $renderedHtml,
            'curriculum_modules'  => $curriculumModules,
            'progress_map'        => $progressMap,
            'enrollment'          => $enrollment,
            'has_access'          => $hasAccess,
            'is_preview_mode'     => $isPreviewMode,
            'is_lesson_completed' => $isLessonCompleted,
            'prev_lesson'         => $prevLesson,
            'next_lesson'         => $nextLesson,
            'resources'           => $resources,
            'lesson_assessment'   => $lessonAssessment,
            'assessment_attempts' => $assessmentAttempts,
            'csrf_token'          => CSRF::generateToken(),
            'og_title'            => $lesson['title'] . ' — ' . $course['training_name'],
        ]);
    }

    /**
     * Server-side lesson completion endpoint (POST /student/lesson/complete)
     */
    public function completeLesson(): void
    {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
            exit();
        }

        $memberId = $this->requireLearnerAuth();
        if (!Security::validateCsrfRequest()) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'message' => 'Invalid CSRF token.']);
            exit();
        }

        $lessonId = (int)($_POST['lesson_id'] ?? 0);
        $lesson = $this->courseModel->getLessonById($lessonId);
        if (!$lesson || empty($lesson['is_published'])) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'message' => 'Lesson not found.']);
            exit();
        }

        $courseId = (int)$lesson['course_id'];
        $enrollment = $this->enrollmentModel->getEnrollment($memberId, $courseId);
        if (!$enrollment || !in_array($enrollment['enrollment_status'], ['active', 'completed'], true)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'message' => 'You are not actively enrolled in this course.']);
            exit();
        }

        $result = $this->enrollmentModel->markLessonCompleted((int)$enrollment['id'], $memberId, $courseId, $lessonId);
        echo json_encode([
            'ok'               => true,
            'progress_percent' => $result['progress_percent'],
            'course_completed' => $result['course_completed'],
            'certificate_code' => $result['certificate_code'],
        ]);
        exit();
    }

    /**
     * Save interactive activity progress (POST /student/lesson/activity)
     */
    public function saveActivity(): void
    {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
            exit();
        }

        $memberId = $this->requireLearnerAuth();
        if (!Security::validateCsrfRequest()) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'message' => 'Invalid CSRF token.']);
            exit();
        }

        $lessonId = (int)($_POST['lesson_id'] ?? 0);
        $stateRaw = (string)($_POST['state'] ?? '{}');
        $state = json_decode($stateRaw, true);
        if (!is_array($state)) {
            $state = [];
        }

        $lesson = $this->courseModel->getLessonById($lessonId);
        if (!$lesson) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'message' => 'Lesson not found.']);
            exit();
        }

        $courseId = (int)$lesson['course_id'];
        $enrollment = $this->enrollmentModel->getEnrollment($memberId, $courseId);
        if (!$enrollment || !in_array($enrollment['enrollment_status'], ['active', 'completed'], true)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'message' => 'Not enrolled.']);
            exit();
        }

        $saved = $this->enrollmentModel->saveActivityState((int)$enrollment['id'], $memberId, $courseId, $lessonId, $state);
        echo json_encode(['ok' => $saved]);
        exit();
    }

    /**
     * Assessment / Quiz Runner View (GET /student/assessment/{id})
     */
    public function assessment(string $id = ''): void
    {
        $assessmentId = (int)$id;
        $memberId = $this->requireLearnerAuth('student/assessment/' . $assessmentId);

        $assessment = $this->assessmentModel->getAssessmentById($assessmentId);
        if (!$assessment || empty($assessment['is_published'])) {
            http_response_code(404);
            $_SESSION['student_error'] = 'Assessment not found.';
            $this->redirect('student/dashboard');
        }

        $courseId = (int)$assessment['course_id'];
        if (!$this->enrollmentModel->hasActiveAccess($memberId, $courseId)) {
            http_response_code(403);
            $_SESSION['student_error'] = 'You must be enrolled in this course to take its assessments.';
            $this->redirect('trainings/' . rawurlencode((string)$assessment['course_slug']));
        }

        $questions = $this->assessmentModel->getQuestions($assessmentId);
        // Strip correct_option_index & explanation before handing questions to the quiz view
        $safeQuestions = [];
        foreach ($questions as $q) {
            $safeQuestions[] = [
                'id'            => (int)$q['id'],
                'question_text' => (string)$q['question_text'],
                'options'       => $q['options'],
                'points'        => (int)$q['points'],
            ];
        }

        $attempts = $this->assessmentModel->getLearnerAttempts($memberId, $assessmentId);
        $lastResult = $_SESSION['quiz_result_' . $assessmentId] ?? null;
        unset($_SESSION['quiz_result_' . $assessmentId]);

        $this->render('student/assessment', [
            'assessment'  => $assessment,
            'questions'   => $safeQuestions,
            'attempts'    => $attempts,
            'last_result' => $lastResult,
            'csrf_token'  => CSRF::generateToken(),
            'og_title'    => $assessment['title'],
        ]);
    }

    /**
     * Server-side Assessment Submission & Grading (POST /student/assessment/{id}/submit)
     */
    public function submitAssessment(string $id = ''): void
    {
        $assessmentId = (int)$id;
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('student/assessment/' . $assessmentId);
        }

        $memberId = $this->requireLearnerAuth('student/assessment/' . $assessmentId);
        if (!Security::validateCsrfRequest()) {
            $_SESSION['student_error'] = 'Invalid security token. Please resubmit your quiz.';
            $this->redirect('student/assessment/' . $assessmentId);
        }

        $limit = $this->rateLimiter->attempt('student_quiz_submit', Security::getClientIp(), 30, 900);
        if (!$limit['allowed']) {
            $_SESSION['student_error'] = 'Too many quiz submissions in a short period. Please wait a moment.';
            $this->redirect('student/assessment/' . $assessmentId);
        }

        $assessment = $this->assessmentModel->getAssessmentById($assessmentId);
        if (!$assessment || empty($assessment['is_published'])) {
            http_response_code(404);
            $_SESSION['student_error'] = 'Assessment not found.';
            $this->redirect('student/dashboard');
        }

        $courseId = (int)$assessment['course_id'];
        $enrollment = $this->enrollmentModel->getEnrollment($memberId, $courseId);
        if (!$enrollment || !in_array($enrollment['enrollment_status'], ['active', 'completed'], true)) {
            http_response_code(403);
            $_SESSION['student_error'] = 'Active enrollment is required to submit this assessment.';
            $this->redirect('trainings/' . rawurlencode((string)$assessment['course_slug']));
        }

        $answers = isset($_POST['answers']) && is_array($_POST['answers']) ? $_POST['answers'] : [];
        $result = $this->assessmentModel->submitAttempt($assessmentId, (int)$enrollment['id'], $memberId, $answers);

        if (!$result['ok']) {
            $_SESSION['student_error'] = (string)($result['message'] ?? 'Could not grade assessment.');
        } else {
            $_SESSION['quiz_result_' . $assessmentId] = $result;
        }

        $this->redirect('student/assessment/' . $assessmentId);
    }

    /**
     * Protected Course Resource Download / Redirect (GET /student/resource/{id})
     */
    public function resource(string $id = ''): void
    {
        $resourceId = (int)$id;
        $memberId = $this->requireLearnerAuth('student/dashboard');

        $resource = $this->courseModel->getResourceById($resourceId);
        if (!$resource) {
            http_response_code(404);
            echo 'Resource not found.';
            exit();
        }

        $courseId = (int)$resource['course_id'];
        $isAdmin = !empty($_SESSION['admin_id']);
        if (!$isAdmin && !$this->enrollmentModel->hasActiveAccess($memberId, $courseId)) {
            http_response_code(403);
            echo 'Access denied: Active course enrollment is required to access this resource.';
            exit();
        }

        if (!empty($resource['external_url'])) {
            $safeUrl = Security::sanitizeExternalUrl((string)$resource['external_url']);
            if ($safeUrl !== null) {
                header('Location: ' . $safeUrl);
                exit();
            }
            http_response_code(400);
            echo 'Invalid external resource URL.';
            exit();
        }

        if (!empty($resource['file_path'])) {
            $baseDir = realpath(ROOT_PATH . '/storage/course_resources');
            $targetPath = realpath(ROOT_PATH . '/' . ltrim((string)$resource['file_path'], '/'));
            if (!$baseDir || !$targetPath || !str_starts_with($targetPath, $baseDir) || !is_file($targetPath)) {
                http_response_code(404);
                echo 'Resource file unavailable.';
                exit();
            }

            $downloadName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', (string)$resource['title']) ?: 'resource';
            $ext = pathinfo($targetPath, PATHINFO_EXTENSION);
            if ($ext !== '' && !str_ends_with(strtolower($downloadName), '.' . strtolower($ext))) {
                $downloadName .= '.' . $ext;
            }

            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $downloadName . '"');
            header('Content-Length: ' . filesize($targetPath));
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: private, max-age=0, must-revalidate');
            readfile($targetPath);
            exit();
        }

        http_response_code(404);
        echo 'Resource unavailable.';
        exit();
    }

    /**
     * Completion Certificate View (GET /student/certificate/{code})
     */
    public function certificate(string $code = ''): void
    {
        $cert = $this->enrollmentModel->getCertificateByCode($code);
        if (!$cert) {
            http_response_code(404);
            $_SESSION['student_error'] = 'Certificate not found.';
            $this->redirect('trainings');
        }

        $isOwner = $this->isLoggedIn() && (int)$_SESSION['member_id'] === (int)$cert['member_id'];
        $isAdmin = !empty($_SESSION['admin_id']);

        if (!$isOwner && !$isAdmin) {
            // Public verification mode: hide private email
            $cert['learner_email'] = null;
        }

        $this->render('student/certificate', [
            'certificate' => $cert,
            'is_owner'    => $isOwner,
            'og_title'    => 'Certificate of Completion — ' . $cert['course_title'],
        ], false);
    }
}
