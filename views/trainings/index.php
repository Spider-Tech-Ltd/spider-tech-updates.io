<link rel="stylesheet" href="<?= BASE_URL ?>/css/trainings.css?v=<?= file_exists(ROOT_PATH . '/css/trainings.css') ? filemtime(ROOT_PATH . '/css/trainings.css') : 1 ?>" />
<link rel="stylesheet" href="<?= BASE_URL ?>/css/lms.css?v=<?= file_exists(ROOT_PATH . '/css/lms.css') ? filemtime(ROOT_PATH . '/css/lms.css') : 1 ?>" />

<!-- ====== Page Header ====== -->
<section class="page-header">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <h1 class="page-title">Training <span>Programs</span></h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb-custom">
                        <li class="breadcrumb-item-custom">
                            <a href="<?= BASE_URL ?>/">Home</a>
                        </li>
                        <li class="breadcrumb-item-custom active" aria-current="page">
                            Trainings
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</section>

<!-- ====== Trainings Section ====== -->
<?php
if (!function_exists('truncateTrainingDescWordAware')) {
    function truncateTrainingDescWordAware($text, $limit = 118) {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags(stripslashes($text))));
        if ($text === '' || mb_strlen($text) <= $limit) {
            return $text;
        }
        $truncated = mb_substr($text, 0, $limit);
        $lastSpace = mb_strrpos($truncated, ' ');
        if ($lastSpace !== false) {
            $truncated = mb_substr($truncated, 0, $lastSpace);
        }
        return rtrim($truncated, ".,;:- ") . '...';
    }
}
?>
<section id="services" class="section-padding trainings-page-section">
    <div class="container">
        <div class="row justify-content-center mb-4">
            <div class="col-lg-8 text-center">
                <span class="section-eyebrow">
                    <svg class="eyebrow-line-svg" width="38" height="12" viewBox="0 0 38 12" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <rect x="0" y="1.5" width="3" height="9" rx="0.5" fill="#f48221"/>
                        <rect x="4" y="5.25" width="34" height="1.5" rx="0.5" fill="#cbd5e1"/>
                    </svg>
                    <span class="eyebrow-label-text">Upskill With Confidence</span>
                    <svg class="eyebrow-line-svg" width="38" height="12" viewBox="0 0 38 12" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <rect x="0" y="5.25" width="34" height="1.5" rx="0.5" fill="#cbd5e1"/>
                        <rect x="35" y="1.5" width="3" height="9" rx="0.5" fill="#f48221"/>
                    </svg>
                </span>
                <br>
                <h2 class="section-title">Practical Tech <span>Training Programs</span></h2>
                <p class="section-subtitle">Fast-track your engineering and digital career with hands-on curriculum vetted by Spider Technologies and enterprise partners.</p>
                <div class="training-trust-pill">
                    <span class="material-symbols-outlined trust-icon">verified</span>
                    <span>Industry Standard Curriculum &bull; Recognized by Enterprise Partners</span>
                </div>
            </div>
        </div>

        <!-- Course Catalogue Filter & Learner Portal Toolbar -->
        <?php
            $activeMode  = (string)($filters['mode'] ?? 'all');
            $activeLevel = (string)($filters['level'] ?? 'all');
            $activeQuery = (string)($filters['q'] ?? '');
            $hasActiveFilters = ($activeMode !== 'all' || $activeLevel !== 'all' || $activeQuery !== '');

            $buildCatalogueUrl = static function (array $overrides = []) use ($activeMode, $activeLevel, $activeQuery): string {
                $params = [
                    'mode'  => array_key_exists('mode', $overrides) ? $overrides['mode'] : $activeMode,
                    'level' => array_key_exists('level', $overrides) ? $overrides['level'] : $activeLevel,
                    'q'     => array_key_exists('q', $overrides) ? $overrides['q'] : $activeQuery,
                ];
                $query = [];
                if ($params['mode'] !== '' && $params['mode'] !== 'all') {
                    $query['mode'] = $params['mode'];
                }
                if ($params['level'] !== '' && $params['level'] !== 'all') {
                    $query['level'] = $params['level'];
                }
                if ($params['q'] !== '') {
                    $query['q'] = $params['q'];
                }
                return BASE_URL . '/trainings' . (!empty($query) ? '?' . http_build_query($query) : '');
            };
        ?>
        <div class="lms-catalogue-toolbar">
            <div class="lms-toolbar-top">
                <div class="lms-filter-tabs" role="tablist" aria-label="Course format filter">
                    <a href="<?= htmlspecialchars($buildCatalogueUrl(['mode' => 'all']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="lms-filter-pill <?= $activeMode === 'all' ? 'active' : '' ?>">All Programs</a>
                    <a href="<?= htmlspecialchars($buildCatalogueUrl(['mode' => 'online']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="lms-filter-pill <?= $activeMode === 'online' ? 'active' : '' ?>">Online Courses</a>
                    <a href="<?= htmlspecialchars($buildCatalogueUrl(['mode' => 'cohort']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="lms-filter-pill <?= $activeMode === 'cohort' ? 'active' : '' ?>">Cohort Workshops</a>
                </div>

                <div class="lms-toolbar-cta">
                    <?php if (!empty($is_learner_logged_in)): ?>
                        <a href="<?= BASE_URL ?>/student/dashboard" class="lms-btn-primary" style="padding: 9px 18px;">
                            <span class="material-symbols-outlined" style="font-size:18px;" aria-hidden="true">school</span>
                            <span>My Learning</span>
                        </a>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/student/login" class="lms-btn-outline" style="padding: 9px 16px;">
                            <span class="material-symbols-outlined" style="font-size:18px;" aria-hidden="true">login</span>
                            <span>Student Sign In</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <form method="GET" action="<?= BASE_URL ?>/trainings" class="lms-search-group m-0" role="search" aria-label="Filter training programs">
                <?php if ($activeMode !== 'all'): ?>
                    <input type="hidden" name="mode" value="<?= htmlspecialchars($activeMode, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <?php endif; ?>

                <div class="lms-search-field">
                    <span class="material-symbols-outlined lms-search-icon" aria-hidden="true">search</span>
                    <input type="search"
                           name="q"
                           value="<?= htmlspecialchars($activeQuery, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                           class="lms-search-input"
                           placeholder="Search courses, skills, or topics..."
                           aria-label="Search courses">
                    <?php if ($activeQuery !== ''): ?>
                        <a href="<?= htmlspecialchars($buildCatalogueUrl(['q' => '']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                           class="lms-search-clear"
                           aria-label="Clear search query"
                           title="Clear search">
                            <span class="material-symbols-outlined" aria-hidden="true">close</span>
                        </a>
                    <?php endif; ?>
                </div>

                <select name="level" class="lms-select-input" aria-label="Filter by skill level" onchange="this.form.submit()">
                    <option value="all" <?= $activeLevel === 'all' ? 'selected' : '' ?>>All Skill Levels</option>
                    <option value="Beginner" <?= $activeLevel === 'Beginner' ? 'selected' : '' ?>>Beginner</option>
                    <option value="Intermediate" <?= $activeLevel === 'Intermediate' ? 'selected' : '' ?>>Intermediate</option>
                    <option value="Advanced" <?= $activeLevel === 'Advanced' ? 'selected' : '' ?>>Advanced</option>
                </select>

                <div class="lms-search-actions">
                    <button type="submit" class="lms-btn-dark lms-filter-submit">Filter</button>
                    <?php if ($hasActiveFilters): ?>
                        <a href="<?= BASE_URL ?>/trainings" class="lms-filter-reset">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="row">
            <?php if (!empty($trainings)): ?>
                <?php foreach ($trainings as $index => $training):
                    $isFeatured = ($index === 0);
                    $isOnlineCourse = !empty($training['is_online_course']);
                    $courseSlug = trim((string)($training['slug'] ?? ''));
                    $detailUrl = $courseSlug !== ''
                        ? BASE_URL . '/trainings/' . rawurlencode($courseSlug)
                        : BASE_URL . '/trainings/detail?id=' . (int)$training['id'];
                    $skillLevel = trim((string)($training['skill_level'] ?? 'Beginner'));
                    $durationLabel = trim((string)($training['duration_label'] ?? ''));
                    $moduleCount = (int)($training['module_count'] ?? 0);
                    $lessonCount = (int)($training['lesson_count'] ?? 0);
                    $learnerEnrollment = $training['learner_enrollment'] ?? null;

                    $rawImg = trim($training['image_url'] ?? $training['training_image'] ?? '');
                    $imageSrc = $rawImg !== '' ? resolvePath($rawImg) : '';
                    $hasImg = ($rawImg !== '');
                    $tName = trim(strip_tags(stripslashes($training['training_name'] ?? 'Training Program')));
                    $tDesc = truncateTrainingDescWordAware($training['training_description'] ?? '', 118);
                    $certifiedCount = (int) ($training['certified_count'] ?? 0);

                    // Resolve payment fee badge according to spec
                    $feeInfo = $training['effective_fee'] ?? null;
                    $paymentsEnabled = !empty($feeInfo['payments_enabled']);
                    $feeKobo = (int)($feeInfo['amount_kobo'] ?? 0);

                    $feeBadgeText = null;
                    $feeBadgeClass = null;

                    if ($paymentsEnabled) {
                        if ($feeKobo > 0) {
                            $feeBadgeText = format_naira($feeKobo);
                            $feeBadgeClass = 'paid';
                        } else {
                            error_log(sprintf(
                                "[TRAINING PAYMENT MISCONFIG] Training ID %d ('%s') has payments_enabled=1 but resolved fee is %d kobo.",
                                $training['id'],
                                $training['training_name'] ?? 'Unknown',
                                $feeKobo
                            ));
                            $feeBadgeText = null;
                        }
                    } else {
                        $feeBadgeText = 'Free';
                        $feeBadgeClass = 'free';
                    }

                    // Resolve data-backed dynamic status badge
                    $selectedCohort = (!empty($training['active_cohort']) && is_array($training['active_cohort']))
                        ? $training['active_cohort']
                        : ((!empty($training['upcoming_cohort']) && is_array($training['upcoming_cohort'])) ? $training['upcoming_cohort'] : null);
                    $statusBadge = resolve_training_status_badge($training, $selectedCohort);
                ?>
                <div class="col-lg-4 col-md-6 mb-4 d-flex">
                    <div class="research-card">
                        <div class="card-img-wrap">
                            <span class="card-category"><?= $isOnlineCourse ? htmlspecialchars($skillLevel . ' · Online') : ($isFeatured ? 'Featured Program' : 'Certification Track') ?></span>
                            <?php if ($feeBadgeText !== null): ?>
                                <span class="card-fee-badge <?= $feeBadgeClass ?>" aria-label="Fee: <?= htmlspecialchars($feeBadgeText) ?>">
                                    <?= htmlspecialchars($feeBadgeText) ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($hasImg): ?>
                                <img src="<?= htmlspecialchars($imageSrc) ?>"
                                     alt="<?= htmlspecialchars($tName) ?>"
                                     loading="lazy"
                                     decoding="async"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <?php endif; ?>
                            <div class="training-img-fallback" style="display: <?= $hasImg ? 'none' : 'flex' ?>;" aria-hidden="true">
                                <svg class="fallback-svg-icon" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect x="6" y="10" width="52" height="44" rx="6" stroke="currentColor" stroke-width="2.5" stroke-dasharray="4 3"/>
                                    <path d="M32 20L16 28L32 36L48 28L32 20Z" stroke="#f48221" stroke-width="2.5" stroke-linejoin="round"/>
                                    <path d="M22 31V40C22 42.5 26.5 45 32 45C37.5 45 42 42.5 42 40V31" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
                                </svg>
                                <span class="fallback-label"><?= $isOnlineCourse ? 'Online Course' : 'Training Track' ?></span>
                            </div>
                        </div>
                        <div class="card-body-content">
                            <div class="card-cohort-wrap mb-2">
                                <?php if (!empty($learnerEnrollment)): ?>
                                    <span class="card-cohort-badge open" style="background: rgba(5,150,105,0.1); color:#047857; border-color: rgba(5,150,105,0.28);">
                                        <span class="material-symbols-outlined" style="font-size:14px;">check_circle</span>
                                        <span>Enrolled · <?= (int)($learnerEnrollment['progress_percent'] ?? 0) ?>% Complete</span>
                                    </span>
                                <?php else: ?>
                                    <span class="card-cohort-badge <?= htmlspecialchars($statusBadge['status_class']) ?>">
                                        <span class="<?= htmlspecialchars($statusBadge['dot_class']) ?>"></span>
                                        <span><?= htmlspecialchars($statusBadge['badge_text']) ?></span>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <a href="<?= htmlspecialchars($detailUrl) ?>" class="card-title-link">
                                <h3><?= htmlspecialchars($tName) ?></h3>
                            </a>
                            <p class="training-card-desc"><?= htmlspecialchars($tDesc) ?></p>

                            <div class="training-stats-row">
                                <?php if ($moduleCount > 0): ?>
                                    <span class="training-stats-item">
                                        <span class="material-symbols-outlined">menu_book</span>
                                        <span><?= $moduleCount ?> Modules · <?= $lessonCount ?> Lessons</span>
                                    </span>
                                <?php else: ?>
                                    <span class="training-stats-item">
                                        <span class="material-symbols-outlined">verified</span>
                                        <span><?= number_format($certifiedCount) ?> Certified</span>
                                    </span>
                                <?php endif; ?>
                                <?php if ($durationLabel !== ''): ?>
                                    <span class="training-stats-item">
                                        <span class="material-symbols-outlined">schedule</span>
                                        <span><?= htmlspecialchars($durationLabel) ?></span>
                                    </span>
                                <?php else: ?>
                                    <span class="training-stats-item">
                                        <span class="material-symbols-outlined">language</span>
                                        <span>English</span>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <a href="<?= htmlspecialchars($detailUrl) ?>" class="read-link">
                                <span><?= !empty($learnerEnrollment) ? 'Continue Learning' : ($isOnlineCourse ? 'View Curriculum & Enroll' : 'Explore Program') ?></span>
                                <span class="material-symbols-outlined arrow-icon">arrow_forward</span>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="empty-state">
                        <span class="material-symbols-outlined">school</span>
                        <h4>No Training Programs Available Yet</h4>
                        <p>New cohorts and technical bootcamps are being scheduled. Check back soon!</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Corporate Training CTA Banner -->
        <div class="premium-cta">
            <div class="row align-items-center justify-content-between">
                <div class="col-lg-8 mb-3 mb-lg-0 text-lg-left text-center">
                    <h2 class="premium-cta-title">Need Custom <span>Corporate Training?</span></h2>
                    <p class="premium-cta-desc">
                        We design tailored engineering bootcamps, cybersecurity workshops, and digital transformation programs for teams and organizations.
                    </p>
                </div>
                <div class="col-lg-4 text-lg-right text-center">
                    <a href="<?= BASE_URL ?>/contact" class="cta-button">
                        <span>Request Team Training</span>
                        <span class="material-symbols-outlined">arrow_forward</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Include Modular Newsletter -->
<?php include ROOT_PATH . '/views/layout/newsletter.php'; ?>
