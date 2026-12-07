<?php
/**
 * Training Detail View
 */
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/css/training-detail.css?v=<?= file_exists(ROOT_PATH . '/css/training-detail.css') ? filemtime(ROOT_PATH . '/css/training-detail.css') : 1 ?>" />
<link rel="stylesheet" href="<?= BASE_URL ?>/css/lms.css?v=<?= file_exists(ROOT_PATH . '/css/lms.css') ? filemtime(ROOT_PATH . '/css/lms.css') : 1 ?>" />

<!-- ====== Page Header ====== -->
<section class="page-header">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <?php
                    $title = $training ? htmlspecialchars(strip_tags(stripslashes($training['training_name']))) : 'Training Detail';
                    $words = explode(' ', $title);
                    if (count($words) > 1) {
                        $lastWord = array_pop($words);
                        $displayTitle = implode(' ', $words) . ' <span>' . $lastWord . '</span>';
                    } else {
                        $displayTitle = '<span>' . $title . '</span>';
                    }
                ?>
                <h1 class="page-title"><?= $displayTitle; ?></h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb-custom">
                        <li class="breadcrumb-item-custom">
                            <a href="<?= BASE_URL ?>/" title="Home">Home</a>
                        </li>
                        <li class="breadcrumb-item-custom">
                            <a href="<?= BASE_URL ?>/trainings" title="Trainings">Trainings</a>
                        </li>
                        <li class="breadcrumb-item-custom active" aria-current="page">
                            <?= htmlspecialchars(mb_strimwidth($title, 0, 36, '…')) ?>
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</section>

<section class="detail-section">
    <?php if ($training):
        $rawDetailImg = trim($training['image_url'] ?? $training['training_image'] ?? '');
        $detailImage = $rawDetailImg !== '' ? resolvePath($rawDetailImg) : '';
        $hasDetailImg = ($rawDetailImg !== '');

        // Resolve dynamic cohort and training schedule
        $cohortDates = !empty($active_cohort) ? $active_cohort : (!empty($upcoming_cohort) ? $upcoming_cohort : null);
        $effectiveStartDate = !empty($cohortDates['start_date']) ? $cohortDates['start_date'] : ($training['start_date'] ?? '');
        $effectiveEndDate   = !empty($cohortDates['end_date']) ? $cohortDates['end_date'] : ($training['end_date'] ?? '');

        // Dynamic schedule strings
        if (!empty($effectiveStartDate)) {
            $scheduleSidebar = date('M d, Y', strtotime($effectiveStartDate));
            $scheduleDetails = date('jS F, Y', strtotime($effectiveStartDate));
            if (!empty($effectiveEndDate)) {
                $scheduleSidebar .= ' – ' . date('M d, Y', strtotime($effectiveEndDate));
                $scheduleDetails .= ' – ' . date('jS F, Y', strtotime($effectiveEndDate));
            }
        } else {
            $scheduleSidebar = "Flexible / TBD";
            $scheduleDetails = "Flexible / TBD";
        }

        // Dynamic duration string
        $durationText = "Self-Paced / Cohort";
        if (!empty($effectiveStartDate) && !empty($effectiveEndDate)) {
            $start = new DateTime($effectiveStartDate);
            $end = new DateTime($effectiveEndDate);
            $interval = $start->diff($end);
            $days = (int) $interval->days + 1;
            $weeks = intdiv($days, 7);
            $remDays = $days % 7;
            $parts = [];
            if ($weeks > 0) $parts[] = $weeks . ' ' . ($weeks === 1 ? 'Week' : 'Weeks');
            if ($remDays > 0) $parts[] = $remDays . ' ' . ($remDays === 1 ? 'Day' : 'Days');
            $durationText = !empty($parts) ? implode(', ', $parts) : '1 Day';
        } elseif (!empty($effectiveStartDate)) {
            $durationText = "1 Day";
        }

        // Dynamic Session Time
        $sessionTime = !empty($training['training_time']) ? htmlspecialchars(stripslashes($training['training_time'])) : '08:00AM – 01:00PM';

        // Cohort Label
        $cohortBadgeLabel = !empty($active_cohort['cohort_name']) ? $active_cohort['cohort_name'] : (!empty($upcoming_cohort['cohort_name']) ? $upcoming_cohort['cohort_name'] : 'Cohort Intake');
    ?>
        <div class="container">
            <div class="mb-4">
                <a href="<?= BASE_URL ?>/trainings" class="back-nav-link">
                    <span class="material-symbols-outlined">keyboard_backspace</span>
                    <span>Back to Training Programs</span>
                </a>
            </div>

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="project_screen">
                        <?php if ($hasDetailImg): ?>
                            <img src="<?= htmlspecialchars($detailImage) ?>"
                                 alt="<?= $title ?>"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';" />
                        <?php endif; ?>
                        <div class="detail-img-fallback" style="display: <?= $hasDetailImg ? 'none' : 'flex' ?>;" aria-hidden="true">
                            <svg class="fallback-svg-icon" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <rect x="6" y="10" width="52" height="44" rx="6" stroke="currentColor" stroke-width="2.5" stroke-dasharray="4 3"/>
                                <path d="M32 20L16 28L32 36L48 28L32 20Z" stroke="#f48221" stroke-width="2.5" stroke-linejoin="round"/>
                                <path d="M22 31V40C22 42.5 26.5 45 32 45C37.5 45 42 42.5 42 40V31" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
                            </svg>
                            <span class="fallback-label">Program Preview</span>
                        </div>
                    </div>

                    <div class="project_description">
                        <span class="section-eyebrow">
                            <svg class="eyebrow-line-svg" width="38" height="12" viewBox="0 0 38 12" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                <rect x="0" y="1.5" width="3" height="9" rx="0.5" fill="#f48221"/>
                                <rect x="4" y="5.25" width="34" height="1.5" rx="0.5" fill="#cbd5e1"/>
                            </svg>
                            <span class="eyebrow-label-text">Program Overview</span>
                            <svg class="eyebrow-line-svg" width="38" height="12" viewBox="0 0 38 12" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                <rect x="0" y="5.25" width="34" height="1.5" rx="0.5" fill="#cbd5e1"/>
                                <rect x="35" y="1.5" width="3" height="9" rx="0.5" fill="#f48221"/>
                            </svg>
                        </span>
                        <br>
                        <h3>About this <span>Program</span></h3>
                        <div class="program-lead-text"><?= nl2br(htmlspecialchars(stripslashes($training['training_description'] ?? ''))); ?></div>
                        <?php if (!empty($training['training_details'])): ?>
                            <?php
                            $rawDetails = stripslashes($training['training_details']);

                            $detailsBoxHtml = '<div class="program-details-minimal">
                                <h4 class="details-heading">Program Details</h4>
                                <div class="program-details-table-wrap">
                                    <table class="program-details-table">
                                        <tbody>
                                            <tr>
                                                <td class="detail-key">Date:</td>
                                                <td class="detail-val">' . htmlspecialchars($scheduleDetails) . '</td>
                                                <td class="detail-key">Duration:</td>
                                                <td class="detail-val">' . htmlspecialchars($durationText) . '</td>
                                            </tr>
                                            <tr>
                                                <td class="detail-key">Days:</td>
                                                <td class="detail-val">Mondays – Fridays</td>
                                                <td class="detail-key">Time:</td>
                                                <td class="detail-val">' . $sessionTime . ' daily</td>
                                            </tr>
                                            <tr>
                                                <td class="detail-key">Location:</td>
                                                <td class="detail-val" colspan="3">Flat 3, Abinsa House, Zaria road, Kano</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>';

                            if (preg_match('/<p><strong>Programm?e Details:<\/strong><\/p>\s*<ul>.*?<\/ul>/si', $rawDetails)) {
                                $processedDetails = preg_replace('/<p><strong>Programm?e Details:<\/strong><\/p>\s*<ul>.*?<\/ul>/si', $detailsBoxHtml, $rawDetails);
                            } else {
                                $processedDetails = $rawDetails . "\n" . $detailsBoxHtml;
                            }
                            ?>
                            <div class="training-rich-content rich-text-content">
                                <?= $processedDetails; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($learning_objectives)): ?>
                    <div class="lms-objectives-card">
                        <h3 class="lms-section-heading">
                            <span class="material-symbols-outlined" aria-hidden="true">checklist</span>
                            <span>What You Will Learn</span>
                        </h3>
                        <ul class="lms-objectives-grid">
                            <?php foreach ($learning_objectives as $obj): ?>
                                <li>
                                    <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                                    <span><?= htmlspecialchars((string)$obj) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php if (!empty($training['prerequisites'])): ?>
                            <div class="mt-3 pt-3 border-top">
                                <strong class="d-block mb-1" style="font-size:0.88rem; color:#0f172a;">Prerequisites</strong>
                                <p class="mb-0 text-muted" style="font-size:0.88rem;"><?= htmlspecialchars((string)$training['prerequisites']) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($curriculum_modules)): ?>
                    <?php
                        $totalLessonsCount = 0;
                        foreach ($curriculum_modules as $cm) {
                            $totalLessonsCount += count($cm['lessons'] ?? []);
                        }
                        $courseSlugSafe = trim((string)($training['slug'] ?? ''));
                        $hasActiveEnrollment = !empty($learner_enrollment) && in_array($learner_enrollment['enrollment_status'] ?? '', ['active', 'completed'], true);
                    ?>
                    <div class="lms-curriculum-card">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <h3 class="lms-section-heading mb-0">
                                <span class="material-symbols-outlined" aria-hidden="true">menu_book</span>
                                <span>Course Curriculum</span>
                            </h3>
                            <span class="text-muted" style="font-size:0.84rem; font-weight:600;">
                                <?= count($curriculum_modules) ?> Modules &bull; <?= $totalLessonsCount ?> Lessons
                            </span>
                        </div>

                        <?php foreach ($curriculum_modules as $mIdx => $mod): ?>
                        <div class="lms-module-accordion" x-data="{ open: <?= $mIdx === 0 ? 'true' : 'false' ?> }">
                            <button type="button" class="lms-module-trigger" @click="open = !open" :aria-expanded="open">
                                <div>
                                    <div class="lms-module-title"><?= htmlspecialchars((string)$mod['title']) ?></div>
                                    <?php if (!empty($mod['summary'])): ?>
                                        <div class="text-muted" style="font-size:0.8rem; margin-top:2px;"><?= htmlspecialchars((string)$mod['summary']) ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="lms-module-meta"><?= count($mod['lessons'] ?? []) ?> items</span>
                                    <span class="material-symbols-outlined" style="font-size:20px; transition:transform .2s;" :style="open ? 'transform:rotate(180deg)' : ''">expand_more</span>
                                </div>
                            </button>
                            <ul class="lms-lesson-list" x-show="open" x-collapse>
                                <?php foreach (($mod['lessons'] ?? []) as $les):
                                    $lType = $les['lesson_type'] ?? 'text';
                                    $lIcon = match ($lType) {
                                        'video' => 'play_circle',
                                        'interactive' => 'science',
                                        'assessment' => 'quiz',
                                        'resource' => 'description',
                                        'assignment' => 'assignment',
                                        default => 'article',
                                    };
                                    $canPreview = !empty($les['is_preview']);
                                    $lessonHref = ($courseSlugSafe !== '' && ($hasActiveEnrollment || $canPreview))
                                        ? BASE_URL . '/student/course/' . rawurlencode($courseSlugSafe) . '/lesson/' . rawurlencode((string)$les['slug'])
                                        : null;
                                ?>
                                <li class="lms-lesson-row">
                                    <div class="lms-lesson-left">
                                        <span class="material-symbols-outlined" aria-hidden="true"><?= $lIcon ?></span>
                                        <div>
                                            <?php if ($lessonHref !== null): ?>
                                                <a href="<?= htmlspecialchars($lessonHref) ?>" class="text-dark fw-semibold text-decoration-none">
                                                    <?= htmlspecialchars((string)$les['title']) ?>
                                                </a>
                                            <?php else: ?>
                                                <span><?= htmlspecialchars((string)$les['title']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                        <span class="text-muted" style="font-size:0.78rem;"><?= (int)($les['duration_minutes'] ?? 15) ?> min</span>
                                        <?php if ($hasActiveEnrollment && $lessonHref !== null): ?>
                                            <a href="<?= htmlspecialchars($lessonHref) ?>" class="lms-preview-badge">Open</a>
                                        <?php elseif ($canPreview && $lessonHref !== null): ?>
                                            <a href="<?= htmlspecialchars($lessonHref) ?>" class="lms-preview-badge">Free Preview</a>
                                        <?php else: ?>
                                            <span class="material-symbols-outlined text-muted" style="font-size:16px;" title="Enroll to unlock">lock</span>
                                        <?php endif; ?>
                                    </div>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($course_glossary)): ?>
                    <div class="lms-glossary-card" x-data="{ showGlossary: false }">
                        <div class="d-flex justify-content-between align-items-center">
                            <h3 class="lms-section-heading mb-0">
                                <span class="material-symbols-outlined" aria-hidden="true">dictionary</span>
                                <span>Course Glossary (<?= count($course_glossary) ?> Terms)</span>
                            </h3>
                            <button type="button" class="lms-btn-outline" @click="showGlossary = !showGlossary" x-text="showGlossary ? 'Hide Glossary' : 'Inspect Terms'"></button>
                        </div>
                        <div x-show="showGlossary" x-collapse class="mt-3">
                            <div class="lesson-table-wrap">
                                <table class="lesson-block-table">
                                    <thead>
                                        <tr><th>Term</th><th>Category</th><th>Definition</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($course_glossary as $g): ?>
                                            <tr>
                                                <td><strong><?= htmlspecialchars((string)($g['term'] ?? '')) ?></strong></td>
                                                <td><?= htmlspecialchars((string)($g['category'] ?? '')) ?></td>
                                                <td><?= htmlspecialchars((string)($g['definition'] ?? '')) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="col-lg-4">
                    <div class="sidebar-card">
                        <div class="sidebar-header">
                            <span class="sidebar-badge">Enrollment Details</span>
                            <h5 class="sidebar-title">Course Information</h5>
                        </div>
                        <ul class="info-list">
                            <li class="info-item">
                                <span class="info-icon-box">
                                    <span class="material-symbols-outlined">calendar_today</span>
                                </span>
                                <div class="info-meta">
                                    <span class="info-label">Schedule</span>
                                    <span class="info-value"><?= htmlspecialchars($scheduleSidebar) ?></span>
                                </div>
                            </li>
                            <li class="info-item">
                                <span class="info-icon-box">
                                    <span class="material-symbols-outlined">schedule</span>
                                </span>
                                <div class="info-meta">
                                    <span class="info-label">Session Time</span>
                                    <span class="info-value"><?= $sessionTime ?></span>
                                </div>
                            </li>
                            <li class="info-item">
                                <span class="info-icon-box">
                                    <span class="material-symbols-outlined">hourglass_empty</span>
                                </span>
                                <div class="info-meta">
                                    <span class="info-label">Duration</span>
                                    <span class="info-value"><?= htmlspecialchars($durationText) ?></span>
                                </div>
                            </li>
                            <li class="info-item">
                                <span class="info-icon-box">
                                    <span class="material-symbols-outlined">verified</span>
                                </span>
                                <div class="info-meta">
                                    <span class="info-label">Graduates</span>
                                    <span class="info-value"><?= number_format($training['certified_count'] ?? 0) ?> Certified Candidates</span>
                                </div>
                            </li>
                            <li class="info-item">
                                <span class="info-icon-box">
                                    <span class="material-symbols-outlined">language</span>
                                </span>
                                <div class="info-meta">
                                    <span class="info-label">Instruction Language</span>
                                    <span class="info-value">English</span>
                                </div>
                            </li>
                            <li class="info-item">
                                <span class="info-icon-box">
                                    <span class="material-symbols-outlined"><?= !empty($payment_info['payments_enabled']) ? 'payments' : 'card_giftcard' ?></span>
                                </span>
                                <div class="info-meta">
                                    <span class="info-label">Training Fee</span>
                                    <span class="info-value" style="font-weight: 700; color: <?= !empty($payment_info['payments_enabled']) ? '#f48221' : '#047857' ?>;">
                                        <?= !empty($payment_info['payments_enabled']) ? format_naira($payment_info['amount_kobo'] ?? 0) : 'Free' ?>
                                    </span>
                                </div>
                            </li>
                        </ul>

                        <?php
                            $isOnlineCourse = !empty($training['is_online_course']) || !empty($curriculum_modules);
                            $courseSlugUrl = trim((string)($training['slug'] ?? ''));
                            $hasActiveEnrollment = !empty($learner_enrollment) && in_array($learner_enrollment['enrollment_status'] ?? '', ['active', 'completed'], true);
                            $isPaidOnline = !empty($payment_info['payments_enabled']) && ((int)($payment_info['amount_kobo'] ?? 0) > 0);
                            $returnPath = $courseSlugUrl !== '' ? ('trainings/' . $courseSlugUrl) : ('trainings/detail?id=' . (int)$training['id']);
                        ?>
                        <?php if (!empty($_SESSION['student_error'])): ?>
                            <div class="lms-alert lms-alert-error mt-3"><?= htmlspecialchars($_SESSION['student_error']); unset($_SESSION['student_error']); ?></div>
                        <?php endif; ?>
                        <?php if (!empty($_SESSION['student_success'])): ?>
                            <div class="lms-alert lms-alert-success mt-3"><?= htmlspecialchars($_SESSION['student_success']); unset($_SESSION['student_success']); ?></div>
                        <?php endif; ?>

                        <?php if ($isOnlineCourse): ?>
                            <div class="p-3 rounded-3 mb-3" style="background:#f8fafc; border:1px solid #e2e8f0;">
                                <div class="d-flex justify-content-between align-items-center mb-1" style="font-size:0.8rem;">
                                    <span class="text-muted">Skill Level</span>
                                    <strong class="text-dark"><?= htmlspecialchars((string)($training['skill_level'] ?? 'Beginner')) ?></strong>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-1" style="font-size:0.8rem;">
                                    <span class="text-muted">Format</span>
                                    <strong class="text-dark"><?= htmlspecialchars((string)($training['learning_format'] ?? 'Self-Paced Online')) ?></strong>
                                </div>
                                <?php if (!empty($training['duration_label'])): ?>
                                <div class="d-flex justify-content-between align-items-center" style="font-size:0.8rem;">
                                    <span class="text-muted">Duration</span>
                                    <strong class="text-dark"><?= htmlspecialchars((string)$training['duration_label']) ?></strong>
                                </div>
                                <?php endif; ?>
                            </div>

                            <?php if ($hasActiveEnrollment): ?>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between small mb-1">
                                        <span class="fw-semibold text-success">Enrolled</span>
                                        <span class="fw-bold"><?= (int)($learner_enrollment['progress_percent'] ?? 0) ?>%</span>
                                    </div>
                                    <div class="lms-progress-track">
                                        <div class="lms-progress-fill" style="width: <?= (int)($learner_enrollment['progress_percent'] ?? 0) ?>%;"></div>
                                    </div>
                                </div>
                                <a href="<?= BASE_URL ?>/student/course/<?= rawurlencode($courseSlugUrl) ?>" class="register-btn-large">
                                    <span>Continue Learning</span>
                                    <span class="material-symbols-outlined">play_arrow</span>
                                </a>
                                <a href="<?= BASE_URL ?>/student/dashboard" class="lms-btn-outline w-100 mt-2">Go to Learner Dashboard</a>
                            <?php elseif (!empty($is_learner_logged_in)): ?>
                                <form method="POST" action="<?= BASE_URL ?>/student/enroll" class="m-0">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? CSRF::generateToken()) ?>">
                                    <input type="hidden" name="course_id" value="<?= (int)$training['id'] ?>">
                                    <button type="submit" class="register-btn-large w-100 border-0">
                                        <span><?= $isPaidOnline ? ('Enroll & Pay ' . format_naira($payment_info['amount_kobo'] ?? 0)) : 'Enroll Now (Free)' ?></span>
                                        <span class="material-symbols-outlined">arrow_forward</span>
                                    </button>
                                </form>
                            <?php else: ?>
                                <a href="<?= BASE_URL ?>/student/register?return_to=<?= urlencode($returnPath) ?>" class="register-btn-large">
                                    <span><?= $isPaidOnline ? ('Register & Enroll (' . format_naira($payment_info['amount_kobo'] ?? 0) . ')') : 'Create Account to Enroll' ?></span>
                                    <span class="material-symbols-outlined">arrow_forward</span>
                                </a>
                                <div class="text-center mt-2" style="font-size:0.84rem;">
                                    Already have an account? <a href="<?= BASE_URL ?>/student/login?return_to=<?= urlencode($returnPath) ?>" style="color:#f48221; font-weight:600;">Sign In</a>
                                </div>
                            <?php endif; ?>
                        <?php elseif (!empty($training['registration_available']) && !empty($active_cohort)): ?>
                            <?php
                            $badgeData = resolve_training_status_badge($training, $active_cohort);
                            $btnLabel = resolve_enroll_button_label($training['training_name'] ?? '', $active_cohort['cohort_name'] ?? null);
                            ?>
                            <div class="cohort-callout-panel">
                                <div class="cohort-callout-header">
                                    <span class="cohort-status-pill <?= htmlspecialchars($badgeData['status_class']) ?>">
                                        <span class="cohort-status-dot"></span>
                                        <?= htmlspecialchars($badgeData['badge_text']) ?>
                                    </span>
                                </div>
                                <h6 class="cohort-panel-name"><?= htmlspecialchars($active_cohort['cohort_name']) ?></h6>
                                <div class="cohort-panel-meta">
                                    <div class="cohort-meta-line">
                                        <span class="material-symbols-outlined">calendar_month</span>
                                        <span>Classes start <strong><?= date('M d, Y', strtotime($active_cohort['start_date'])) ?></strong></span>
                                    </div>
                                    <?php if (!empty($active_cohort['registration_deadline'])): ?>
                                        <div class="cohort-meta-line deadline">
                                            <span class="material-symbols-outlined">alarm</span>
                                            <span>Deadline: <strong><?= date('M d, Y', strtotime($active_cohort['registration_deadline'])) ?></strong></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <a href="<?= BASE_URL ?>/trainings/register?id=<?= (int) $training['id']; ?>&cohort=<?= (int) $active_cohort['id']; ?>" class="register-btn-large">
                                <span><?= htmlspecialchars($btnLabel) ?></span>
                                <span class="material-symbols-outlined">arrow_forward</span>
                            </a>
                        <?php elseif (!empty($upcoming_cohort)): ?>
                            <div class="registration-closed-box">
                                <span class="material-symbols-outlined">event_upcoming</span>
                                <div>
                                    <div class="fw-600"><?= htmlspecialchars($upcoming_cohort['cohort_name']) ?></div>
                                    <span class="fs-085 text-muted">Registration opens soon. Classes begin <?= date('M d, Y', strtotime($upcoming_cohort['start_date'])) ?>.</span>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="registration-closed-box">
                                <span class="material-symbols-outlined">info</span>
                                <span>Registration is currently closed for this program</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($learning_objectives)): ?>
                    <div class="lms-objectives-card">
                        <h3 class="lms-section-heading">
                            <span class="material-symbols-outlined" aria-hidden="true">checklist</span>
                            <span>What You Will Learn</span>
                        </h3>
                        <ul class="lms-objectives-grid">
                            <?php foreach ($learning_objectives as $obj): ?>
                                <li>
                                    <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                                    <span><?= htmlspecialchars((string)$obj) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php if (!empty($training['prerequisites'])): ?>
                            <div class="mt-3 pt-3 border-top">
                                <strong class="d-block mb-1" style="font-size:0.88rem; color:#0f172a;">Prerequisites</strong>
                                <p class="mb-0 text-muted" style="font-size:0.88rem;"><?= htmlspecialchars((string)$training['prerequisites']) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($curriculum_modules)): ?>
                    <?php
                        $totalLessonsCount = 0;
                        foreach ($curriculum_modules as $cm) {
                            $totalLessonsCount += count($cm['lessons'] ?? []);
                        }
                        $courseSlugSafe = trim((string)($training['slug'] ?? ''));
                        $hasActiveEnrollment = !empty($learner_enrollment) && in_array($learner_enrollment['enrollment_status'] ?? '', ['active', 'completed'], true);
                    ?>
                    <div class="lms-curriculum-card">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <h3 class="lms-section-heading mb-0">
                                <span class="material-symbols-outlined" aria-hidden="true">menu_book</span>
                                <span>Course Curriculum</span>
                            </h3>
                            <span class="text-muted" style="font-size:0.84rem; font-weight:600;">
                                <?= count($curriculum_modules) ?> Modules &bull; <?= $totalLessonsCount ?> Lessons
                            </span>
                        </div>

                        <?php foreach ($curriculum_modules as $mIdx => $mod): ?>
                        <div class="lms-module-accordion" x-data="{ open: <?= $mIdx === 0 ? 'true' : 'false' ?> }">
                            <button type="button" class="lms-module-trigger" @click="open = !open" :aria-expanded="open">
                                <div>
                                    <div class="lms-module-title"><?= htmlspecialchars((string)$mod['title']) ?></div>
                                    <?php if (!empty($mod['summary'])): ?>
                                        <div class="text-muted" style="font-size:0.8rem; margin-top:2px;"><?= htmlspecialchars((string)$mod['summary']) ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="lms-module-meta"><?= count($mod['lessons'] ?? []) ?> items</span>
                                    <span class="material-symbols-outlined" style="font-size:20px; transition:transform .2s;" :style="open ? 'transform:rotate(180deg)' : ''">expand_more</span>
                                </div>
                            </button>
                            <ul class="lms-lesson-list" x-show="open" x-collapse>
                                <?php foreach (($mod['lessons'] ?? []) as $les):
                                    $lType = $les['lesson_type'] ?? 'text';
                                    $lIcon = match ($lType) {
                                        'video' => 'play_circle',
                                        'interactive' => 'science',
                                        'assessment' => 'quiz',
                                        'resource' => 'description',
                                        'assignment' => 'assignment',
                                        default => 'article',
                                    };
                                    $canPreview = !empty($les['is_preview']);
                                    $lessonHref = ($courseSlugSafe !== '' && ($hasActiveEnrollment || $canPreview))
                                        ? BASE_URL . '/student/course/' . rawurlencode($courseSlugSafe) . '/lesson/' . rawurlencode((string)$les['slug'])
                                        : null;
                                ?>
                                <li class="lms-lesson-row">
                                    <div class="lms-lesson-left">
                                        <span class="material-symbols-outlined" aria-hidden="true"><?= $lIcon ?></span>
                                        <div>
                                            <?php if ($lessonHref !== null): ?>
                                                <a href="<?= htmlspecialchars($lessonHref) ?>" class="text-dark fw-semibold text-decoration-none">
                                                    <?= htmlspecialchars((string)$les['title']) ?>
                                                </a>
                                            <?php else: ?>
                                                <span><?= htmlspecialchars((string)$les['title']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                        <span class="text-muted" style="font-size:0.78rem;"><?= (int)($les['duration_minutes'] ?? 15) ?> min</span>
                                        <?php if ($hasActiveEnrollment && $lessonHref !== null): ?>
                                            <a href="<?= htmlspecialchars($lessonHref) ?>" class="lms-preview-badge">Open</a>
                                        <?php elseif ($canPreview && $lessonHref !== null): ?>
                                            <a href="<?= htmlspecialchars($lessonHref) ?>" class="lms-preview-badge">Free Preview</a>
                                        <?php else: ?>
                                            <span class="material-symbols-outlined text-muted" style="font-size:16px;" title="Enroll to unlock">lock</span>
                                        <?php endif; ?>
                                    </div>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($course_glossary)): ?>
                    <div class="lms-glossary-card" x-data="{ showGlossary: false }">
                        <div class="d-flex justify-content-between align-items-center">
                            <h3 class="lms-section-heading mb-0">
                                <span class="material-symbols-outlined" aria-hidden="true">dictionary</span>
                                <span>Course Glossary (<?= count($course_glossary) ?> Terms)</span>
                            </h3>
                            <button type="button" class="lms-btn-outline" @click="showGlossary = !showGlossary" x-text="showGlossary ? 'Hide Glossary' : 'Inspect Terms'"></button>
                        </div>
                        <div x-show="showGlossary" x-collapse class="mt-3">
                            <div class="lesson-table-wrap">
                                <table class="lesson-block-table">
                                    <thead>
                                        <tr><th>Term</th><th>Category</th><th>Definition</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($course_glossary as $g): ?>
                                            <tr>
                                                <td><strong><?= htmlspecialchars((string)($g['term'] ?? '')) ?></strong></td>
                                                <td><?= htmlspecialchars((string)($g['category'] ?? '')) ?></td>
                                                <td><?= htmlspecialchars((string)($g['definition'] ?? '')) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="container text-center py-5">
            <div class="empty-detail-box">
                <span class="material-symbols-outlined empty-icon">school</span>
                <h3>Training Program Not Found</h3>
                <p>The program you are looking for may have been archived or moved.</p>
                <a href="<?= BASE_URL ?>/trainings" class="register-btn-large d-inline-flex w-auto px-4">
                    <span>Back to Trainings</span>
                    <span class="material-symbols-outlined">arrow_forward</span>
                </a>
            </div>
        </div>
    <?php endif; ?>
</section>

<!-- Include Modular Newsletter -->
<?php include ROOT_PATH . '/views/layout/newsletter.php'; ?>
