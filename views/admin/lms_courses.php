<?php
/**
 * Online Courses & Curriculum Console — Spider Tech Admin Operations Console
 */
$courseList = $courses ?? [];
$courseStats = $stats ?? [
    'total_courses'     => count($courseList),
    'published_courses' => count(array_filter($courseList, static fn($row) => ($row['course_status'] ?? 'published') === 'published')),
    'total_lessons'     => array_sum(array_map(static fn($row) => (int)($row['lesson_count'] ?? 0), $courseList)),
    'active_learners'   => array_sum(array_map(static fn($row) => (int)($row['active_learners'] ?? 0), $courseList)),
];
$rawStatus = trim((string)($current_status ?? 'all'));
$currentStatus = in_array($rawStatus, ['all', 'published', 'draft', 'archived'], true) ? $rawStatus : 'all';
$searchQuery = (string)($search_query ?? '');
$hasActiveFilters = ($currentStatus !== 'all' || $searchQuery !== '');
$statusLabelMap = [
    'all'       => 'All Statuses',
    'published' => 'Published',
    'draft'     => 'Draft',
    'archived'  => 'Archived',
];
$activeStatusLabel = $statusLabelMap[$currentStatus] ?? 'All Statuses';
?>

<div class="lms-admin-page">
    <!-- Header -->
    <div class="dashboard-header mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-flex align-items-center mb-1">
                    <h1 class="dashboard-title mb-0">Online Learning Courses</h1>
                    <span class="title-badge-count"><?= number_format((int)$courseStats['total_courses']) ?> total</span>
                </div>
                <p class="dashboard-subtitle">Publish, archive, and author structured curricula, modules, lessons, and assessments.</p>
            </div>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <?php if ($hasActiveFilters): ?>
                    <a href="<?= BASE_URL ?>/admin/lms/courses" class="btn-outline-custom">
                        <span class="material-symbols-outlined fs-16">filter_alt_off</span>
                        <span>Reset Filters</span>
                    </a>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>/admin/trainings/add" class="btn-primary-custom">
                    <span class="material-symbols-outlined fs-18">add_circle</span>
                    <span>New Course / Program</span>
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

    <!-- KPI Summary Cards -->
    <div class="apps-stats-grid mb-4">
        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="stat-label">Total Courses</span>
                <span class="stat-icon bg-soft-blue text-blue">
                    <span class="material-symbols-outlined">menu_book</span>
                </span>
            </div>
            <div class="stat-value"><?= number_format((int)$courseStats['total_courses']) ?></div>
            <div class="stat-desc">Online programs in the catalogue</div>
        </div>

        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="stat-label">Published Courses</span>
                <span class="stat-icon bg-soft-green text-green">
                    <span class="material-symbols-outlined">public</span>
                </span>
            </div>
            <div class="stat-value"><?= number_format((int)$courseStats['published_courses']) ?></div>
            <div class="stat-desc">Live and visible to learners</div>
        </div>

        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="stat-label">Total Lessons</span>
                <span class="stat-icon bg-soft-orange text-orange">
                    <span class="material-symbols-outlined">play_lesson</span>
                </span>
            </div>
            <div class="stat-value"><?= number_format((int)$courseStats['total_lessons']) ?></div>
            <div class="stat-desc">Structured lessons authored</div>
        </div>

        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="stat-label">Active Learners</span>
                <span class="stat-icon bg-soft-purple text-purple">
                    <span class="material-symbols-outlined">groups</span>
                </span>
            </div>
            <div class="stat-value"><?= number_format((int)$courseStats['active_learners']) ?></div>
            <div class="stat-desc">Active &amp; completed enrollments</div>
        </div>
    </div>

    <!-- Main Courses Table Card -->
    <div class="admin-card">
        <div class="table-toolbar">
            <div class="table-toolbar-left">
                <form method="GET" action="<?= BASE_URL ?>/admin/lms/courses" class="m-0">
                    <?php if ($currentStatus !== 'all'): ?>
                        <input type="hidden" name="status" value="<?= htmlspecialchars($currentStatus, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <?php endif; ?>
                    <div class="search-bar-integrated">
                        <span class="material-symbols-outlined search-icon">search</span>
                        <input type="text"
                               name="q"
                               value="<?= htmlspecialchars($searchQuery, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                               class="search-input-clean"
                               placeholder="Search courses or slugs...">
                        <?php if ($searchQuery !== ''): ?>
                            <a href="<?= BASE_URL ?>/admin/lms/courses<?= $currentStatus !== 'all' ? '?status=' . rawurlencode($currentStatus) : '' ?>"
                               class="search-clear-btn"
                               title="Clear Search">
                                <span class="material-symbols-outlined fs-16">close</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </form>

                <?php if ($hasActiveFilters): ?>
                    <a href="<?= BASE_URL ?>/admin/lms/courses" class="btn-pill-cancel px-3 py-1" style="font-size: 0.78rem;" title="Reset Filters">
                        <span class="material-symbols-outlined fs-14">close</span>
                        <span>Reset</span>
                    </a>
                <?php endif; ?>
            </div>

            <div class="table-toolbar-right">
                <!-- Custom Brand Dropdown: Status -->
                <div class="custom-dropdown"
                     data-lms-dropdown
                     x-data="{ open: false }"
                     @click.outside="open = false">
                    <button type="button" class="custom-dropdown-trigger" data-lms-dd-trigger @click="open = !open">
                        <span class="d-flex align-items-center">
                            <span class="custom-dropdown-label">Status:</span>
                            <strong class="custom-dropdown-val"><?= htmlspecialchars($activeStatusLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
                        </span>
                        <svg class="dropdown-chevron" :class="{ 'rotate-180': open }" width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M2.5 4.5L6 8L9.5 4.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                    <div class="custom-dropdown-menu" data-lms-dd-menu x-show="open" x-transition.opacity.duration.150ms x-cloak>
                        <?php foreach ($statusLabelMap as $stKey => $stText): ?>
                            <button type="button"
                                    class="custom-dropdown-item <?= $currentStatus === $stKey ? 'active' : '' ?>"
                                    data-param-key="status"
                                    data-param-val="<?= htmlspecialchars($stKey, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                    onclick="applyLmsCourseParam(this.dataset.paramKey, this.dataset.paramVal)"
                                    @click="open = false">
                                <span><?= htmlspecialchars($stText, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                <?php if ($currentStatus === $stKey): ?>
                                    <svg class="check-icon" width="13" height="13" viewBox="0 0 14 14" fill="none"><path d="M2.5 7.5L5.5 10.5L11.5 3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                <?php endif; ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <a href="<?= BASE_URL ?>/admin/lms/enrollments" class="btn-outline-custom">
                    <span class="material-symbols-outlined fs-16">workspace_premium</span>
                    <span>View Enrollments</span>
                </a>
            </div>
        </div>

        <div class="card-body-custom p-0">
            <div class="table-responsive">
                <table class="table table-custom mb-0">
                    <thead>
                        <tr>
                            <th style="min-width: 280px;">Course</th>
                            <th style="width: 145px;">Status</th>
                            <th style="min-width: 240px;">Structure</th>
                            <th style="width: 145px;">Fee</th>
                            <th style="width: 120px;">Learners</th>
                            <th class="text-end" style="width: 235px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($courseList)): ?>
                            <?php foreach ($courseList as $c):
                                $courseId = (int)$c['id'];
                                $status = (string)($c['course_status'] ?? 'published');
                                if (!in_array($status, ['published', 'draft', 'archived'], true)) {
                                    $status = 'published';
                                }
                                $slug = (string)($c['slug'] ?? '');
                                $publicPath = $slug !== '' ? 'trainings/' . rawurlencode($slug) : 'trainings/detail?id=' . $courseId;
                                $isPaid = !empty($c['payments_enabled']);
                                $feeAmount = (int)($c['payment_amount'] ?? 0);
                                $feeLabel = $isPaid ? PaystackService::formatKobo($feeAmount) : 'Free';
                                $hasImage = !empty($c['training_image']);
                                $coverSrc = $hasImage ? resolvePath((string)$c['training_image']) : '';
                                $activeLearners = (int)($c['active_learners'] ?? 0);
                            ?>
                            <tr>
                                <!-- Course Identity -->
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="table-img-wrapper lms-course-thumb">
                                            <?php if ($hasImage): ?>
                                                <img src="<?= htmlspecialchars($coverSrc, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                                     alt="<?= htmlspecialchars((string)$c['training_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                                <div class="lms-course-thumb-fallback" style="display: none;">
                                                    <span class="material-symbols-outlined fs-20">menu_book</span>
                                                </div>
                                            <?php else: ?>
                                                <div class="lms-course-thumb-fallback">
                                                    <span class="material-symbols-outlined fs-20">menu_book</span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="lms-course-title"><?= htmlspecialchars((string)$c['training_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                                            <div class="lms-course-meta">
                                                <span class="lms-slug-code">/trainings/<?= htmlspecialchars($slug !== '' ? $slug : ('detail?id=' . $courseId), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                                <span class="lms-meta-pill"><?= htmlspecialchars((string)($c['skill_level'] ?? 'Beginner'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                                <?php if (!empty($c['curriculum_source'])): ?>
                                                    <span class="lms-meta-pill"><?= htmlspecialchars((string)$c['curriculum_source'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Inline Quick Status Select -->
                                <td>
                                    <form method="POST" action="<?= BASE_URL ?>/admin/lms/course/status" class="m-0">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                        <input type="hidden" name="course_id" value="<?= $courseId ?>">
                                        <select name="course_status"
                                                aria-label="Course status for <?= htmlspecialchars((string)$c['training_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                                class="lms-status-select lms-status-select--<?= htmlspecialchars($status, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                                onchange="this.form.submit()">
                                            <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>Published</option>
                                            <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
                                            <option value="archived" <?= $status === 'archived' ? 'selected' : '' ?>>Archived</option>
                                        </select>
                                    </form>
                                </td>

                                <!-- Curriculum Structure Chips -->
                                <td>
                                    <div class="lms-metrics-wrap">
                                        <span class="lms-metric-chip">
                                            <span class="material-symbols-outlined">folder_open</span>
                                            <span><?= (int)($c['module_count'] ?? 0) ?> Modules</span>
                                        </span>
                                        <span class="lms-metric-chip">
                                            <span class="material-symbols-outlined">play_lesson</span>
                                            <span><?= (int)($c['lesson_count'] ?? 0) ?> Lessons</span>
                                        </span>
                                        <span class="lms-metric-chip">
                                            <span class="material-symbols-outlined">quiz</span>
                                            <span><?= (int)($c['assessment_count'] ?? 0) ?> Quizzes</span>
                                        </span>
                                    </div>
                                </td>

                                <!-- Fee Badge -->
                                <td>
                                    <?php if ($isPaid): ?>
                                        <span class="badge-status-pill badge-soft-green" style="cursor: default;">
                                            <span class="status-pulse-dot" style="background-color: #10b981; box-shadow: 0 0 0 2px rgba(16,185,129,.25);"></span>
                                            <span>Paid</span>
                                        </span>
                                        <div class="fw-bold text-dark mt-1" style="font-size: 0.8rem;">
                                            <?= htmlspecialchars($feeLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="badge-status-pill badge-soft-muted" style="cursor: default;">
                                            <span>Free</span>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Active Learners -->
                                <td>
                                    <a href="<?= BASE_URL ?>/admin/lms/enrollments?course=<?= $courseId ?>" class="text-decoration-none" title="View enrolled learners">
                                        <div class="fw-bold text-dark" style="font-size: 0.92rem;"><?= number_format($activeLearners) ?></div>
                                        <div class="text-muted" style="font-size: 0.72rem;">active learners</div>
                                    </a>
                                </td>

                                <!-- Action Buttons -->
                                <td class="text-end">
                                    <div class="action-btns justify-content-end">
                                        <a href="<?= BASE_URL ?>/admin/lms/course/<?= $courseId ?>/curriculum"
                                           class="btn-primary-custom lms-btn-compact"
                                           title="Open Curriculum Studio">
                                            <span class="material-symbols-outlined">menu_book</span>
                                            <span>Curriculum</span>
                                        </a>
                                        <a href="<?= BASE_URL ?>/admin/lms/course/<?= $courseId ?>/assessments"
                                           class="btn-outline-custom lms-btn-compact"
                                           title="Manage Assessments & Quizzes">
                                            <span>Quizzes</span>
                                        </a>
                                        <a href="<?= BASE_URL ?>/<?= htmlspecialchars($publicPath, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="btn-action preview"
                                           title="Preview Public Course Page">
                                            <span class="material-symbols-outlined">open_in_new</span>
                                        </a>
                                        <a href="<?= BASE_URL ?>/admin/trainings/edit/<?= $courseId ?>"
                                           class="btn-action edit"
                                           title="Edit Program Settings">
                                            <span class="material-symbols-outlined">edit</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="p-0">
                                    <div class="lms-empty-state">
                                        <div class="lms-empty-state-icon">
                                            <span class="material-symbols-outlined">menu_book</span>
                                        </div>
                                        <h5>No Online Courses Found</h5>
                                        <p>No courses match your current search or status filter criteria.</p>
                                        <?php if ($hasActiveFilters): ?>
                                            <a href="<?= BASE_URL ?>/admin/lms/courses" class="btn-outline-custom">
                                                <span class="material-symbols-outlined fs-16">filter_alt_off</span>
                                                <span>Reset Filters</span>
                                            </a>
                                        <?php else: ?>
                                            <a href="<?= BASE_URL ?>/admin/trainings/add" class="btn-primary-custom">
                                                <span class="material-symbols-outlined fs-18">add_circle</span>
                                                <span>Create First Course</span>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function applyLmsCourseParam(key, value) {
    const url = new URL(window.location.href);
    if (value === 'all' || value === '') {
        url.searchParams.delete(key);
    } else {
        url.searchParams.set(key, value);
    }
    window.location.href = url.toString();
}

// Vanilla JS fallback if Alpine CDN is slow or unavailable, with clean handoff on late alpine:init
document.addEventListener('alpine:init', function () {
    document.querySelectorAll('[data-lms-dropdown]').forEach(function (dd) {
        dd.classList.remove('lms-dd-open');
        const menu = dd.querySelector('[data-lms-dd-menu]');
        if (menu) {
            menu.style.display = '';
        }
    });
});

document.addEventListener('DOMContentLoaded', function () {
    setTimeout(function () {
        if (window.Alpine) return;
        document.querySelectorAll('[data-lms-dropdown]').forEach(function (dd) {
            const trigger = dd.querySelector('[data-lms-dd-trigger]');
            const menu = dd.querySelector('[data-lms-dd-menu]');
            if (!trigger || !menu) return;
            menu.removeAttribute('x-cloak');
            menu.style.display = 'none';
            trigger.addEventListener('click', function (e) {
                if (window.Alpine) return;
                e.stopPropagation();
                const isOpen = dd.classList.toggle('lms-dd-open');
                menu.style.display = isOpen ? 'flex' : 'none';
            });
        });
        document.addEventListener('click', function () {
            if (window.Alpine) return;
            document.querySelectorAll('[data-lms-dropdown].lms-dd-open').forEach(function (dd) {
                dd.classList.remove('lms-dd-open');
                const menu = dd.querySelector('[data-lms-dd-menu]');
                if (menu) menu.style.display = 'none';
            });
        });
    }, 350);
});
</script>
