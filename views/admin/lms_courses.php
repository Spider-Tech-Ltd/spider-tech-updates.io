<!-- Online Courses & Curriculum Console — Spider Tech Admin -->
<div class="dashboard-header mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h1 class="dashboard-title mb-1">Online Learning Courses</h1>
            <p class="dashboard-subtitle">Publish, archive, and author structured curricula, modules, lessons, and assessments.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="<?= BASE_URL ?>/admin/trainings/add" class="btn-primary-custom">
                <span class="material-symbols-outlined fs-18">add_circle</span>
                <span>New Course / Program</span>
            </a>
        </div>
    </div>
</div>

<?php if (!empty($flash_success)): ?>
    <div class="alert alert-success rounded-3"><?= htmlspecialchars((string)$flash_success) ?></div>
<?php endif; ?>
<?php if (!empty($flash_error)): ?>
    <div class="alert alert-danger rounded-3"><?= htmlspecialchars((string)$flash_error) ?></div>
<?php endif; ?>

<div class="admin-card">
    <div class="table-toolbar">
        <div class="table-toolbar-left">
            <form method="GET" action="<?= BASE_URL ?>/admin/lms/courses" class="d-flex align-items-center gap-2 m-0">
                <div class="search-bar-integrated">
                    <span class="material-symbols-outlined search-icon">search</span>
                    <input type="text" name="q" value="<?= htmlspecialchars((string)($search_query ?? '')) ?>" class="search-input-clean" placeholder="Search courses or slugs...">
                </div>
                <select name="status" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                    <option value="all" <?= ($current_status ?? 'all') === 'all' ? 'selected' : '' ?>>All Statuses</option>
                    <option value="published" <?= ($current_status ?? '') === 'published' ? 'selected' : '' ?>>Published</option>
                    <option value="draft" <?= ($current_status ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
                    <option value="archived" <?= ($current_status ?? '') === 'archived' ? 'selected' : '' ?>>Archived</option>
                </select>
                <button type="submit" class="btn btn-sm btn-dark">Filter</button>
            </form>
        </div>
        <div class="table-toolbar-right">
            <a href="<?= BASE_URL ?>/admin/lms/enrollments" class="btn btn-sm btn-light border">View Enrollments</a>
        </div>
    </div>

    <div class="card-body-custom p-0">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Status</th>
                        <th>Structure</th>
                        <th>Fee</th>
                        <th>Learners</th>
                        <th class="text-end">Manage</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($courses)): ?>
                        <?php foreach ($courses as $c):
                            $status = (string)($c['course_status'] ?? 'published');
                            $slug = (string)($c['slug'] ?? '');
                            $feeLabel = !empty($c['payments_enabled']) ? PaystackService::formatKobo((int)($c['payment_amount'] ?? 0)) : 'Free';
                        ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars((string)$c['training_name']) ?></div>
                                <div class="small text-muted">
                                    <code>/trainings/<?= htmlspecialchars($slug ?: ('detail?id=' . (int)$c['id'])) ?></code>
                                    &bull; <?= htmlspecialchars((string)($c['skill_level'] ?? 'Beginner')) ?>
                                    <?php if (!empty($c['curriculum_source'])): ?>
                                        &bull; <span class="badge bg-light text-dark border"><?= htmlspecialchars((string)$c['curriculum_source']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <form method="POST" action="<?= BASE_URL ?>/admin/lms/course/status" class="d-inline-flex align-items-center gap-1 m-0">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token) ?>">
                                    <input type="hidden" name="course_id" value="<?= (int)$c['id'] ?>">
                                    <select name="course_status" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                                        <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>Published</option>
                                        <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
                                        <option value="archived" <?= $status === 'archived' ? 'selected' : '' ?>>Archived</option>
                                    </select>
                                </form>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= (int)($c['module_count'] ?? 0) ?> Modules</span>
                                <span class="badge bg-light text-dark border"><?= (int)($c['lesson_count'] ?? 0) ?> Lessons</span>
                                <span class="badge bg-light text-dark border"><?= (int)($c['assessment_count'] ?? 0) ?> Quizzes</span>
                            </td>
                            <td class="fw-semibold"><?= htmlspecialchars($feeLabel) ?></td>
                            <td>
                                <a href="<?= BASE_URL ?>/admin/lms/enrollments?course=<?= (int)$c['id'] ?>" class="fw-bold text-decoration-none">
                                    <?= (int)($c['active_learners'] ?? 0) ?> active
                                </a>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="<?= BASE_URL ?>/admin/lms/course/<?= (int)$c['id'] ?>/curriculum" class="btn btn-sm btn-primary-custom">Curriculum</a>
                                    <a href="<?= BASE_URL ?>/admin/lms/course/<?= (int)$c['id'] ?>/assessments" class="btn btn-sm btn-light border">Quizzes</a>
                                    <a href="<?= BASE_URL ?>/trainings/<?= htmlspecialchars($slug ?: ('detail?id=' . (int)$c['id'])) ?>" target="_blank" class="btn btn-sm btn-light border" title="Preview">
                                        <span class="material-symbols-outlined fs-16">open_in_new</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">No courses found matching your filters.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
