<?php
/**
 * Course Assessments & Quizzes Console — Spider Tech Admin Operations Console
 */
$courseId = (int)$course['id'];
$assessmentList = $assessments ?? [];
$courseSlug = (string)($course['slug'] ?? '');
$publicCourseUrl = $courseSlug !== ''
    ? BASE_URL . '/trainings/' . rawurlencode($courseSlug)
    : BASE_URL . '/trainings/detail?id=' . $courseId;

$totalAssessments = count($assessmentList);
$totalQuestions = 0;
$totalAttempts = 0;
foreach ($assessmentList as $a) {
    $totalQuestions += count($a['questions'] ?? []);
    $totalAttempts += (int)($a['attempt_count'] ?? 0);
}
$defaultPassScore = (int)($course['passing_score_percent'] ?? 70);

$assessmentTypeMap = [
    'knowledge_check' => ['label' => 'Knowledge Check', 'badge' => 'badge-soft-blue'],
    'quiz'            => ['label' => 'Quiz', 'badge' => 'badge-soft-orange'],
    'final_exam'      => ['label' => 'Final Exam', 'badge' => 'badge-soft-purple'],
    'assignment'      => ['label' => 'Assignment', 'badge' => 'badge-soft-green'],
];
?>

<div class="lms-admin-page">
    <!-- Header -->
    <div class="dashboard-header mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center">
                <a href="<?= BASE_URL ?>/admin/lms/course/<?= $courseId ?>/curriculum" class="btn-action btn-back-header" title="Back to Curriculum Studio">
                    <span class="material-symbols-outlined">arrow_back</span>
                </a>
                <div>
                    <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                        <h1 class="dashboard-title mb-0"><?= htmlspecialchars((string)$course['training_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> — Assessments</h1>
                        <span class="title-badge-count"><?= $totalAssessments ?> <?= $totalAssessments === 1 ? 'assessment' : 'assessments' ?></span>
                    </div>
                    <p class="dashboard-subtitle">Author server-graded quizzes, knowledge checks, pass marks, and multiple-choice questions.</p>
                </div>
            </div>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <a href="<?= BASE_URL ?>/admin/lms/course/<?= $courseId ?>/curriculum" class="btn-outline-custom">
                    <span class="material-symbols-outlined fs-16">menu_book</span>
                    <span>Curriculum Studio</span>
                </a>
                <a href="<?= htmlspecialchars($publicCourseUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="btn-primary-custom">
                    <span class="material-symbols-outlined fs-16">open_in_new</span>
                    <span>Preview Public Page</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Flash Alerts -->
    <?php if (!empty($flash_success)): ?>
        <div class="lms-admin-alert is-success" role="status">
            <div class="lms-admin-alert-main">
                <span class="lms-admin-alert-icon"><span class="material-symbols-outlined">check_circle</span></span>
                <span><?= htmlspecialchars((string)$flash_success, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            </div>
            <button type="button" class="lms-admin-alert-close" onclick="this.closest('.lms-admin-alert').remove()" aria-label="Dismiss notification">
                <span class="material-symbols-outlined fs-18">close</span>
            </button>
        </div>
    <?php endif; ?>
    <?php if (!empty($flash_error)): ?>
        <div class="lms-admin-alert is-error" role="alert">
            <div class="lms-admin-alert-main">
                <span class="lms-admin-alert-icon"><span class="material-symbols-outlined">error</span></span>
                <span><?= htmlspecialchars((string)$flash_error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            </div>
            <button type="button" class="lms-admin-alert-close" onclick="this.closest('.lms-admin-alert').remove()" aria-label="Dismiss alert">
                <span class="material-symbols-outlined fs-18">close</span>
            </button>
        </div>
    <?php endif; ?>

    <!-- Summary Strip -->
    <div class="apps-stats-grid mb-4">
        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="stat-label">Assessments</span>
                <span class="stat-icon bg-soft-blue text-blue">
                    <span class="material-symbols-outlined">quiz</span>
                </span>
            </div>
            <div class="stat-value"><?= number_format($totalAssessments) ?></div>
            <div class="stat-desc">Quizzes &amp; knowledge checks</div>
        </div>

        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="stat-label">Total Questions</span>
                <span class="stat-icon bg-soft-orange text-orange">
                    <span class="material-symbols-outlined">help_outline</span>
                </span>
            </div>
            <div class="stat-value"><?= number_format($totalQuestions) ?></div>
            <div class="stat-desc">Server-graded MCQ items</div>
        </div>

        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="stat-label">Learner Attempts</span>
                <span class="stat-icon bg-soft-purple text-purple">
                    <span class="material-symbols-outlined">fact_check</span>
                </span>
            </div>
            <div class="stat-value"><?= number_format($totalAttempts) ?></div>
            <div class="stat-desc">Submitted quiz attempts</div>
        </div>

        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="stat-label">Default Pass Score</span>
                <span class="stat-icon bg-soft-green text-green">
                    <span class="material-symbols-outlined">verified</span>
                </span>
            </div>
            <div class="stat-value"><?= $defaultPassScore ?>%</div>
            <div class="stat-desc">Course passing threshold</div>
        </div>
    </div>

    <!-- Create New Assessment Card -->
    <div class="admin-card mb-4">
        <div class="admin-card-header">
            <div class="lms-card-title-wrap">
                <span class="lms-card-icon"><span class="material-symbols-outlined">add_task</span></span>
                <h5 class="admin-card-title">Create New Assessment</h5>
            </div>
        </div>
        <div class="card-body-custom">
            <form method="POST" action="<?= BASE_URL ?>/admin/lms/assessment/save" class="row g-3 align-items-end">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <input type="hidden" name="course_id" value="<?= $courseId ?>">
                <input type="hidden" name="is_published" value="1">
                <input type="hidden" name="is_required" value="1">

                <div class="col-md-4">
                    <label class="form-label-custom">Assessment Title</label>
                    <input type="text" name="title" class="form-control-custom" placeholder="e.g. Module 2 Knowledge Check" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label-custom">Assessment Type</label>
                    <select name="assessment_type" class="lms-select-custom">
                        <option value="knowledge_check">Knowledge Check</option>
                        <option value="quiz">Quiz</option>
                        <option value="final_exam">Final Exam</option>
                        <option value="assignment">Assignment</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label-custom">Pass Score %</label>
                    <input type="number" name="passing_score_percent" class="form-control-custom" value="<?= $defaultPassScore ?>" min="1" max="100">
                </div>
                <div class="col-md-3">
                    <label class="form-label-custom">Max Attempts <span class="text-muted fw-normal" style="font-size: 0.72rem;">(0 = Unlimited)</span></label>
                    <input type="number" name="max_attempts" class="form-control-custom" value="0" min="0">
                </div>
                <div class="col-12 d-flex justify-content-end">
                    <button type="submit" class="btn-primary-custom">
                        <span class="material-symbols-outlined">add_circle</span>
                        <span>Create Assessment</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Existing Assessments Cards -->
    <?php if (!empty($assessmentList)): ?>
        <?php foreach ($assessmentList as $assess):
            $assessId = (int)$assess['id'];
            $aType = (string)($assess['assessment_type'] ?? 'quiz');
            $aTypeInfo = $assessmentTypeMap[$aType] ?? ['label' => ucfirst(str_replace('_', ' ', $aType)), 'badge' => 'badge-soft-muted'];
            $questions = $assess['questions'] ?? [];
            $qCount = count($questions);
            $attemptCount = (int)($assess['attempt_count'] ?? 0);
            $maxAttempts = (int)($assess['max_attempts'] ?? 0);
        ?>
            <div class="admin-card mb-3">
                <div class="lms-module-header">
                    <div class="min-w-0">
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <h6 class="mb-0 fw-bold text-dark" style="font-family: 'Poppins', sans-serif; font-size: 0.96rem;">
                                <?= htmlspecialchars((string)$assess['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                            </h6>
                            <span class="badge <?= $aTypeInfo['badge'] ?>" style="border-radius: 50px; padding: 3px 9px;">
                                <?= htmlspecialchars($aTypeInfo['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                            </span>
                            <span class="lms-metric-chip">
                                <span class="material-symbols-outlined">verified</span>
                                <span>Pass: <?= (int)$assess['passing_score_percent'] ?>%</span>
                            </span>
                            <span class="lms-metric-chip">
                                <span class="material-symbols-outlined">help_outline</span>
                                <span><?= $qCount ?> <?= $qCount === 1 ? 'Question' : 'Questions' ?></span>
                            </span>
                            <span class="lms-metric-chip">
                                <span class="material-symbols-outlined">fact_check</span>
                                <span><?= $attemptCount ?> <?= $attemptCount === 1 ? 'Attempt' : 'Attempts' ?></span>
                            </span>
                            <span class="lms-meta-pill">
                                <?= $maxAttempts > 0 ? ('Limit: ' . $maxAttempts . ' tries') : 'Unlimited tries' ?>
                            </span>
                        </div>
                    </div>

                    <form method="POST" action="<?= BASE_URL ?>/admin/lms/assessment/delete" class="m-0 flex-shrink-0">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                        <input type="hidden" name="course_id" value="<?= $courseId ?>">
                        <input type="hidden" name="assessment_id" value="<?= $assessId ?>">
                        <button type="button"
                                class="btn-action delete"
                                title="Delete Assessment"
                                onclick="lmsConfirmFormSubmit(this.form, 'Delete Assessment', 'Deleting this assessment will permanently remove all of its questions. Continue?', 'Yes, Delete')">
                            <span class="material-symbols-outlined">delete</span>
                        </button>
                    </form>
                </div>

                <div class="card-body-custom">
                    <?php if (!empty($questions)): ?>
                        <div class="lms-question-list">
                            <?php foreach ($questions as $qIdx => $q):
                                $correctIndex = (int)$q['correct_option_index'];
                                $qOptions = is_array($q['options'] ?? null) ? $q['options'] : [];
                                $explanation = trim((string)($q['explanation'] ?? ''));
                            ?>
                                <div class="lms-question-card">
                                    <div class="lms-question-header">
                                        <div class="d-flex align-items-start gap-2 min-w-0">
                                            <span class="lms-question-num">Q<?= $qIdx + 1 ?></span>
                                            <div class="lms-question-text">
                                                <?= htmlspecialchars((string)$q['question_text'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                            </div>
                                        </div>
                                        <form method="POST" action="<?= BASE_URL ?>/admin/lms/question/delete" class="m-0 flex-shrink-0">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                            <input type="hidden" name="course_id" value="<?= $courseId ?>">
                                            <input type="hidden" name="assessment_id" value="<?= $assessId ?>">
                                            <input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>">
                                            <button type="button"
                                                    class="btn-action delete"
                                                    title="Remove Question"
                                                    onclick="lmsConfirmFormSubmit(this.form, 'Remove Question', 'Are you sure you want to remove this multiple-choice question?', 'Yes, Remove')">
                                                <span class="material-symbols-outlined">delete</span>
                                            </button>
                                        </form>
                                    </div>

                                    <?php if (!empty($qOptions)): ?>
                                        <div class="lms-options-grid">
                                            <?php foreach ($qOptions as $optIdx => $optText):
                                                $isCorrect = ((int)$optIdx === $correctIndex);
                                                $letter = chr(65 + ((int)$optIdx % 26));
                                            ?>
                                                <div class="lms-option-item <?= $isCorrect ? 'is-correct' : '' ?>">
                                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                                        <span class="lms-option-letter"><?= htmlspecialchars($letter, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                                        <span><?= htmlspecialchars((string)$optText, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                                    </div>
                                                    <?php if ($isCorrect): ?>
                                                        <span class="material-symbols-outlined fs-16 flex-shrink-0" style="color: #059669;" title="Correct Answer">check_circle</span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($explanation !== ''): ?>
                                        <div class="lms-question-explanation">
                                            <span class="material-symbols-outlined">lightbulb</span>
                                            <div><strong>Explanation:</strong> <?= htmlspecialchars($explanation, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-muted small mb-3 px-3 py-2 rounded-2" style="background: #f8fafc; border: 1px dashed #e2e8f0;">
                            No questions added to this assessment yet. Expand the panel below to author multiple-choice questions.
                        </div>
                    <?php endif; ?>

                    <!-- Add Multiple-Choice Question Collapsible Panel -->
                    <div class="lms-collapsible-card" data-lms-collapsible x-data="{ open: false }">
                        <button type="button"
                                class="lms-collapsible-trigger"
                                data-lms-collapse-trigger
                                :class="{ 'is-open': open }"
                                :aria-expanded="open.toString()"
                                @click="open = !open">
                            <span class="lms-collapsible-trigger-left">
                                <span class="lms-collapsible-plus">
                                    <span class="material-symbols-outlined">add</span>
                                </span>
                                <span>Add Multiple-Choice Question</span>
                            </span>
                            <span class="material-symbols-outlined lms-collapsible-chevron">expand_more</span>
                        </button>

                        <div class="lms-collapsible-body" data-lms-collapse-body x-show="open" x-transition.opacity.duration.150ms x-cloak>
                            <form method="POST" action="<?= BASE_URL ?>/admin/lms/question/save">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                <input type="hidden" name="course_id" value="<?= $courseId ?>">
                                <input type="hidden" name="assessment_id" value="<?= $assessId ?>">

                                <div class="mb-3">
                                    <label class="form-label-custom">Question Prompt</label>
                                    <input type="text" name="question_text" class="form-control-custom" placeholder="Enter the question learners must answer..." required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label-custom">Answer Options <span class="text-muted fw-normal" style="font-size: 0.72rem;">(one option per line, minimum 2)</span></label>
                                    <textarea name="options" class="form-control-custom" rows="4" placeholder="Option A&#10;Option B&#10;Option C&#10;Option D" required></textarea>
                                </div>

                                <div class="row g-2 mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label-custom">Correct Option Index</label>
                                        <input type="number" name="correct_option_index" class="form-control-custom" min="0" value="0">
                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">0 = first line (A), 1 = second line (B), etc.</div>
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label-custom">Answer Explanation <span class="text-muted fw-normal" style="font-size: 0.72rem;">(shown after grading)</span></label>
                                        <input type="text" name="explanation" class="form-control-custom" placeholder="Explain why this option is correct...">
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end pt-2 border-top">
                                    <button type="submit" class="btn-primary-custom">
                                        <span class="material-symbols-outlined">save</span>
                                        <span>Save Question</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="admin-card">
            <div class="lms-empty-state">
                <div class="lms-empty-state-icon">
                    <span class="material-symbols-outlined">quiz</span>
                </div>
                <h5>No Assessments Created Yet</h5>
                <p>Use the form above to add a knowledge check, quiz, or final exam for this course.</p>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function lmsConfirmFormSubmit(form, title, message, confirmText) {
    if (!form) return;
    const openBrandModal = function () {
        if (window.Alpine && Alpine.store('actionModal')) {
            Alpine.store('actionModal').show({
                id: 'lms-assessment-action',
                title: title || 'Confirm Action',
                message: message || 'Please confirm you want to proceed.',
                confirmText: confirmText || 'Yes, Delete',
                variant: 'danger',
                icon: 'delete_forever',
                callback: function () {
                    form.submit();
                }
            });
            return true;
        }
        return false;
    };

    if (openBrandModal()) return;
    setTimeout(function () {
        if (!openBrandModal()) {
            lmsShowFallbackConfirmModal(form, title, message, confirmText);
        }
    }, 150);
}

function lmsShowFallbackConfirmModal(form, title, message, confirmText) {
    let overlay = document.getElementById('lmsFallbackConfirmModal');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'lmsFallbackConfirmModal';
        overlay.className = 'modal-custom show';
        overlay.innerHTML =
            '<div class="modal-content-custom" style="max-width:440px;">' +
                '<div class="modal-header-custom">' +
                    '<h5 class="m-0 fw-700" id="lmsFallbackTitle"></h5>' +
                    '<button type="button" class="btn-action" id="lmsFallbackClose"><span class="material-symbols-outlined">close</span></button>' +
                '</div>' +
                '<div class="modal-body-custom"><p class="m-0 text-secondary" id="lmsFallbackMessage" style="font-size:0.86rem;"></p></div>' +
                '<div class="modal-footer-custom">' +
                    '<button type="button" class="btn-pill-cancel" id="lmsFallbackCancel">Cancel</button>' +
                    '<button type="button" class="btn-danger-brand" id="lmsFallbackConfirm"></button>' +
                '</div>' +
            '</div>';
        document.body.appendChild(overlay);
    }
    overlay.querySelector('#lmsFallbackTitle').textContent = title || 'Confirm Action';
    overlay.querySelector('#lmsFallbackMessage').textContent = message || '';
    overlay.querySelector('#lmsFallbackConfirm').textContent = confirmText || 'Confirm';
    overlay.classList.add('show');

    const closeModal = function () { overlay.classList.remove('show'); };
    overlay.querySelector('#lmsFallbackClose').onclick = closeModal;
    overlay.querySelector('#lmsFallbackCancel').onclick = closeModal;
    overlay.querySelector('#lmsFallbackConfirm').onclick = function () {
        closeModal();
        form.submit();
    };
}

// Vanilla JS fallback for collapsible panels when Alpine CDN is unavailable, with clean handoff on late alpine:init
document.addEventListener('alpine:init', function () {
    document.querySelectorAll('[data-lms-collapsible]').forEach(function (card) {
        const trigger = card.querySelector('[data-lms-collapse-trigger]');
        const body = card.querySelector('[data-lms-collapse-body]');
        if (body) body.classList.remove('lms-fallback-hidden');
        if (trigger) {
            trigger.classList.remove('is-open');
            trigger.setAttribute('aria-expanded', 'false');
        }
    });
});

document.addEventListener('DOMContentLoaded', function () {
    setTimeout(function () {
        if (window.Alpine) return;
        document.querySelectorAll('[data-lms-collapsible]').forEach(function (card) {
            const trigger = card.querySelector('[data-lms-collapse-trigger]');
            const body = card.querySelector('[data-lms-collapse-body]');
            if (!trigger || !body) return;
            body.removeAttribute('x-cloak');
            body.classList.add('lms-fallback-hidden');
            trigger.addEventListener('click', function () {
                if (window.Alpine) return;
                const isOpen = !body.classList.contains('lms-fallback-hidden');
                body.classList.toggle('lms-fallback-hidden', isOpen);
                trigger.classList.toggle('is-open', !isOpen);
                trigger.setAttribute('aria-expanded', (!isOpen).toString());
            });
        });
    }, 350);
});
</script>
