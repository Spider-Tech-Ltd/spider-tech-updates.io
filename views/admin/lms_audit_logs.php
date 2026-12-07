<!-- Administrative Audit Log — Spider Tech Admin -->
<div class="dashboard-header mb-4">
    <h1 class="dashboard-title mb-1">Administrative Audit Logs</h1>
    <p class="dashboard-subtitle">Immutable trail of course, curriculum, assessment, resource, and learner enrollment mutations.</p>
</div>

<div class="admin-card">
    <div class="card-body-custom p-0">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>Admin</th>
                        <th>Action</th>
                        <th>Entity</th>
                        <th>Details</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($logs)): ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td class="small text-muted"><?= htmlspecialchars((string)$log['created_at']) ?></td>
                                <td class="fw-semibold small"><?= htmlspecialchars((string)$log['admin_name']) ?></td>
                                <td><code class="small"><?= htmlspecialchars((string)$log['action']) ?></code></td>
                                <td class="small"><?= htmlspecialchars((string)$log['entity_type']) ?> #<?= htmlspecialchars((string)($log['entity_id'] ?? '')) ?></td>
                                <td class="small text-muted" style="max-width:300px; word-break:break-word;"><?= htmlspecialchars((string)($log['details_json'] ?? '')) ?></td>
                                <td class="small text-muted"><?= htmlspecialchars((string)($log['ip_address'] ?? '')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">No administrative audit entries recorded yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
