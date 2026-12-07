<link rel="stylesheet" href="<?= BASE_URL ?>/css/trainings.css?v=<?= filemtime(ROOT_PATH . '/css/trainings.css') ?>" />
<link rel="stylesheet" href="<?= BASE_URL ?>/css/lms.css?v=<?= filemtime(ROOT_PATH . '/css/lms.css') ?>" />

<section class="page-header" style="padding:118px 0 38px;">
    <div class="container">
        <h1 class="page-title"><?= htmlspecialchars((string)$assessment['title']) ?></h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb-custom">
                <li class="breadcrumb-item-custom"><a href="<?= BASE_URL ?>/student/dashboard">Dashboard</a></li>
                <li class="breadcrumb-item-custom"><a href="<?= BASE_URL ?>/student/course/<?= rawurlencode((string)$assessment['course_slug']) ?>"><?= htmlspecialchars((string)$assessment['course_title']) ?></a></li>
                <li class="breadcrumb-item-custom active" aria-current="page">Assessment</li>
            </ol>
        </nav>
    </div>
</section>

<section class="lms-portal-section">
    <div class="container" style="max-width:860px;">
        <?php if (!empty($_SESSION['student_error'])): ?>
            <div class="lms-alert lms-alert-error"><?= htmlspecialchars($_SESSION['student_error']); unset($_SESSION['student_error']); ?></div>
        <?php endif; ?>

        <?php if (!empty($last_result)): ?>
            <div class="lms-alert <?= !empty($last_result['passed']) ? 'lms-alert-success' : 'lms-alert-error' ?>">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <strong><?= !empty($last_result['passed']) ? 'Assessment Passed!' : 'Keep Practising — Not Passed Yet' ?></strong>
                        <div>Score: <strong><?= htmlspecialchars((string)$last_result['score_percent']) ?>%</strong> (<?= (int)$last_result['score_points'] ?> / <?= (int)$last_result['max_points'] ?> points; Pass mark: <?= (int)$last_result['passing_score'] ?>%)</div>
                    </div>
                    <?php if (!empty($last_result['progress']['certificate_code'])): ?>
                        <a href="<?= BASE_URL ?>/student/certificate/<?= rawurlencode((string)$last_result['progress']['certificate_code']) ?>" target="_blank" class="lms-btn-primary">View Certificate</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="bg-white border rounded-4 p-4 mb-4" style="border-color:#e2e8f0 !important;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-3 border-bottom">
                <div>
                    <div class="small text-muted"><?= htmlspecialchars((string)($assessment['description'] ?? 'Select the best answer for each question. Scoring is validated on the server.')) ?></div>
                </div>
                <div class="badge bg-dark px-3 py-2">Pass Requirement: <?= (int)$assessment['passing_score_percent'] ?>%</div>
            </div>

            <form method="POST" action="<?= BASE_URL ?>/student/assessment/<?= (int)$assessment['id'] ?>/submit">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token) ?>">

                <?php foreach ($questions as $qIdx => $q):
                    $qId = (int)$q['id'];
                    $fb = $last_result['breakdown'][$qId] ?? null;
                ?>
                    <div class="lms-quiz-question">
                        <div class="fw-bold mb-2" style="color:#0f172a;">
                            <?= ($qIdx + 1) ?>. <?= htmlspecialchars((string)$q['question_text']) ?>
                        </div>
                        <?php foreach ($q['options'] as $optIdx => $optText): ?>
                            <label class="lms-quiz-option">
                                <input type="radio" name="answers[<?= $qId ?>]" value="<?= (int)$optIdx ?>" required
                                    <?= ($fb && (int)$fb['selected_index'] === (int)$optIdx) ? 'checked' : '' ?>>
                                <span><?= htmlspecialchars((string)$optText) ?></span>
                            </label>
                        <?php endforeach; ?>

                        <?php if ($fb): ?>
                            <div class="activity-feedback mt-2 <?= !empty($fb['is_correct']) ? 'correct' : 'incorrect' ?>">
                                <strong><?= !empty($fb['is_correct']) ? 'Correct.' : 'Incorrect.' ?></strong>
                                <?= htmlspecialchars((string)($fb['explanation'] ?? '')) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4">
                    <?php if (!empty($assessment['lesson_slug'])): ?>
                        <a href="<?= BASE_URL ?>/student/course/<?= rawurlencode((string)$assessment['course_slug']) ?>/lesson/<?= rawurlencode((string)$assessment['lesson_slug']) ?>" class="lms-btn-outline">
                            Back to Lesson
                        </a>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/student/course/<?= rawurlencode((string)$assessment['course_slug']) ?>" class="lms-btn-outline">Back to Course</a>
                    <?php endif; ?>

                    <button type="submit" class="lms-btn-primary">
                        <span>Submit Answers for Grading</span>
                        <span class="material-symbols-outlined" style="font-size:18px;">send</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Attempt History -->
        <?php if (!empty($attempts)): ?>
            <div class="bg-white border rounded-4 p-4" style="border-color:#e2e8f0 !important;">
                <h4 class="mb-3" style="font-family:'Poppins',sans-serif; font-weight:700; font-size:1rem;">Your Attempt History</h4>
                <div class="lesson-table-wrap m-0">
                    <table class="lesson-block-table">
                        <thead>
                            <tr><th>Attempt</th><th>Score</th><th>Status</th><th>Submitted</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attempts as $att): ?>
                                <tr>
                                    <td>#<?= (int)$att['attempt_number'] ?></td>
                                    <td><strong><?= htmlspecialchars((string)$att['score_percent']) ?>%</strong> (<?= (int)$att['score_points'] ?>/<?= (int)$att['max_points'] ?>)</td>
                                    <td><?= !empty($att['passed']) ? '<span class="badge bg-success">Passed</span>' : '<span class="badge bg-danger">Not Passed</span>' ?></td>
                                    <td><?= date('M j, Y H:i', strtotime((string)$att['submitted_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
