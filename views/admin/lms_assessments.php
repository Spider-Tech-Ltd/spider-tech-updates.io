<!-- Course Assessments & Quizzes Console — Spider Tech Admin -->
<div class="dashboard-header mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <a href="<?= BASE_URL ?>/admin/lms/course/<?= (int)$course['id'] ?>/curriculum" class="small text-muted text-decoration-none d-inline-flex align-items-center gap-1 mb-1">
                <span class="material-symbols-outlined fs-16">arrow_back</span> Back to Curriculum Studio
            </a>
            <h1 class="dashboard-title mb-0"><?= htmlspecialchars((string)$course['training_name']) ?> — Assessments</h1>
            <p class="dashboard-subtitle">Author server-graded quizzes, knowledge checks, pass marks, and MCQ questions.</p>
        </div>
    </div>
</div>

<?php if (!empty($flash_success)): ?>
    <div class="alert alert-success rounded-3"><?= htmlspecialchars((string)$flash_success) ?></div>
<?php endif; ?>
<?php if (!empty($flash_error)): ?>
    <div class="alert alert-danger rounded-3"><?= htmlspecialchars((string)$flash_error) ?></div>
<?php endif; ?>

<div class="admin-card mb-4">
    <div class="p-3 border-bottom fw-bold">Create New Assessment</div>
    <div class="p-3">
        <form method="POST" action="<?= BASE_URL ?>/admin/lms/assessment/save" class="row g-2 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token) ?>">
            <input type="hidden" name="course_id" value="<?= (int)$course['id'] ?>">
            <input type="hidden" name="is_published" value="1">
            <input type="hidden" name="is_required" value="1">

            <div class="col-md-4">
                <label class="form-label small fw-semibold">Title</label>
                <input type="text" name="title" class="form-control form-control-sm" placeholder="e.g. Module 2 Knowledge Check" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Type</label>
                <select name="assessment_type" class="form-select form-select-sm">
                    <option value="knowledge_check">Knowledge Check</option>
                    <option value="quiz">Quiz</option>
                    <option value="final_exam">Final Exam</option>
                    <option value="assignment">Assignment</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Pass Score %</label>
                <input type="number" name="passing_score_percent" class="form-control form-control-sm" value="70" min="1" max="100">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Max Attempts (0=∞)</label>
                <input type="number" name="max_attempts" class="form-control form-control-sm" value="0" min="0">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-sm btn-primary-custom w-100">Create</button>
            </div>
        </form>
    </div>
</div>

<?php foreach ($assessments as $assess): ?>
    <div class="admin-card mb-3">
        <div class="p-3 border-bottom bg-light d-flex justify-content-between align-items-center">
            <div>
                <strong class="text-dark"><?= htmlspecialchars((string)$assess['title']) ?></strong>
                <span class="badge bg-white text-dark border ms-1">Pass: <?= (int)$assess['passing_score_percent'] ?>%</span>
                <span class="badge bg-white text-muted border ms-1"><?= (int)($assess['attempt_count'] ?? 0) ?> attempts</span>
            </div>
            <form method="POST" action="<?= BASE_URL ?>/admin/lms/assessment/delete" class="m-0" onsubmit="return confirm('Delete this assessment and its questions?');">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token) ?>">
                <input type="hidden" name="course_id" value="<?= (int)$course['id'] ?>">
                <input type="hidden" name="assessment_id" value="<?= (int)$assess['id'] ?>">
                <button type="submit" class="btn btn-xs btn-outline-danger" style="font-size:0.74rem;">Delete</button>
            </form>
        </div>
        <div class="p-3">
            <?php if (!empty($assess['questions'])): ?>
                <ol class="mb-3">
                    <?php foreach ($assess['questions'] as $q): ?>
                        <li class="mb-2 small">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <strong><?= htmlspecialchars((string)$q['question_text']) ?></strong>
                                    <div class="text-muted">
                                        Correct option #<?= (int)$q['correct_option_index'] + 1 ?>:
                                        <?= htmlspecialchars((string)($q['options'][(int)$q['correct_option_index']] ?? '')) ?>
                                    </div>
                                </div>
                                <form method="POST" action="<?= BASE_URL ?>/admin/lms/question/delete" class="m-0">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token) ?>">
                                    <input type="hidden" name="course_id" value="<?= (int)$course['id'] ?>">
                                    <input type="hidden" name="assessment_id" value="<?= (int)$assess['id'] ?>">
                                    <input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>">
                                    <button type="submit" class="btn btn-xs btn-light border text-danger" style="font-size:0.7rem;">Remove</button>
                                </form>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>

            <details>
                <summary class="small fw-semibold text-primary" style="cursor:pointer;">+ Add Multiple-Choice Question</summary>
                <form method="POST" action="<?= BASE_URL ?>/admin/lms/question/save" class="mt-2 p-3 bg-light rounded-3 border">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token) ?>">
                    <input type="hidden" name="course_id" value="<?= (int)$course['id'] ?>">
                    <input type="hidden" name="assessment_id" value="<?= (int)$assess['id'] ?>">
                    <div class="mb-2">
                        <input type="text" name="question_text" class="form-control form-control-sm" placeholder="Question prompt" required>
                    </div>
                    <div class="mb-2">
                        <textarea name="options" class="form-control form-control-sm" rows="4" placeholder="Answer options (one per line, min 2)" required></textarea>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-md-4">
                            <input type="number" name="correct_option_index" class="form-control form-control-sm" min="0" value="0" placeholder="Correct option index (0-based)">
                            <div class="text-muted" style="font-size:0.7rem;">0 = first line, 1 = second line, etc.</div>
                        </div>
                        <div class="col-md-8">
                            <input type="text" name="explanation" class="form-control form-control-sm" placeholder="Explanation shown after submission">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-dark">Save Question</button>
                </form>
            </details>
        </div>
    </div>
<?php endforeach; ?>
