<!-- Learner Enrollments & Progress Monitor — Spider Tech Admin -->
<div class="dashboard-header mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h1 class="dashboard-title mb-1">Learner Enrollments &amp; Progress</h1>
            <p class="dashboard-subtitle">Inspect online course enrollments, Paystack payment references, progress percentages, and quiz performance.</p>
        </div>
        <a href="<?= BASE_URL ?>/admin/lms/audit-logs" class="btn btn-sm btn-light border">Audit Logs</a>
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
        <form method="GET" action="<?= BASE_URL ?>/admin/lms/enrollments" class="d-flex flex-wrap align-items-center gap-2 m-0">
            <input type="text" name="q" value="<?= htmlspecialchars((string)($search_query ?? '')) ?>" class="form-control form-control-sm" style="width:220px;" placeholder="Search learner, email, ref...">
            <select name="course" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                <option value="">All Courses</option>
                <?php foreach ($courses as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= ((int)($current_course ?? 0) === (int)$c['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars((string)$c['training_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="status" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                <option value="all" <?= ($current_status ?? 'all') === 'all' ? 'selected' : '' ?>>All Statuses</option>
                <option value="active" <?= ($current_status ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="completed" <?= ($current_status ?? '') === 'completed' ? 'selected' : '' ?>>Completed</option>
                <option value="pending" <?= ($current_status ?? '') === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="cancelled" <?= ($current_status ?? '') === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
            </select>
            <button type="submit" class="btn btn-sm btn-dark">Filter</button>
        </form>
    </div>

    <div class="card-body-custom p-0">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th>Learner</th>
                        <th>Course</th>
                        <th>Payment</th>
                        <th>Progress</th>
                        <th>Quizzes</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($enrollments)): ?>
                        <?php foreach ($enrollments as $enr): ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars((string)$enr['learner_name']) ?></div>
                                <div class="small text-muted"><?= htmlspecialchars((string)$enr['learner_email']) ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars((string)$enr['course_title']) ?></div>
                                <?php if (!empty($enr['certificate_code'])): ?>
                                    <a href="<?= BASE_URL ?>/student/certificate/<?= rawurlencode((string)$enr['certificate_code']) ?>" target="_blank" class="small text-success text-decoration-none">
                                        Cert: <?= htmlspecialchars((string)$enr['certificate_code']) ?>
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <span class="badge bg-light text-dark border"><?= htmlspecialchars((string)$enr['payment_status']) ?></span>
                                <?php if ((int)$enr['amount_paid'] > 0): ?>
                                    <div class="fw-semibold"><?= PaystackService::formatKobo((int)$enr['amount_paid']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($enr['payment_reference'])): ?>
                                    <div class="text-muted"><code><?= htmlspecialchars((string)$enr['payment_reference']) ?></code></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-bold small"><?= (int)$enr['progress_percent'] ?>%</div>
                                <div class="progress" style="height:6px; width:90px;">
                                    <div class="progress-bar bg-warning" style="width:<?= (int)$enr['progress_percent'] ?>%;"></div>
                                </div>
                            </td>
                            <td class="small">
                                <?= (int)($enr['quiz_attempts'] ?? 0) ?> attempt(s)
                                <?php if ($enr['best_score'] !== null): ?>
                                    <div class="text-muted">Best: <?= htmlspecialchars((string)$enr['best_score']) ?>%</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" action="<?= BASE_URL ?>/admin/lms/enrollment/status" class="m-0">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token) ?>">
                                    <input type="hidden" name="enrollment_id" value="<?= (int)$enr['id'] ?>">
                                    <select name="enrollment_status" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                                        <?php foreach (['pending', 'active', 'completed', 'cancelled'] as $st): ?>
                                            <option value="<?= $st ?>" <?= ($enr['enrollment_status'] === $st) ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">No learner enrollments recorded yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
