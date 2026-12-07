<link rel="stylesheet" href="<?= BASE_URL ?>/css/trainings.css?v=<?= filemtime(ROOT_PATH . '/css/trainings.css') ?>" />
<link rel="stylesheet" href="<?= BASE_URL ?>/css/lms.css?v=<?= filemtime(ROOT_PATH . '/css/lms.css') ?>" />

<?php
    $courseSlug = (string)($course['slug'] ?? '');
    $progressPct = (int)($enrollment['progress_percent'] ?? 0);
    $totalLessonsAll = 0;
    $completedLessonsAll = 0;
    foreach ($curriculum_modules as $mCountItem) {
        foreach (($mCountItem['lessons'] ?? []) as $lCountItem) {
            $totalLessonsAll++;
            if (isset($progress_map[(int)$lCountItem['id']]) && ($progress_map[(int)$lCountItem['id']]['status'] === 'completed')) {
                $completedLessonsAll++;
            }
        }
    }
?>

<section class="page-header" style="padding:114px 0 32px;">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
            <div>
                <h1 class="page-title" style="font-size:clamp(1.5rem, 2.5vw, 2rem);"><?= htmlspecialchars((string)$course['training_name']) ?></h1>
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

<section class="lms-portal-section lms-learning-workspace">
    <div class="container">
        <?php if (!empty($is_preview_mode)): ?>
            <div class="lms-alert lms-alert-info d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 mb-0">
                <span><strong>Free Preview Mode:</strong> Enroll in this course to unlock all modules, quizzes, progress tracking, and your completion certificate.</span>
                <a href="<?= BASE_URL ?>/trainings/<?= rawurlencode($courseSlug) ?>" class="lms-btn-primary" style="padding:7px 14px; font-size:0.82rem;">Enroll Now</a>
            </div>
        <?php endif; ?>

        <div class="lms-player-shell">
            <!-- Full-Height Course Content Sidebar (No Inner Scrollbar) -->
            <aside class="lms-player-sidebar" aria-label="Course curriculum navigation">
                <div class="lms-player-sidebar-header">
                    <h4>Course Content</h4>
                    <div class="lms-player-progress-meta">
                        <span><?= $completedLessonsAll ?> of <?= $totalLessonsAll ?> lessons completed</span>
                        <strong id="courseProgressLabel"><?= $progressPct ?>%</strong>
                    </div>
                    <div class="lms-progress-track">
                        <div class="lms-progress-fill" id="courseProgressBar" style="width: <?= $progressPct ?>%;"></div>
                    </div>
                </div>

                <div class="lms-player-nav-body">
                    <?php foreach ($curriculum_modules as $mod):
                        $modLessons = $mod['lessons'] ?? [];
                        $containsActive = false;
                        $modDoneCount = 0;
                        foreach ($modLessons as $ml) {
                            if ((int)$ml['id'] === (int)$lesson['id']) {
                                $containsActive = true;
                            }
                            if (isset($progress_map[(int)$ml['id']]) && ($progress_map[(int)$ml['id']]['status'] === 'completed')) {
                                $modDoneCount++;
                            }
                        }
                    ?>
                        <div class="lms-sidebar-module" x-data="{ open: <?= $containsActive ? 'true' : 'false' ?> }">
                            <button type="button" class="lms-sidebar-mod-btn" @click="open = !open" :aria-expanded="open">
                                <span style="min-width:0; flex:1;">
                                    <span class="lms-sidebar-mod-title"><?= htmlspecialchars((string)$mod['title']) ?></span>
                                    <span class="lms-sidebar-mod-count">
                                        <?= $modDoneCount ?>/<?= count($modLessons) ?> completed
                                    </span>
                                </span>
                                <span class="material-symbols-outlined lms-sidebar-mod-chevron" :style="open ? 'transform:rotate(180deg)' : ''">expand_more</span>
                            </button>

                            <div class="lms-sidebar-lessons" x-show="open" x-collapse>
                                <?php foreach ($modLessons as $navLes):
                                    $isCurrent = ((int)$navLes['id'] === (int)$lesson['id']);
                                    $isDone = isset($progress_map[(int)$navLes['id']]) && ($progress_map[(int)$navLes['id']]['status'] === 'completed');
                                    $canOpen = !empty($has_access) || !empty($navLes['is_preview']);
                                    $navUrl = $canOpen
                                        ? BASE_URL . '/student/course/' . rawurlencode($courseSlug) . '/lesson/' . rawurlencode((string)$navLes['slug'])
                                        : BASE_URL . '/trainings/' . rawurlencode($courseSlug);
                                    $navIcon = $isDone
                                        ? 'check_circle'
                                        : ($canOpen
                                            ? match ($navLes['lesson_type'] ?? 'text') {
                                                'assessment'  => 'quiz',
                                                'interactive' => 'science',
                                                'video'       => 'play_circle',
                                                default       => 'article',
                                            }
                                            : 'lock');
                                ?>
                                    <a href="<?= htmlspecialchars($navUrl) ?>"
                                       class="lms-player-lesson-link <?= $isCurrent ? 'active' : '' ?> <?= $isDone ? 'completed' : '' ?>"
                                       <?= $isCurrent ? 'aria-current="page"' : '' ?>>
                                        <span class="material-symbols-outlined" aria-hidden="true"><?= $navIcon ?></span>
                                        <span class="flex-grow-1"><?= htmlspecialchars((string)$navLes['title']) ?></span>
                                        <span class="lms-player-lesson-dur"><?= (int)($navLes['duration_minutes'] ?? 15) ?>m</span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </aside>

            <!-- Main Open Editorial Reading & Interactive Column -->
            <article class="lms-player-main">
                <div class="lms-reading-column">
                    <header class="lms-lesson-header">
                        <div style="min-width:0; flex:1;">
                            <div class="lms-lesson-meta-line">
                                <span><?= htmlspecialchars((string)($lesson['module_title'] ?? '')) ?></span>
                                <span aria-hidden="true">&bull;</span>
                                <span><?= (int)($lesson['duration_minutes'] ?? 15) ?> min read</span>
                            </div>
                            <h2 class="lms-lesson-title"><?= htmlspecialchars((string)$lesson['title']) ?></h2>
                        </div>

                        <?php if (!empty($has_access)): ?>
                            <button type="button"
                                    id="markCompleteBtn"
                                    data-lesson-id="<?= (int)$lesson['id'] ?>"
                                    class="<?= !empty($is_lesson_completed) ? 'lms-btn-outline' : 'lms-btn-primary' ?>"
                                    <?= !empty($is_lesson_completed) ? 'disabled' : '' ?>>
                                <span class="material-symbols-outlined" style="font-size:18px;"><?= !empty($is_lesson_completed) ? 'check_circle' : 'task_alt' ?></span>
                                <span id="markCompleteText"><?= !empty($is_lesson_completed) ? 'Completed' : 'Mark Complete' ?></span>
                            </button>
                        <?php endif; ?>
                    </header>

                    <div id="certUnlockedBanner" class="lms-alert lms-alert-success" style="display:none;"></div>

                    <?php if (!empty($lesson['summary'])): ?>
                        <p class="lms-lesson-lead"><?= htmlspecialchars((string)$lesson['summary']) ?></p>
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
                        <div class="lms-assessment-cta-box">
                            <div>
                                <div class="fw-bold d-flex align-items-center gap-2" style="font-family:'Poppins',sans-serif; font-size:0.98rem; color:#0f172a;">
                                    <span class="material-symbols-outlined" style="color:#f48221; font-size:21px;">quiz</span>
                                    <span><?= htmlspecialchars((string)$lesson_assessment['title']) ?></span>
                                </div>
                                <div class="small mt-1" style="color:#475569;">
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
                        <div class="mt-5 pt-4 border-top">
                            <h4 class="lms-subsection-heading">Lesson &amp; Course Resources</h4>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach ($resources as $res): ?>
                                    <a href="<?= BASE_URL ?>/student/resource/<?= (int)$res['id'] ?>" target="_blank" rel="noopener noreferrer" class="lesson-external-link m-0">
                                        <span class="material-symbols-outlined" style="color:#f48221; font-size:20px;">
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
                    <nav class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-5 pt-4 border-top" aria-label="Lesson pagination">
                        <?php if (!empty($prev_lesson) && (!empty($has_access) || !empty($prev_lesson['is_preview']))): ?>
                            <a href="<?= BASE_URL ?>/student/course/<?= rawurlencode($courseSlug) ?>/lesson/<?= rawurlencode((string)$prev_lesson['slug']) ?>" class="lms-btn-outline">
                                <span class="material-symbols-outlined" style="font-size:18px;">arrow_back</span>
                                <span>Previous: <?= htmlspecialchars(mb_strimwidth((string)$prev_lesson['title'], 0, 30, '…')) ?></span>
                            </a>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>

                        <?php if (!empty($next_lesson) && (!empty($has_access) || !empty($next_lesson['is_preview']))): ?>
                            <a href="<?= BASE_URL ?>/student/course/<?= rawurlencode($courseSlug) ?>/lesson/<?= rawurlencode((string)$next_lesson['slug']) ?>" class="lms-btn-dark">
                                <span>Next: <?= htmlspecialchars(mb_strimwidth((string)$next_lesson['title'], 0, 30, '…')) ?></span>
                                <span class="material-symbols-outlined" style="font-size:18px;">arrow_forward</span>
                            </a>
                        <?php elseif (!empty($has_access)): ?>
                            <a href="<?= BASE_URL ?>/student/dashboard" class="lms-btn-dark">
                                <span>Return to Dashboard</span>
                                <span class="material-symbols-outlined" style="font-size:18px;">check</span>
                            </a>
                        <?php endif; ?>
                    </nav>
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

    // 3. Progressive fallback if CDN Alpine.js is blocked/offline
    setTimeout(function () {
        if (typeof window.Alpine === 'undefined') {
            document.querySelectorAll('.lms-sidebar-module').forEach(function (mod) {
                const btn = mod.querySelector('.lms-sidebar-mod-btn');
                const body = mod.querySelector('.lms-sidebar-lessons');
                const chev = mod.querySelector('.lms-sidebar-mod-chevron');
                if (!btn || !body) return;
                const isActiveMod = !!body.querySelector('.lms-player-lesson-link.active');
                body.style.display = isActiveMod ? 'flex' : 'none';
                btn.setAttribute('aria-expanded', isActiveMod ? 'true' : 'false');
                if (chev) chev.style.transform = isActiveMod ? 'rotate(180deg)' : '';
                btn.addEventListener('click', function () {
                    const isOpen = body.style.display !== 'none';
                    body.style.display = isOpen ? 'none' : 'flex';
                    btn.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
                    if (chev) chev.style.transform = isOpen ? '' : 'rotate(180deg)';
                });
            });
        }
    }, 350);
});
</script>
