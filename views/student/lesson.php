<link rel="stylesheet" href="<?= BASE_URL ?>/css/trainings.css?v=<?= filemtime(ROOT_PATH . '/css/trainings.css') ?>" />
<link rel="stylesheet" href="<?= BASE_URL ?>/css/lms.css?v=<?= filemtime(ROOT_PATH . '/css/lms.css') ?>" />

<?php
    $courseSlug = (string)($course['slug'] ?? '');
    $progressPct = (int)($enrollment['progress_percent'] ?? 0);
?>

<section class="page-header" style="padding:118px 0 38px;">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
            <div>
                <h1 class="page-title" style="font-size:clamp(1.6rem, 2.8vw, 2.2rem);"><?= htmlspecialchars((string)$course['training_name']) ?></h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb-custom">
                        <li class="breadcrumb-item-custom"><a href="<?= BASE_URL ?>/trainings">Trainings</a></li>
                        <li class="breadcrumb-item-custom"><a href="<?= BASE_URL ?>/trainings/<?= rawurlencode($courseSlug) ?>"><?= htmlspecialchars((string)$course['training_name']) ?></a></li>
                        <li class="breadcrumb-item-custom active" aria-current="page"><?= htmlspecialchars((string)$lesson['title']) ?></li>
                    </ol>
                </nav>
            </div>
            <div>
                <?php if (!empty($has_access)): ?>
                    <a href="<?= BASE_URL ?>/student/dashboard" class="lms-btn-outline" style="background:rgba(255,255,255,0.1); color:#fff !important; border-color:rgba(255,255,255,0.28);">
                        <span class="material-symbols-outlined" style="font-size:17px;">dashboard</span>
                        <span>My Dashboard</span>
                    </a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/trainings/<?= rawurlencode($courseSlug) ?>" class="lms-btn-primary">Enroll to Unlock Full Course</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="lms-portal-section">
    <div class="container">
        <?php if (!empty($is_preview_mode)): ?>
            <div class="lms-alert lms-alert-info d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span><strong>Free Preview Mode:</strong> Enroll in this course to unlock all modules, quizzes, progress tracking, and your completion certificate.</span>
                <a href="<?= BASE_URL ?>/trainings/<?= rawurlencode($courseSlug) ?>" class="lms-btn-primary" style="padding:6px 14px; font-size:0.8rem;">Enroll Now</a>
            </div>
        <?php endif; ?>

        <div class="lms-player-shell">
            <!-- Module & Lesson Navigation Sidebar -->
            <aside class="lms-player-sidebar" aria-label="Course curriculum navigation">
                <div class="lms-player-sidebar-header">
                    <h4>Course Progress</h4>
                    <div class="d-flex justify-content-between small mb-1" style="color:rgba(255,255,255,0.8);">
                        <span>Completion</span>
                        <strong id="courseProgressLabel"><?= $progressPct ?>%</strong>
                    </div>
                    <div class="lms-progress-track" style="background:rgba(255,255,255,0.18);">
                        <div class="lms-progress-fill" id="courseProgressBar" style="width: <?= $progressPct ?>%;"></div>
                    </div>
                </div>

                <div class="lms-player-nav-body">
                    <?php foreach ($curriculum_modules as $mod): ?>
                        <div class="lms-player-mod-title"><?= htmlspecialchars((string)$mod['title']) ?></div>
                        <?php foreach (($mod['lessons'] ?? []) as $navLes):
                            $isCurrent = ((int)$navLes['id'] === (int)$lesson['id']);
                            $isDone = isset($progress_map[(int)$navLes['id']]) && ($progress_map[(int)$navLes['id']]['status'] === 'completed');
                            $canOpen = !empty($has_access) || !empty($navLes['is_preview']);
                            $navUrl = $canOpen
                                ? BASE_URL . '/student/course/' . rawurlencode($courseSlug) . '/lesson/' . rawurlencode((string)$navLes['slug'])
                                : BASE_URL . '/trainings/' . rawurlencode($courseSlug);
                        ?>
                            <a href="<?= htmlspecialchars($navUrl) ?>"
                               class="lms-player-lesson-link <?= $isCurrent ? 'active' : '' ?> <?= $isDone ? 'completed' : '' ?>"
                               <?= $isCurrent ? 'aria-current="page"' : '' ?>>
                                <span class="material-symbols-outlined" style="font-size:18px; flex-shrink:0;">
                                    <?= $isDone ? 'check_circle' : ($canOpen ? (($navLes['lesson_type'] === 'assessment') ? 'quiz' : 'play_circle') : 'lock') ?>
                                </span>
                                <span class="flex-grow-1"><?= htmlspecialchars((string)$navLes['title']) ?></span>
                                <span class="text-muted" style="font-size:0.72rem;"><?= (int)($navLes['duration_minutes'] ?? 15) ?>m</span>
                            </a>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            </aside>

            <!-- Main Lesson Content Panel -->
            <article class="lms-player-main">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-4 border-bottom">
                    <div>
                        <div class="text-uppercase fw-bold" style="font-size:0.74rem; color:#f48221; letter-spacing:0.6px;">
                            <?= htmlspecialchars((string)($lesson['module_title'] ?? '')) ?> &bull; <?= (int)($lesson['duration_minutes'] ?? 15) ?> min
                        </div>
                        <h2 class="mt-1 mb-0" style="font-family:'Poppins',sans-serif; font-weight:700; font-size:1.55rem; color:#0f172a;">
                            <?= htmlspecialchars((string)$lesson['title']) ?>
                        </h2>
                    </div>

                    <?php if (!empty($has_access)): ?>
                        <button type="button"
                                id="markCompleteBtn"
                                data-lesson-id="<?= (int)$lesson['id'] ?>"
                                class="<?= !empty($is_lesson_completed) ? 'lms-btn-outline' : 'lms-btn-primary' ?>"
                                <?= !empty($is_lesson_completed) ? 'disabled' : '' ?>>
                            <span class="material-symbols-outlined" style="font-size:18px;"><?= !empty($is_lesson_completed) ? 'check_circle' : 'task_alt' ?></span>
                            <span id="markCompleteText"><?= !empty($is_lesson_completed) ? 'Completed' : 'Mark Lesson Complete' ?></span>
                        </button>
                    <?php endif; ?>
                </div>

                <div id="certUnlockedBanner" class="lms-alert lms-alert-success" style="display:none;"></div>

                <?php if (!empty($lesson['summary'])): ?>
                    <p class="lead" style="font-size:1.02rem; color:#334155;"><?= htmlspecialchars((string)$lesson['summary']) ?></p>
                <?php endif; ?>

                <?php if (!empty($lesson['video_url'])): ?>
                    <div class="lesson-video-wrap">
                        <iframe src="<?= htmlspecialchars((string)$lesson['video_url']) ?>" title="<?= htmlspecialchars((string)$lesson['title']) ?>" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
                    </div>
                <?php endif; ?>

                <!-- Safe Structured Content Blocks -->
                <div class="lesson-content-body">
                    <?= $rendered_content ?>
                </div>

                <!-- Linked Assessment CTA -->
                <?php if (!empty($lesson_assessment) && !empty($has_access)): ?>
                    <div class="p-4 rounded-4 mt-4 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background:#f8fafc; border:1px solid #e2e8f0;">
                        <div>
                            <div class="fw-bold" style="font-family:'Poppins',sans-serif; color:#0f172a;">
                                <span class="material-symbols-outlined align-middle me-1" style="color:#f48221;">quiz</span>
                                <?= htmlspecialchars((string)$lesson_assessment['title']) ?>
                            </div>
                            <div class="small text-muted mt-1">
                                Passing Score: <?= (int)$lesson_assessment['passing_score_percent'] ?>%
                                <?php if (!empty($assessment_attempts)): ?>
                                    &bull; Last attempt: <strong><?= htmlspecialchars((string)$assessment_attempts[0]['score_percent']) ?>%</strong>
                                    (<?= !empty($assessment_attempts[0]['passed']) ? 'Passed' : 'Not yet passed' ?>)
                                <?php endif; ?>
                            </div>
                        </div>
                        <a href="<?= BASE_URL ?>/student/assessment/<?= (int)$lesson_assessment['id'] ?>" class="lms-btn-primary">
                            <span><?= !empty($assessment_attempts) ? 'Retake / Review Quiz' : 'Start Knowledge Check' ?></span>
                            <span class="material-symbols-outlined" style="font-size:18px;">arrow_forward</span>
                        </a>
                    </div>
                <?php endif; ?>

                <!-- Downloadable & External Resources -->
                <?php if (!empty($resources) && !empty($has_access)): ?>
                    <div class="mt-4 pt-4 border-top">
                        <h4 style="font-family:'Poppins',sans-serif; font-weight:700; font-size:1rem; color:#0f172a;">Lesson &amp; Course Resources</h4>
                        <div class="d-flex flex-column gap-2 mt-2">
                            <?php foreach ($resources as $res): ?>
                                <a href="<?= BASE_URL ?>/student/resource/<?= (int)$res['id'] ?>" target="_blank" rel="noopener noreferrer" class="lesson-external-link m-0">
                                    <span class="material-symbols-outlined" style="color:#f48221;">
                                        <?= ($res['resource_type'] === 'link') ? 'open_in_new' : 'download' ?>
                                    </span>
                                    <span class="ext-link-body">
                                        <strong><?= htmlspecialchars((string)$res['title']) ?></strong>
                                        <?php if (!empty($res['description'])): ?>
                                            <span class="ext-link-desc"><?= htmlspecialchars((string)$res['description']) ?></span>
                                        <?php endif; ?>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Previous & Next Lesson Navigation -->
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-5 pt-4 border-top">
                    <?php if (!empty($prev_lesson) && (!empty($has_access) || !empty($prev_lesson['is_preview']))): ?>
                        <a href="<?= BASE_URL ?>/student/course/<?= rawurlencode($courseSlug) ?>/lesson/<?= rawurlencode((string)$prev_lesson['slug']) ?>" class="lms-btn-outline">
                            <span class="material-symbols-outlined" style="font-size:18px;">arrow_back</span>
                            <span>Previous: <?= htmlspecialchars(mb_strimwidth((string)$prev_lesson['title'], 0, 28, '…')) ?></span>
                        </a>
                    <?php else: ?>
                        <span></span>
                    <?php endif; ?>

                    <?php if (!empty($next_lesson) && (!empty($has_access) || !empty($next_lesson['is_preview']))): ?>
                        <a href="<?= BASE_URL ?>/student/course/<?= rawurlencode($courseSlug) ?>/lesson/<?= rawurlencode((string)$next_lesson['slug']) ?>" class="lms-btn-dark">
                            <span>Next: <?= htmlspecialchars(mb_strimwidth((string)$next_lesson['title'], 0, 28, '…')) ?></span>
                            <span class="material-symbols-outlined" style="font-size:18px;">arrow_forward</span>
                        </a>
                    <?php elseif (!empty($has_access)): ?>
                        <a href="<?= BASE_URL ?>/student/dashboard" class="lms-btn-dark">
                            <span>Return to Dashboard</span>
                            <span class="material-symbols-outlined" style="font-size:18px;">check</span>
                        </a>
                    <?php endif; ?>
                </div>
            </article>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = <?= json_encode((string)$csrf_token) ?>;
    const lessonId  = <?= (int)$lesson['id'] ?>;
    const hasAccess = <?= !empty($has_access) ? 'true' : 'false' ?>;

    // 1. Mark Lesson Complete AJAX
    const completeBtn = document.getElementById('markCompleteBtn');
    if (completeBtn && hasAccess) {
        completeBtn.addEventListener('click', async function () {
            completeBtn.disabled = true;
            const form = new FormData();
            form.append('csrf_token', csrfToken);
            form.append('lesson_id', String(lessonId));

            try {
                const res = await fetch('<?= BASE_URL ?>/student/lesson/complete', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: form
                });
                const json = await res.json();
                if (json.ok) {
                    const txt = document.getElementById('markCompleteText');
                    if (txt) txt.textContent = 'Completed';
                    completeBtn.className = 'lms-btn-outline';
                    const bar = document.getElementById('courseProgressBar');
                    const lbl = document.getElementById('courseProgressLabel');
                    if (bar) bar.style.width = json.progress_percent + '%';
                    if (lbl) lbl.textContent = json.progress_percent + '%';
                    if (json.certificate_code) {
                        const banner = document.getElementById('certUnlockedBanner');
                        if (banner) {
                            banner.style.display = 'block';
                            banner.innerHTML = '<strong>Congratulations!</strong> You completed this course. <a href="<?= BASE_URL ?>/student/certificate/' + encodeURIComponent(json.certificate_code) + '" target="_blank" style="color:#065f46; font-weight:700; text-decoration:underline;">View Your Certificate</a>';
                        }
                    }
                } else {
                    completeBtn.disabled = false;
                }
            } catch (err) {
                completeBtn.disabled = false;
            }
        });
    }

    // 2. Interactive Activity Lab handlers (Classifier / Scenario / Checklist)
    const activityState = {};
    function persistActivityState() {
        if (!hasAccess) return;
        const form = new FormData();
        form.append('csrf_token', csrfToken);
        form.append('lesson_id', String(lessonId));
        form.append('state', JSON.stringify(activityState));
        fetch('<?= BASE_URL ?>/student/lesson/activity', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: form
        }).catch(function () {});
    }

    document.querySelectorAll('.activity-question-row').forEach(function (row, idx) {
        const correct = row.getAttribute('data-correct-answer') || '';
        const feedback = row.querySelector('.activity-feedback');
        const explanation = feedback ? (feedback.getAttribute('data-explanation') || '') : '';

        row.querySelectorAll('.activity-option-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const chosen = btn.getAttribute('data-option') || '';
                const isCorrect = (chosen === correct);

                row.querySelectorAll('.activity-option-btn').forEach(function (b) {
                    b.classList.remove('is-correct', 'is-wrong');
                });
                btn.classList.add(isCorrect ? 'is-correct' : 'is-wrong');

                if (feedback) {
                    feedback.hidden = false;
                    feedback.className = 'activity-feedback ' + (isCorrect ? 'correct' : 'incorrect');
                    feedback.textContent = (isCorrect ? 'Correct! ' : 'Not quite. ') + explanation;
                }
                activityState['q_' + idx] = { chosen: chosen, correct: isCorrect };
                persistActivityState();
            });
        });
    });

    document.querySelectorAll('.activity-check-input').forEach(function (chk) {
        chk.addEventListener('change', function () {
            activityState[chk.id] = chk.checked;
            persistActivityState();
        });
    });
});
</script>
