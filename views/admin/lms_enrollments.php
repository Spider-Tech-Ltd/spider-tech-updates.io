<?php
/**
 * Learner Enrollments & Progress Monitor — Spider Tech Admin Operations Console
 */
$enrollmentList = $enrollments ?? [];
$courseOptions = $courses ?? [];
$enrollmentStats = $stats ?? [
    'total_enrollments'     => count($enrollmentList),
    'active_learners'       => count(array_filter($enrollmentList, static fn($r) => ($r['enrollment_status'] ?? '') === 'active')),
    'completed_courses'     => count(array_filter($enrollmentList, static fn($r) => ($r['enrollment_status'] ?? '') === 'completed')),
    'verified_revenue_kobo' => array_sum(array_map(static fn($r) => (($r['payment_status'] ?? '') === 'success') ? (int)($r['amount_paid'] ?? 0) : 0, $enrollmentList)),
    'paid_count'            => count(array_filter($enrollmentList, static fn($r) => ($r['payment_status'] ?? '') === 'success')),
];

$currentCourse = !empty($current_course) ? (int)$current_course : null;
$rawStatus = trim((string)($current_status ?? 'all'));
$currentStatus = in_array($rawStatus, ['all', 'active', 'completed', 'pending', 'cancelled'], true) ? $rawStatus : 'all';
$searchQuery = (string)($search_query ?? '');
$hasActiveFilters = ($currentCourse !== null || $currentStatus !== 'all' || $searchQuery !== '');

$statusLabels = [
    'all'       => 'All Statuses',
    'active'    => 'Active',
    'completed' => 'Completed',
    'pending'   => 'Pending',
    'cancelled' => 'Cancelled',
];
$activeStatusLabel = $statusLabels[$currentStatus] ?? 'All Statuses';

$activeCourseLabel = 'All Courses';
if ($currentCourse !== null) {
    foreach ($courseOptions as $co) {
        if ((int)$co['id'] === $currentCourse) {
            $activeCourseLabel = (string)$co['training_name'];
            break;
        }
    }
}

$getAvatarColor = static function (string $name): string {
    $colors = ['#f48221', '#2563eb', '#059669', '#7c3aed', '#db2777', '#0891b2', '#d97706'];
    return $colors[abs(crc32($name)) % count($colors)];
};

$getInitials = static function (string $fullName): string {
    $parts = preg_split('/\s+/', trim($fullName)) ?: [];
    if (empty($parts) || $parts[0] === '') {
        return 'LR';
    }
    if (count($parts) === 1) {
        return strtoupper(substr($parts[0], 0, 2));
    }
    return strtoupper(substr($parts[0], 0, 1) . substr((string)end($parts), 0, 1));
};

// Preserve non-search query params when clearing search
$clearSearchParams = [];
if ($currentCourse !== null) {
    $clearSearchParams['course'] = $currentCourse;
}
if ($currentStatus !== 'all') {
    $clearSearchParams['status'] = $currentStatus;
}
$clearSearchUrl = BASE_URL . '/admin/lms/enrollments' . (!empty($clearSearchParams) ? '?' . http_build_query($clearSearchParams) : '');
?>

<div class="lms-admin-page">
    <!-- Header -->
    <div class="dashboard-header mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-flex align-items-center mb-1">
                    <h1 class="dashboard-title mb-0">Learner Enrollments &amp; Progress</h1>
                    <span class="title-badge-count"><?= number_format((int)$enrollmentStats['total_enrollments']) ?> total</span>
                </div>
                <p class="dashboard-subtitle">Inspect online course enrollments, Paystack payment references, completion progress, and quiz performance.</p>
            </div>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <?php if ($hasActiveFilters): ?>
                    <a href="<?= BASE_URL ?>/admin/lms/enrollments" class="btn-outline-custom">
                        <span class="material-symbols-outlined fs-16">filter_alt_off</span>
                        <span>Reset Filters</span>
                    </a>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>/admin/lms/audit-logs" class="btn-outline-custom">
                    <span class="material-symbols-outlined fs-16">history</span>
                    <span>Audit Logs</span>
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

    <!-- KPI Summary Cards (All Enrollments) -->
    <div class="apps-stats-grid mb-4">
        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="stat-label">Total Enrollments</span>
                <span class="stat-icon bg-soft-blue text-blue">
                    <span class="material-symbols-outlined">how_to_reg</span>
                </span>
            </div>
            <div class="stat-value"><?= number_format((int)$enrollmentStats['total_enrollments']) ?></div>
            <div class="stat-desc">All recorded LMS registrations</div>
        </div>

        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="stat-label">Active Learners</span>
                <span class="stat-icon bg-soft-orange text-orange">
                    <span class="material-symbols-outlined">school</span>
                </span>
            </div>
            <div class="stat-value"><?= number_format((int)$enrollmentStats['active_learners']) ?></div>
            <div class="stat-desc">Learners currently in progress</div>
        </div>

        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="stat-label">Completed Courses</span>
                <span class="stat-icon bg-soft-green text-green">
                    <span class="material-symbols-outlined">workspace_premium</span>
                </span>
            </div>
            <div class="stat-value"><?= number_format((int)$enrollmentStats['completed_courses']) ?></div>
            <div class="stat-desc">Graduated at 100% completion</div>
        </div>

        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="stat-label">Verified Revenue</span>
                <span class="stat-icon bg-soft-green text-green">
                    <span class="material-symbols-outlined">payments</span>
                </span>
            </div>
            <div class="stat-value"><?= htmlspecialchars(PaystackService::formatKobo((int)$enrollmentStats['verified_revenue_kobo']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
            <div class="stat-desc"><?= number_format((int)$enrollmentStats['paid_count']) ?> paid enrollments verified</div>
        </div>
    </div>

    <!-- Main Enrollments Card -->
    <div class="admin-card">
        <div class="table-toolbar">
            <div class="table-toolbar-left">
                <form method="GET" action="<?= BASE_URL ?>/admin/lms/enrollments" class="m-0">
                    <?php if ($currentCourse !== null): ?>
                        <input type="hidden" name="course" value="<?= $currentCourse ?>">
                    <?php endif; ?>
                    <?php if ($currentStatus !== 'all'): ?>
                        <input type="hidden" name="status" value="<?= htmlspecialchars($currentStatus, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <?php endif; ?>
                    <div class="search-bar-integrated">
                        <span class="material-symbols-outlined search-icon">search</span>
                        <input type="text"
                               name="q"
                               value="<?= htmlspecialchars($searchQuery, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                               class="search-input-clean"
                               placeholder="Search learner, email, course, ref...">
                        <?php if ($searchQuery !== ''): ?>
                            <a href="<?= htmlspecialchars($clearSearchUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                               class="search-clear-btn"
                               title="Clear Search">
                                <span class="material-symbols-outlined fs-16">close</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </form>

                <?php if ($hasActiveFilters): ?>
                    <a href="<?= BASE_URL ?>/admin/lms/enrollments" class="btn-pill-cancel px-3 py-1" style="font-size: 0.78rem;" title="Reset Filters">
                        <span class="material-symbols-outlined fs-14">close</span>
                        <span>Reset</span>
                    </a>
                <?php endif; ?>
            </div>

            <div class="table-toolbar-right">
                <!-- Custom Brand Dropdown: Course -->
                <div class="custom-dropdown"
                     data-lms-dropdown
                     x-data="{ open: false }"
                     @click.outside="open = false">
                    <button type="button" class="custom-dropdown-trigger" data-lms-dd-trigger @click="open = !open">
                        <span class="d-flex align-items-center">
                            <span class="custom-dropdown-label">Course:</span>
                            <strong class="custom-dropdown-val"><?= htmlspecialchars(mb_strimwidth($activeCourseLabel, 0, 26, '…'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
                        </span>
                        <svg class="dropdown-chevron" :class="{ 'rotate-180': open }" width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M2.5 4.5L6 8L9.5 4.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                    <div class="custom-dropdown-menu" data-lms-dd-menu style="min-width: 240px; max-height: 280px; overflow-y: auto;" x-show="open" x-transition.opacity.duration.150ms x-cloak>
                        <button type="button"
                                class="custom-dropdown-item <?= $currentCourse === null ? 'active' : '' ?>"
                                data-param-key="course"
                                data-param-val=""
                                onclick="applyLmsEnrollmentParam(this.dataset.paramKey, this.dataset.paramVal)"
                                @click="open = false">
                            <span>All Courses</span>
                            <?php if ($currentCourse === null): ?>
                                <svg class="check-icon" width="13" height="13" viewBox="0 0 14 14" fill="none"><path d="M2.5 7.5L5.5 10.5L11.5 3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <?php endif; ?>
                        </button>
                        <?php foreach ($courseOptions as $co):
                            $coId = (int)$co['id'];
                            $isSelected = ($currentCourse === $coId);
                        ?>
                            <button type="button"
                                    class="custom-dropdown-item <?= $isSelected ? 'active' : '' ?>"
                                    data-param-key="course"
                                    data-param-val="<?= $coId ?>"
                                    onclick="applyLmsEnrollmentParam(this.dataset.paramKey, this.dataset.paramVal)"
                                    @click="open = false">
                                <span class="text-truncate" style="max-width: 195px;"><?= htmlspecialchars((string)$co['training_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                <?php if ($isSelected): ?>
                                    <svg class="check-icon" width="13" height="13" viewBox="0 0 14 14" fill="none"><path d="M2.5 7.5L5.5 10.5L11.5 3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                <?php endif; ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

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
                        <?php foreach ($statusLabels as $stKey => $stText): ?>
                            <button type="button"
                                    class="custom-dropdown-item <?= $currentStatus === $stKey ? 'active' : '' ?>"
                                    data-param-key="status"
                                    data-param-val="<?= htmlspecialchars($stKey, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                    onclick="applyLmsEnrollmentParam(this.dataset.paramKey, this.dataset.paramVal)"
                                    @click="open = false">
                                <span><?= htmlspecialchars($stText, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                <?php if ($currentStatus === $stKey): ?>
                                    <svg class="check-icon" width="13" height="13" viewBox="0 0 14 14" fill="none"><path d="M2.5 7.5L5.5 10.5L11.5 3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                <?php endif; ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-body-custom p-0">
            <div class="table-responsive">
                <table class="table table-custom mb-0">
                    <thead>
                        <tr>
                            <th style="min-width: 230px;">Learner</th>
                            <th style="min-width: 210px;">Course</th>
                            <th style="min-width: 170px;">Payment</th>
                            <th style="width: 150px;">Progress</th>
                            <th style="width: 140px;">Quizzes</th>
                            <th class="text-end" style="width: 150px;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($enrollmentList)): ?>
                            <?php foreach ($enrollmentList as $enr):
                                $learnerName = (string)($enr['learner_name'] ?? 'Learner');
                                $learnerEmail = (string)($enr['learner_email'] ?? '');
                                $avatarColor = $getAvatarColor($learnerName);
                                $initials = $getInitials($learnerName);

                                $payStatus = (string)($enr['payment_status'] ?? 'not_required');
                                $amountPaid = (int)($enr['amount_paid'] ?? 0);
                                $payRef = (string)($enr['payment_reference'] ?? '');

                                $progress = max(0, min(100, (int)($enr['progress_percent'] ?? 0)));
                                $quizAttempts = (int)($enr['quiz_attempts'] ?? 0);
                                $bestScore = $enr['best_score'] ?? null;

                                $enrStatus = (string)($enr['enrollment_status'] ?? 'pending');
                                if (!in_array($enrStatus, ['pending', 'active', 'completed', 'cancelled'], true)) {
                                    $enrStatus = 'pending';
                                }
                            ?>
                            <tr>
                                <!-- Learner Identity -->
                                <td>
                                    <div class="applicant-cell-wrap">
                                        <div class="applicant-avatar-circle" style="background-color: <?= htmlspecialchars($avatarColor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>;">
                                            <?= htmlspecialchars($initials, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                        </div>
                                        <div class="applicant-info-block">
                                            <span class="applicant-primary-name"><?= htmlspecialchars($learnerName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                            <span class="applicant-sub-email"><?= htmlspecialchars($learnerEmail, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Course & Certificate -->
                                <td>
                                    <div class="program-name-text mb-0"><?= htmlspecialchars((string)$enr['course_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                                    <?php if (!empty($enr['certificate_code'])): ?>
                                        <a href="<?= BASE_URL ?>/student/certificate/<?= rawurlencode((string)$enr['certificate_code']) ?>"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="lms-cert-pill"
                                           title="View Verified Certificate">
                                            <span class="material-symbols-outlined">workspace_premium</span>
                                            <span><?= htmlspecialchars((string)$enr['certificate_code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                        </a>
                                    <?php endif; ?>
                                </td>

                                <!-- Payment Status -->
                                <td>
                                    <?php if ($payStatus === 'success'): ?>
                                        <span class="badge-status-pill badge-soft-green" style="cursor: default;">
                                            <span class="status-pulse-dot" style="background-color: #10b981; box-shadow: 0 0 0 2px rgba(16,185,129,.25);"></span>
                                            <span>Paid</span>
                                        </span>
                                        <?php if ($amountPaid > 0): ?>
                                            <div class="fw-bold text-dark mt-1" style="font-size: 0.8rem;">
                                                <?= htmlspecialchars(PaystackService::formatKobo($amountPaid), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php elseif ($payStatus === 'pending'): ?>
                                        <span class="badge-status-pill badge-soft-amber" style="cursor: default;">
                                            <span class="status-pulse-dot" style="background-color: #f59e0b; box-shadow: 0 0 0 2px rgba(245,158,11,.25);"></span>
                                            <span>Pending</span>
                                        </span>
                                    <?php elseif ($payStatus === 'failed' || $payStatus === 'abandoned'): ?>
                                        <span class="badge-status-pill badge-soft-red" style="cursor: default;">
                                            <span>Failed</span>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge-status-pill badge-soft-muted" style="cursor: default;">
                                            <span>Free</span>
                                        </span>
                                    <?php endif; ?>

                                    <?php if ($payRef !== ''): ?>
                                        <div><span class="lms-ref-chip"><?= htmlspecialchars($payRef, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span></div>
                                    <?php endif; ?>
                                </td>

                                <!-- Completion Progress -->
                                <td>
                                    <div class="lms-progress-wrap">
                                        <div class="lms-progress-head">
                                            <span><?= $progress ?>%</span>
                                            <?php if ($progress >= 100): ?>
                                                <span class="text-green" style="font-size: 0.7rem;">Done</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="lms-progress-track">
                                            <div class="lms-progress-fill <?= $progress >= 100 ? 'is-complete' : '' ?>" style="width: <?= $progress ?>%;"></div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Quiz Performance -->
                                <td>
                                    <div class="fw-semibold text-dark" style="font-size: 0.82rem;">
                                        <?= $quizAttempts ?> <?= $quizAttempts === 1 ? 'attempt' : 'attempts' ?>
                                    </div>
                                    <?php if ($bestScore !== null): ?>
                                        <span class="lms-meta-pill mt-1">Best: <?= htmlspecialchars((string)$bestScore, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>%</span>
                                    <?php else: ?>
                                        <span class="text-muted" style="font-size: 0.73rem;">No quizzes yet</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Inline Enrollment Status Select -->
                                <td class="text-end">
                                    <form method="POST" action="<?= BASE_URL ?>/admin/lms/enrollment/status" class="m-0 d-inline-block">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                        <input type="hidden" name="enrollment_id" value="<?= (int)$enr['id'] ?>">
                                        <select name="enrollment_status"
                                                aria-label="Enrollment status for <?= htmlspecialchars($learnerName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                                class="lms-status-select lms-status-select--<?= htmlspecialchars($enrStatus, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                                onchange="this.form.submit()">
                                            <?php foreach (['pending', 'active', 'completed', 'cancelled'] as $st): ?>
                                                <option value="<?= $st ?>" <?= $enrStatus === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="p-0">
                                    <div class="lms-empty-state">
                                        <div class="lms-empty-state-icon">
                                            <span class="material-symbols-outlined">person_search</span>
                                        </div>
                                        <h5>No Enrollments Found</h5>
                                        <p>No learner enrollments match your current course, status, or search criteria.</p>
                                        <?php if ($hasActiveFilters): ?>
                                            <a href="<?= BASE_URL ?>/admin/lms/enrollments" class="btn-outline-custom">
                                                <span class="material-symbols-outlined fs-16">filter_alt_off</span>
                                                <span>Clear All Filters</span>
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
function applyLmsEnrollmentParam(key, value) {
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
                document.querySelectorAll('[data-lms-dropdown].lms-dd-open').forEach(function (other) {
                    if (other !== dd) {
                        other.classList.remove('lms-dd-open');
                        const otherMenu = other.querySelector('[data-lms-dd-menu]');
                        if (otherMenu) otherMenu.style.display = 'none';
                    }
                });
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
