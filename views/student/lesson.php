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
        <div class="lms-page-header-inner">
            <div class="lms-page-header-copy">
                <h1 class="page-title" style="font-size:clamp(1.5rem, 2.5vw, 2rem);"><?= htmlspecialchars((string)$course['training_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb-custom">
                        <li class="breadcrumb-item-custom"><a href="<?= BASE_URL ?>/trainings">Trainings</a></li>
                        <li class="breadcrumb-item-custom"><a href="<?= BASE_URL ?>/trainings/<?= rawurlencode($courseSlug) ?>"><?= htmlspecialchars((string)$course['training_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a></li>
                        <li class="breadcrumb-item-custom active" aria-current="page"><?= htmlspecialchars((string)$lesson['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></li>
                    </ol>
                </nav>
            </div>
            <div class="lms-page-header-actions">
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
            <div class="lms-alert lms-alert-info lms-preview-banner">
                <span><strong>Free Preview Mode:</strong> Enroll in this course to unlock all modules, quizzes, progress tracking, and your completion certificate.</span>
                <a href="<?= BASE_URL ?>/trainings/<?= rawurlencode($courseSlug) ?>" class="lms-btn-primary" style="padding:7px 16px; font-size:0.82rem;">Enroll Now</a>
            </div>
        <?php endif; ?>

        <div class="lms-player-shell">
            <!-- Full-Height Course Content Sidebar (No Inner Scrollbar) -->
            <aside class="lms-player-sidebar" aria-label="Course curriculum navigation">
                <div class="lms-player-sidebar-header">
                    <h4>Course Content</h4>
                    <div class="lms-player-progress-meta">
                        <span><span id="sidebarCompletedCount"><?= $completedLessonsAll ?></span> of <?= $totalLessonsAll ?> lessons completed</span>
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
                                    <span class="lms-sidebar-mod-title"><?= htmlspecialchars((string)$mod['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                    <span class="lms-sidebar-mod-count"<?= $containsActive ? ' id="activeModuleDoneCount" data-mod-done="' . $modDoneCount . '" data-mod-total="' . count($modLessons) . '"' : '' ?>>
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
                                                'assignment'  => 'assignment',
                                                'resource'    => 'description',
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
                        <div class="lms-lesson-meta-line">
                            <span><?= htmlspecialchars((string)($lesson['module_title'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                            <span aria-hidden="true">&bull;</span>
                            <span><?= (int)($lesson['duration_minutes'] ?? 15) ?> min read</span>
                            <?php if (!empty($has_access)): ?>
                                <span id="lessonDoneBadge" class="lms-completed-pill"<?= empty($is_lesson_completed) ? ' hidden' : '' ?>>
                                    <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                                    <span>Completed</span>
                                </span>
                            <?php endif; ?>
                        </div>
                        <h2 class="lms-lesson-title"><?= htmlspecialchars((string)$lesson['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
                    </header>

                    <?php if (!empty($lesson['summary'])): ?>
                        <p class="lms-lesson-lead"><?= htmlspecialchars((string)$lesson['summary'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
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
                            <div class="lms-assessment-cta-copy">
                                <div class="lms-assessment-cta-title">
                                    <span class="material-symbols-outlined" aria-hidden="true">quiz</span>
                                    <span><?= htmlspecialchars((string)$lesson_assessment['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                </div>
                                <div class="lms-assessment-cta-meta">
                                    Passing Score: <?= (int)$lesson_assessment['passing_score_percent'] ?>%
                                    <?php if (!empty($assessment_attempts)): ?>
                                        &bull; Last attempt: <strong><?= htmlspecialchars((string)$assessment_attempts[0]['score_percent'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>%</strong>
                                        (<?= !empty($assessment_attempts[0]['passed']) ? 'Passed' : 'Not yet passed' ?>)
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php
                                $isFinalExam = (($lesson_assessment['assessment_type'] ?? '') === 'final_exam');
                                $assessmentBtnLabel = !empty($assessment_attempts)
                                    ? ($isFinalExam ? 'Retake / Review Assessment' : 'Retake / Review Quiz')
                                    : ($isFinalExam ? 'Start Final Assessment' : 'Start Knowledge Check');
                            ?>
                            <a href="<?= BASE_URL ?>/student/assessment/<?= (int)$lesson_assessment['id'] ?>" class="lms-btn-primary">
                                <span><?= $assessmentBtnLabel ?></span>
                                <span class="material-symbols-outlined" style="font-size:18px;">arrow_forward</span>
                            </a>
                        </div>
                    <?php endif; ?>

                    <!-- Compact Link-Style Lesson & Course Resources -->
                    <?php if (!empty($resources) && !empty($has_access)): ?>
                        <section class="lms-resources-section" aria-label="Lesson and course resources">
                            <h4 class="lms-subsection-heading">Lesson &amp; Course Resources</h4>
                            <ul class="lms-resource-links">
                                <?php foreach ($resources as $res): ?>
                                    <li>
                                        <a href="<?= BASE_URL ?>/student/resource/<?= (int)$res['id'] ?>" target="_blank" rel="noopener noreferrer" class="lms-resource-link">
                                            <span class="material-symbols-outlined lms-resource-link-icon" aria-hidden="true"><?= (($res['resource_type'] ?? '') === 'link') ? 'open_in_new' : 'download' ?></span>
                                            <span class="lms-resource-link-content">
                                                <span class="lms-resource-link-title"><?= htmlspecialchars((string)$res['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span><?php if (!empty($res['description'])): ?><span class="lms-resource-link-desc"> &middot; <?= htmlspecialchars((string)$res['description'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span><?php endif; ?>
                                            </span>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </section>
                    <?php endif; ?>

                    <!-- Bottom Lesson Completion Bar & Certificate Unlock Banner -->
                    <?php if (!empty($has_access)): ?>
                        <div id="certUnlockedBanner" class="lms-alert lms-alert-success lms-cert-banner" style="display:none;" role="status" aria-live="polite"></div>

                        <div id="lessonCompletionBar" class="lms-lesson-completion-bar<?= !empty($is_lesson_completed) ? ' is-completed' : '' ?>">
                            <div class="lms-completion-prompt">
                                <span id="markCompletePromptIcon" class="material-symbols-outlined lms-completion-prompt-icon" aria-hidden="true"><?= !empty($is_lesson_completed) ? 'check_circle' : 'task_alt' ?></span>
                                <div>
                                    <span id="markCompletePrompt" class="lms-completion-prompt-title"><?= !empty($is_lesson_completed) ? 'Lesson completed! Ready to continue?' : 'Finished reading this lesson?' ?></span>
                                    <span id="markCompleteSubtext" class="lms-completion-prompt-sub"><?= !empty($is_lesson_completed) ? 'Your progress has been recorded for this module.' : 'Mark this lesson complete to update your course progress.' ?></span>
                                </div>
                            </div>
                            <button type="button"
                                    id="markCompleteBtn"
                                    data-lesson-id="<?= (int)$lesson['id'] ?>"
                                    class="<?= !empty($is_lesson_completed) ? 'lms-btn-outline lms-btn-completed' : 'lms-btn-primary' ?>"
                                    <?= !empty($is_lesson_completed) ? 'disabled' : '' ?>>
                                <span id="markCompleteIcon" class="material-symbols-outlined" style="font-size:18px;" aria-hidden="true"><?= !empty($is_lesson_completed) ? 'check_circle' : 'task_alt' ?></span>
                                <span id="markCompleteText"><?= !empty($is_lesson_completed) ? 'Completed' : 'Mark Complete' ?></span>
                            </button>
                        </div>
                    <?php endif; ?>

                    <!-- Previous & Next Lesson Navigation -->
                    <nav class="lms-lesson-pagination" aria-label="Lesson pagination">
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
    let wasAlreadyCompleted = <?= !empty($is_lesson_completed) ? 'true' : 'false' ?>;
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
                    const icon = document.getElementById('markCompleteIcon');
                    const promptIcon = document.getElementById('markCompletePromptIcon');
                    const promptTitle = document.getElementById('markCompletePrompt');
                    const promptSub = document.getElementById('markCompleteSubtext');
                    const completionBar = document.getElementById('lessonCompletionBar');
                    const doneBadge = document.getElementById('lessonDoneBadge');

                    if (txt) txt.textContent = 'Completed';
                    if (icon) icon.textContent = 'check_circle';
                    if (promptIcon) promptIcon.textContent = 'check_circle';
                    if (promptTitle) promptTitle.textContent = 'Lesson completed! Ready to continue?';
                    if (promptSub) promptSub.textContent = 'Your progress has been recorded for this module.';
                    if (completionBar) completionBar.classList.add('is-completed');
                    if (doneBadge) doneBadge.hidden = false;
                    completeBtn.className = 'lms-btn-outline lms-btn-completed';

                    const bar = document.getElementById('courseProgressBar');
                    const lbl = document.getElementById('courseProgressLabel');
                    if (bar) bar.style.width = json.progress_percent + '%';
                    if (lbl) lbl.textContent = json.progress_percent + '%';

                    if (!wasAlreadyCompleted) {
                        wasAlreadyCompleted = true;
                        const sidebarCount = document.getElementById('sidebarCompletedCount');
                        if (sidebarCount) {
                            const cur = parseInt(sidebarCount.textContent || '0', 10);
                            if (!isNaN(cur)) sidebarCount.textContent = String(cur + 1);
                        }
                        const modCount = document.getElementById('activeModuleDoneCount');
                        if (modCount) {
                            const curMod = parseInt(modCount.getAttribute('data-mod-done') || '0', 10);
                            const totMod = parseInt(modCount.getAttribute('data-mod-total') || '0', 10);
                            if (!isNaN(curMod) && !isNaN(totMod)) {
                                const nextMod = Math.min(totMod, curMod + 1);
                                modCount.setAttribute('data-mod-done', String(nextMod));
                                modCount.textContent = nextMod + '/' + totMod + ' completed';
                            }
                        }
                        const activeNav = document.querySelector('.lms-player-lesson-link.active');
                        if (activeNav) {
                            activeNav.classList.add('completed');
                            const navIcon = activeNav.querySelector('.material-symbols-outlined');
                            if (navIcon) navIcon.textContent = 'check_circle';
                        }
                    }

                    if (json.certificate_code) {
                        const banner = document.getElementById('certUnlockedBanner');
                        if (banner) {
                            banner.style.display = 'block';
                            banner.textContent = '';
                            const strong = document.createElement('strong');
                            strong.textContent = 'Congratulations! ';
                            banner.appendChild(strong);
                            banner.appendChild(document.createTextNode('You completed this course. '));
                            const certLink = document.createElement('a');
                            certLink.href = '<?= BASE_URL ?>/student/certificate/' + encodeURIComponent(String(json.certificate_code));
                            certLink.target = '_blank';
                            certLink.rel = 'noopener noreferrer';
                            certLink.style.color = '#065f46';
                            certLink.style.fontWeight = '700';
                            certLink.style.textDecoration = 'underline';
                            certLink.textContent = 'View Your Certificate';
                            banner.appendChild(certLink);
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

    // 2. Interactive Activity Lab handlers (Single-Question Auto-Advance Stepper + Checklist)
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

    function prefersReducedMotion() {
        return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    }

    const stepperCards = Array.from(document.querySelectorAll('.lesson-activity-card--stepper'));
    const AUTO_ADVANCE_MS = 1450;
    const LEAVE_MS = 200;
    const ENTER_MS = 250;

    stepperCards.forEach(function (card, cardIdx) {
        const activityIndex = card.getAttribute('data-activity-index') || String(cardIdx + 1);
        const rows = Array.from(card.querySelectorAll('.activity-question-row'));
        const totalSteps = rows.length;
        if (totalSteps === 0) return;

        const stageEl = card.querySelector('.activity-stage');
        const summaryEl = card.querySelector('.activity-summary');
        const summaryTitleEl = card.querySelector('.activity-summary-title');
        const summaryScoreEl = card.querySelector('.activity-summary-score');
        const summaryIconEl = card.querySelector('.activity-summary-icon .material-symbols-outlined');
        const counterEl = card.querySelector('.activity-step-counter');
        const progressTrackEl = card.querySelector('.activity-progress-track');
        const progressFillEl = card.querySelector('.activity-progress-fill');
        const dots = Array.from(card.querySelectorAll('.activity-dot'));
        const navEl = card.querySelector('.activity-nav');
        const prevBtn = card.querySelector('.activity-prev-btn');
        const nextBtn = card.querySelector('.activity-next-btn');
        const nextBtnLabel = nextBtn ? nextBtn.querySelector('span:not(.material-symbols-outlined)') : null;
        const reviewBtn = card.querySelector('.activity-review-btn');
        const retryBtn = card.querySelector('.activity-retry-btn');

        let currentStep = 0;
        let showingSummary = false;
        let isTransitioning = false;
        let autoAdvanceTimer = null;
        const answers = {};

        function stateKeyFor(stepIdx) {
            return (stepperCards.length > 1) ? ('a' + activityIndex + '_q_' + stepIdx) : ('q_' + stepIdx);
        }

        function clearAutoAdvance() {
            if (autoAdvanceTimer) {
                clearTimeout(autoAdvanceTimer);
                autoAdvanceTimer = null;
            }
            rows.forEach(function (r) {
                const fb = r.querySelector('.activity-feedback');
                if (fb) fb.classList.remove('is-auto-advancing');
            });
        }

        function getScoreStats() {
            let answeredCount = 0;
            let correctCount = 0;
            Object.keys(answers).forEach(function (k) {
                if (answers[k]) {
                    answeredCount++;
                    if (answers[k].correct) correctCount++;
                }
            });
            return { answeredCount: answeredCount, correctCount: correctCount };
        }

        function updateSummaryContent() {
            const stats = getScoreStats();
            if (summaryScoreEl) {
                summaryScoreEl.textContent = stats.correctCount + ' of ' + totalSteps + ' correct';
            }
            if (summaryEl) {
                const isPerfect = (stats.correctCount === totalSteps && totalSteps > 0);
                summaryEl.classList.toggle('is-perfect', isPerfect);
                if (summaryTitleEl) {
                    if (isPerfect) {
                        summaryTitleEl.textContent = 'Perfect Score!';
                    } else if (stats.correctCount >= Math.ceil(totalSteps * 0.6)) {
                        summaryTitleEl.textContent = 'Great Work!';
                    } else {
                        summaryTitleEl.textContent = 'Lab Complete';
                    }
                }
                if (summaryIconEl) {
                    if (isPerfect) {
                        summaryIconEl.textContent = 'emoji_events';
                    } else if (stats.correctCount >= Math.ceil(totalSteps * 0.6)) {
                        summaryIconEl.textContent = 'task_alt';
                    } else {
                        summaryIconEl.textContent = 'fact_check';
                    }
                }
            }
        }

        function syncChrome() {
            const stats = getScoreStats();
            const pct = totalSteps > 0 ? Math.round((stats.answeredCount / totalSteps) * 100) : 0;

            if (progressFillEl) progressFillEl.style.width = pct + '%';
            if (progressTrackEl) progressTrackEl.setAttribute('aria-valuenow', String(stats.answeredCount));

            if (counterEl) {
                counterEl.textContent = showingSummary
                    ? ('Done (' + stats.correctCount + '/' + totalSteps + ')')
                    : ((currentStep + 1) + ' / ' + totalSteps);
            }

            dots.forEach(function (dot, dotIdx) {
                const isActiveDot = !showingSummary && dotIdx === currentStep;
                const ans = answers[dotIdx];
                dot.classList.toggle('is-active', isActiveDot);
                dot.classList.toggle('is-answered-correct', !!(ans && ans.correct));
                dot.classList.toggle('is-answered-wrong', !!(ans && !ans.correct));
                if (isActiveDot) {
                    dot.setAttribute('aria-current', 'step');
                } else {
                    dot.removeAttribute('aria-current');
                }
            });

            if (navEl) navEl.hidden = showingSummary;
            if (prevBtn) prevBtn.disabled = showingSummary || currentStep <= 0;
            if (nextBtn) {
                if (showingSummary) {
                    nextBtn.disabled = true;
                    nextBtn.setAttribute('aria-label', 'View lab summary');
                } else if (currentStep < totalSteps - 1) {
                    nextBtn.disabled = false;
                    if (nextBtnLabel) nextBtnLabel.textContent = 'Next';
                    nextBtn.setAttribute('aria-label', 'Next question');
                } else {
                    const canFinish = !!(answers[currentStep] || stats.answeredCount === totalSteps);
                    nextBtn.disabled = !canFinish;
                    if (nextBtnLabel) nextBtnLabel.textContent = canFinish ? 'Summary' : 'Next';
                    nextBtn.setAttribute('aria-label', canFinish ? 'View lab summary' : 'Next question');
                }
            }
        }

        function transitionPanels(outEl, inEl, direction, onMidpoint) {
            if (!inEl) return;
            const leaveClass = (direction === 'prev') ? 'is-leaving-prev' : 'is-leaving-next';
            const enterClass = (direction === 'prev') ? 'is-entering-prev' : 'is-entering-next';

            if (prefersReducedMotion() || !outEl || outEl === inEl) {
                if (outEl && outEl !== inEl) {
                    outEl.classList.remove('is-active', 'is-leaving-next', 'is-leaving-prev', 'is-entering-next', 'is-entering-prev');
                    outEl.hidden = true;
                }
                if (typeof onMidpoint === 'function') onMidpoint();
                inEl.classList.remove('is-leaving-next', 'is-leaving-prev', 'is-entering-next', 'is-entering-prev');
                inEl.hidden = false;
                inEl.classList.add('is-active');
                isTransitioning = false;
                syncChrome();
                return;
            }

            isTransitioning = true;
            outEl.classList.remove('is-entering-next', 'is-entering-prev', 'is-leaving-next', 'is-leaving-prev');
            outEl.classList.add(leaveClass);

            setTimeout(function () {
                outEl.classList.remove('is-active', 'is-leaving-next', 'is-leaving-prev');
                outEl.hidden = true;

                if (typeof onMidpoint === 'function') onMidpoint();

                inEl.classList.remove('is-leaving-next', 'is-leaving-prev', 'is-entering-next', 'is-entering-prev');
                inEl.classList.add(enterClass);
                inEl.hidden = false;
                inEl.classList.add('is-active');
                void inEl.offsetWidth;

                requestAnimationFrame(function () {
                    inEl.classList.remove('is-entering-next', 'is-entering-prev');
                });

                syncChrome();

                setTimeout(function () {
                    isTransitioning = false;
                }, ENTER_MS);
            }, LEAVE_MS);
        }

        function goToStep(targetIdx, direction) {
            if (isTransitioning) return;
            if (targetIdx < 0 || targetIdx >= totalSteps) return;
            clearAutoAdvance();

            if (!showingSummary && targetIdx === currentStep) {
                syncChrome();
                return;
            }

            const outEl = showingSummary ? summaryEl : rows[currentStep];
            const inEl = rows[targetIdx];
            const dir = direction || (showingSummary ? 'prev' : (targetIdx > currentStep ? 'next' : 'prev'));

            transitionPanels(outEl, inEl, dir, function () {
                showingSummary = false;
                currentStep = targetIdx;
                if (stageEl) stageEl.hidden = false;
                if (summaryEl) summaryEl.hidden = true;
                rows.forEach(function (r, idx) {
                    if (idx !== targetIdx) {
                        r.hidden = true;
                        r.classList.remove('is-active');
                    }
                });
            });
        }

        function showSummary(direction) {
            if (isTransitioning || showingSummary || !summaryEl) return;
            clearAutoAdvance();
            updateSummaryContent();

            const outEl = rows[currentStep];
            transitionPanels(outEl, summaryEl, direction || 'next', function () {
                showingSummary = true;
                if (stageEl) stageEl.hidden = true;
                rows.forEach(function (r) {
                    r.hidden = true;
                    r.classList.remove('is-active');
                });
            });
        }

        rows.forEach(function (row, stepIdx) {
            const correct = row.getAttribute('data-correct-answer') || '';
            const feedback = row.querySelector('.activity-feedback');
            const explanation = feedback ? (feedback.getAttribute('data-explanation') || '') : '';
            const optionBtns = Array.from(row.querySelectorAll('.activity-option-btn'));

            optionBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (isTransitioning || showingSummary || stepIdx !== currentStep) return;
                    clearAutoAdvance();

                    const chosen = btn.getAttribute('data-option') || '';
                    const isCorrect = (chosen === correct);

                    optionBtns.forEach(function (b) {
                        b.classList.remove('is-correct', 'is-wrong', 'is-correct-hint');
                    });
                    btn.classList.add(isCorrect ? 'is-correct' : 'is-wrong');

                    if (!isCorrect && correct !== '') {
                        optionBtns.forEach(function (b) {
                            if ((b.getAttribute('data-option') || '') === correct) {
                                b.classList.add('is-correct-hint');
                            }
                        });
                    }

                    if (feedback) {
                        feedback.hidden = false;
                        feedback.className = 'activity-feedback ' + (isCorrect ? 'correct' : 'incorrect');
                        feedback.textContent = (isCorrect ? 'Correct! ' : 'Not quite. ') + explanation;
                        void feedback.offsetWidth;
                        feedback.classList.add('is-auto-advancing');
                    }

                    answers[stepIdx] = { chosen: chosen, correct: isCorrect };
                    activityState[stateKeyFor(stepIdx)] = { chosen: chosen, correct: isCorrect };
                    persistActivityState();
                    syncChrome();

                    autoAdvanceTimer = setTimeout(function () {
                        autoAdvanceTimer = null;
                        if (feedback) feedback.classList.remove('is-auto-advancing');
                        if (showingSummary || isTransitioning || currentStep !== stepIdx) return;
                        if (currentStep < totalSteps - 1) {
                            goToStep(currentStep + 1, 'next');
                        } else {
                            showSummary('next');
                        }
                    }, AUTO_ADVANCE_MS);
                });
            });
        });

        dots.forEach(function (dot) {
            dot.addEventListener('click', function () {
                const targetIdx = parseInt(dot.getAttribute('data-step-target') || '0', 10);
                if (!isNaN(targetIdx)) {
                    goToStep(targetIdx);
                }
            });
        });

        if (prevBtn) {
            prevBtn.addEventListener('click', function () {
                if (currentStep > 0) {
                    goToStep(currentStep - 1, 'prev');
                }
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', function () {
                if (currentStep < totalSteps - 1) {
                    goToStep(currentStep + 1, 'next');
                } else if (answers[currentStep] || getScoreStats().answeredCount === totalSteps) {
                    showSummary('next');
                }
            });
        }

        if (reviewBtn) {
            reviewBtn.addEventListener('click', function () {
                goToStep(0, 'prev');
            });
        }

        if (retryBtn) {
            retryBtn.addEventListener('click', function () {
                if (isTransitioning) return;
                clearAutoAdvance();

                rows.forEach(function (row, idx) {
                    delete answers[idx];
                    delete activityState[stateKeyFor(idx)];
                    row.querySelectorAll('.activity-option-btn').forEach(function (b) {
                        b.classList.remove('is-correct', 'is-wrong', 'is-correct-hint');
                    });
                    const fb = row.querySelector('.activity-feedback');
                    if (fb) {
                        fb.hidden = true;
                        fb.className = 'activity-feedback';
                        fb.textContent = '';
                    }
                });

                persistActivityState();
                goToStep(0, 'prev');
            });
        }

        syncChrome();
    });

    document.querySelectorAll('.activity-check-input').forEach(function (chk) {
        chk.addEventListener('change', function () {
            activityState[chk.id] = chk.checked;
            persistActivityState();
        });
    });

    // 3. Code Sandbox Copy-to-Clipboard handler (Clipboard API + localhost execCommand fallback)
    const copyAnnouncer = document.createElement('div');
    copyAnnouncer.setAttribute('aria-live', 'polite');
    copyAnnouncer.className = 'sr-only';
    document.body.appendChild(copyAnnouncer);

    function fallbackCopyText(text) {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        ta.style.left = '-9999px';
        document.body.appendChild(ta);
        ta.select();
        let copied = false;
        try {
            copied = document.execCommand('copy');
        } catch (e) {
            copied = false;
        }
        document.body.removeChild(ta);
        return copied;
    }

    document.querySelectorAll('[data-copy-code]').forEach(function (btn) {
        let resetTimer = null;
        btn.addEventListener('click', async function () {
            const sandbox = btn.closest('.lesson-code-block');
            const codeEl = sandbox ? sandbox.querySelector('pre code') : null;
            if (!codeEl) return;

            const rawCode = codeEl.textContent || '';
            let success = false;

            if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function' && window.isSecureContext) {
                try {
                    await navigator.clipboard.writeText(rawCode);
                    success = true;
                } catch (e) {
                    success = fallbackCopyText(rawCode);
                }
            } else {
                success = fallbackCopyText(rawCode);
            }

            if (success) {
                const labelEl = btn.querySelector('.lms-copy-label');
                const iconEl = btn.querySelector('.lms-copy-icon');
                btn.classList.add('is-copied');
                if (labelEl) labelEl.textContent = 'Copied!';
                if (iconEl) iconEl.textContent = 'check';
                copyAnnouncer.textContent = 'Code copied to clipboard.';

                if (resetTimer) clearTimeout(resetTimer);
                resetTimer = setTimeout(function () {
                    btn.classList.remove('is-copied');
                    if (labelEl) labelEl.textContent = 'Copy';
                    if (iconEl) iconEl.textContent = 'content_copy';
                }, 2000);
            }
        });
    });

    // 4. Progressive fallback if CDN Alpine.js is blocked/offline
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
