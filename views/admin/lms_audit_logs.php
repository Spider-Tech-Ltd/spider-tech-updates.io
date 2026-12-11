<?php
/**
 * Administrative Audit Logs — Spider Tech Admin Operations Console
 */
$logList = $logs ?? [];
$logCount = count($logList);

$getAvatarColor = static function (string $name): string {
    $colors = ['#f48221', '#2563eb', '#059669', '#7c3aed', '#db2777', '#0891b2', '#d97706'];
    return $colors[abs(crc32($name)) % count($colors)];
};

$getInitials = static function (string $fullName): string {
    $parts = preg_split('/\s+/', trim($fullName)) ?: [];
    if (empty($parts) || $parts[0] === '') {
        return 'AD';
    }
    if (count($parts) === 1) {
        return strtoupper(substr($parts[0], 0, 2));
    }
    return strtoupper(substr($parts[0], 0, 1) . substr((string)end($parts), 0, 1));
};

$resolveActionBadge = static function (string $action): array {
    $lower = strtolower($action);
    if (str_contains($lower, 'delete') || str_contains($lower, 'remove')) {
        return ['class' => 'badge-soft-red', 'dot' => '#ef4444'];
    }
    if (str_contains($lower, 'reorder')) {
        return ['class' => 'badge-soft-blue', 'dot' => '#2563eb'];
    }
    if (str_contains($lower, 'create') || str_contains($lower, 'save')) {
        return ['class' => 'badge-soft-green', 'dot' => '#10b981'];
    }
    if (str_contains($lower, 'update') || str_contains($lower, 'status')) {
        return ['class' => 'badge-soft-orange', 'dot' => '#f48221'];
    }
    return ['class' => 'badge-soft-muted', 'dot' => '#64748b'];
};

$resolveCategory = static function (string $action, string $entity): string {
    $haystack = strtolower($action . ' ' . $entity);
    if (str_contains($haystack, 'enrollment')) {
        return 'enrollment';
    }
    if (str_contains($haystack, 'assessment') || str_contains($haystack, 'question')) {
        return 'assessment';
    }
    if (str_contains($haystack, 'module') || str_contains($haystack, 'lesson') || str_contains($haystack, 'resource')) {
        return 'curriculum';
    }
    if (str_contains($haystack, 'course')) {
        return 'course';
    }
    return 'other';
};
?>

<div class="lms-admin-page">
    <!-- Header -->
    <div class="dashboard-header mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-flex align-items-center mb-1">
                    <h1 class="dashboard-title mb-0">Administrative Audit Logs</h1>
                    <span class="title-badge-count" id="lmsAuditVisibleCount"><?= number_format($logCount) ?> entries</span>
                </div>
                <p class="dashboard-subtitle">Immutable trail of course, curriculum, assessment, resource, and learner enrollment mutations.</p>
            </div>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <a href="<?= BASE_URL ?>/admin/lms/courses" class="btn-outline-custom">
                    <span class="material-symbols-outlined fs-16">menu_book</span>
                    <span>Online Courses</span>
                </a>
                <a href="<?= BASE_URL ?>/admin/lms/enrollments" class="btn-outline-custom">
                    <span class="material-symbols-outlined fs-16">workspace_premium</span>
                    <span>Enrollments</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Main Audit Table Card -->
    <div class="admin-card">
        <div class="table-toolbar">
            <div class="table-toolbar-left">
                <div class="search-bar-integrated">
                    <span class="material-symbols-outlined search-icon">search</span>
                    <input type="text"
                           id="lmsAuditSearch"
                           class="search-input-clean"
                           placeholder="Filter by admin, action, entity, details, or IP..."
                           autocomplete="off">
                    <button type="button"
                            id="lmsAuditSearchClear"
                            class="search-clear-btn border-0 bg-transparent p-0"
                            style="display: none; cursor: pointer;"
                            title="Clear Filter"
                            aria-label="Clear filter">
                        <span class="material-symbols-outlined fs-16">close</span>
                    </button>
                </div>
            </div>

            <div class="table-toolbar-right">
                <div class="lms-audit-filter-pills" role="group" aria-label="Filter logs by category">
                    <button type="button" class="lms-filter-pill active" data-audit-cat="all">All</button>
                    <button type="button" class="lms-filter-pill" data-audit-cat="course">Course</button>
                    <button type="button" class="lms-filter-pill" data-audit-cat="curriculum">Curriculum</button>
                    <button type="button" class="lms-filter-pill" data-audit-cat="assessment">Assessment</button>
                    <button type="button" class="lms-filter-pill" data-audit-cat="enrollment">Enrollment</button>
                </div>
            </div>
        </div>

        <div class="card-body-custom p-0">
            <div class="table-responsive">
                <table class="table table-custom mb-0" id="lmsAuditTable">
                    <thead>
                        <tr>
                            <th style="width: 145px;">Timestamp</th>
                            <th style="min-width: 165px;">Administrator</th>
                            <th style="min-width: 165px;">Action</th>
                            <th style="min-width: 145px;">Entity</th>
                            <th style="min-width: 240px;">Details</th>
                            <th class="text-end" style="width: 135px;">IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($logList)): ?>
                            <?php foreach ($logList as $log):
                                $createdRaw = (string)($log['created_at'] ?? '');
                                $ts = $createdRaw !== '' ? strtotime($createdRaw) : false;
                                $dateStr = $ts ? date('M d, Y', $ts) : $createdRaw;
                                $timeStr = $ts ? date('H:i:s', $ts) : '';

                                $adminName = (string)($log['admin_name'] ?? 'Admin');
                                $avatarColor = $getAvatarColor($adminName);
                                $initials = $getInitials($adminName);

                                $action = (string)($log['action'] ?? '');
                                $entityType = (string)($log['entity_type'] ?? '');
                                $entityId = (string)($log['entity_id'] ?? '');
                                $ipAddr = (string)($log['ip_address'] ?? '');
                                $detailsRaw = (string)($log['details_json'] ?? '');

                                $badgeMeta = $resolveActionBadge($action);
                                $category = $resolveCategory($action, $entityType);

                                $decodedDetails = null;
                                if ($detailsRaw !== '') {
                                    $tmp = json_decode($detailsRaw, true);
                                    if (is_array($tmp) && !empty($tmp)) {
                                        $decodedDetails = $tmp;
                                    }
                                }

                                $searchIndex = strtolower(trim($adminName . ' ' . $action . ' ' . $entityType . ' #' . $entityId . ' ' . $detailsRaw . ' ' . $ipAddr));
                            ?>
                                <tr data-audit-row
                                    data-category="<?= htmlspecialchars($category, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                    data-search="<?= htmlspecialchars($searchIndex, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                    <!-- Timestamp -->
                                    <td>
                                        <div class="fw-semibold text-dark" style="font-size: 0.81rem;"><?= htmlspecialchars($dateStr, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                                        <?php if ($timeStr !== ''): ?>
                                            <div class="text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($timeStr, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Admin Identity -->
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="applicant-avatar-circle" style="width: 30px; height: 30px; font-size: 0.7rem; background-color: <?= htmlspecialchars($avatarColor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>;">
                                                <?= htmlspecialchars($initials, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                            </span>
                                            <span class="fw-semibold text-dark" style="font-family: 'Poppins', sans-serif; font-size: 0.82rem;">
                                                <?= htmlspecialchars($adminName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                            </span>
                                        </div>
                                    </td>

                                    <!-- Action Badge -->
                                    <td>
                                        <span class="badge-status-pill <?= $badgeMeta['class'] ?>" style="cursor: default;">
                                            <span class="status-pulse-dot" style="background-color: <?= $badgeMeta['dot'] ?>; box-shadow: none;"></span>
                                            <span><?= htmlspecialchars($action, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                        </span>
                                    </td>

                                    <!-- Entity Pill -->
                                    <td>
                                        <span class="lms-meta-pill">
                                            <?= htmlspecialchars($entityType, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?= $entityId !== '' ? (' #' . htmlspecialchars($entityId, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) : '' ?>
                                        </span>
                                    </td>

                                    <!-- Structured Details Chips -->
                                    <td>
                                        <?php if ($decodedDetails !== null): ?>
                                            <div class="lms-audit-details-wrap">
                                                <?php foreach ($decodedDetails as $k => $v):
                                                    if (is_bool($v)) {
                                                        $valText = $v ? 'true' : 'false';
                                                    } elseif (is_scalar($v)) {
                                                        $valText = (string)$v;
                                                    } elseif (is_array($v)) {
                                                        $flat = array_map(
                                                            static fn($item): string => is_bool($item)
                                                                ? ($item ? 'true' : 'false')
                                                                : (is_scalar($item)
                                                                    ? (string)$item
                                                                    : (string)json_encode($item, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)),
                                                            $v
                                                        );
                                                        $valText = implode(', ', $flat);
                                                    } else {
                                                        $valText = '';
                                                    }
                                                    if ($valText === '') {
                                                        continue;
                                                    }
                                                ?>
                                                    <span class="lms-audit-chip">
                                                        <span class="lms-audit-chip-key"><?= htmlspecialchars((string)$k, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>:</span>
                                                        <span><?= htmlspecialchars(mb_strimwidth($valText, 0, 60, '…'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php elseif ($detailsRaw !== ''): ?>
                                            <span class="text-muted" style="font-size: 0.76rem; word-break: break-word;">
                                                <?= htmlspecialchars(mb_strimwidth($detailsRaw, 0, 90, '…'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted" style="font-size: 0.75rem;">&mdash;</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- IP Address -->
                                    <td class="text-end">
                                        <?php if ($ipAddr !== ''): ?>
                                            <span class="lms-ip-badge"><?= htmlspecialchars($ipAddr, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                        <?php else: ?>
                                            <span class="text-muted" style="font-size: 0.75rem;">&mdash;</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr id="lmsAuditEmptyFilterRow" style="display: none;">
                                <td colspan="6" class="p-0">
                                    <div class="lms-empty-state">
                                        <div class="lms-empty-state-icon">
                                            <span class="material-symbols-outlined">filter_alt_off</span>
                                        </div>
                                        <h5>No Matching Audit Entries</h5>
                                        <p>No log entries match your current search term or category filter.</p>
                                        <button type="button" class="btn-outline-custom" id="lmsAuditResetBtn">
                                            <span class="material-symbols-outlined fs-16">refresh</span>
                                            <span>Reset Filters</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="p-0">
                                    <div class="lms-empty-state">
                                        <div class="lms-empty-state-icon">
                                            <span class="material-symbols-outlined">history</span>
                                        </div>
                                        <h5>No Audit Entries Yet</h5>
                                        <p>Administrative actions across courses, curriculum, quizzes, and enrollments will appear here automatically.</p>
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
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('lmsAuditSearch');
    const clearBtn = document.getElementById('lmsAuditSearchClear');
    const resetBtn = document.getElementById('lmsAuditResetBtn');
    const countBadge = document.getElementById('lmsAuditVisibleCount');
    const emptyFilterRow = document.getElementById('lmsAuditEmptyFilterRow');
    const rows = Array.prototype.slice.call(document.querySelectorAll('[data-audit-row]'));
    const catButtons = Array.prototype.slice.call(document.querySelectorAll('[data-audit-cat]'));

    if (!searchInput || rows.length === 0) return;

    let activeCategory = 'all';

    function filterAuditRows() {
        const query = searchInput.value.trim().toLowerCase();
        if (clearBtn) {
            clearBtn.style.display = query !== '' ? 'flex' : 'none';
        }
        let visible = 0;
        rows.forEach(function (row) {
            const cat = row.getAttribute('data-category') || 'other';
            const text = row.getAttribute('data-search') || '';
            const matchesCat = (activeCategory === 'all' || cat === activeCategory);
            const matchesQuery = (query === '' || text.indexOf(query) !== -1);
            const show = matchesCat && matchesQuery;
            row.style.display = show ? '' : 'none';
            if (show) visible++;
        });
        if (countBadge) {
            countBadge.textContent = visible + (visible === 1 ? ' entry' : ' entries');
        }
        if (emptyFilterRow) {
            emptyFilterRow.style.display = visible === 0 ? '' : 'none';
        }
    }

    searchInput.addEventListener('input', filterAuditRows);

    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            searchInput.value = '';
            filterAuditRows();
            searchInput.focus();
        });
    }

    catButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            activeCategory = btn.getAttribute('data-audit-cat') || 'all';
            catButtons.forEach(function (b) { b.classList.toggle('active', b === btn); });
            filterAuditRows();
        });
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            searchInput.value = '';
            activeCategory = 'all';
            catButtons.forEach(function (b) { b.classList.toggle('active', b.getAttribute('data-audit-cat') === 'all'); });
            filterAuditRows();
        });
    }
});
</script>
