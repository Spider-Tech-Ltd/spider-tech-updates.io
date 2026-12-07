<link rel="stylesheet" href="<?= BASE_URL ?>/css/trainings.css?v=<?= filemtime(ROOT_PATH . '/css/trainings.css') ?>" />
<link rel="stylesheet" href="<?= BASE_URL ?>/css/lms.css?v=<?= filemtime(ROOT_PATH . '/css/lms.css') ?>" />

<section class="page-header">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
            <div>
                <h1 class="page-title">Learner <span>Dashboard</span></h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb-custom">
                        <li class="breadcrumb-item-custom"><a href="<?= BASE_URL ?>/">Home</a></li>
                        <li class="breadcrumb-item-custom"><a href="<?= BASE_URL ?>/trainings">Trainings</a></li>
                        <li class="breadcrumb-item-custom active" aria-current="page">Dashboard</li>
                    </ol>
                </nav>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="<?= BASE_URL ?>/trainings" class="lms-btn-primary">
                    <span class="material-symbols-outlined" style="font-size:18px;">explore</span>
                    <span>Browse Courses</span>
                </a>
                <a href="<?= BASE_URL ?>/student/logout" class="lms-btn-outline" style="background:rgba(255,255,255,0.1); color:#fff !important; border-color:rgba(255,255,255,0.25);">
                    <span class="material-symbols-outlined" style="font-size:18px;">logout</span>
                    <span>Sign Out</span>
                </a>
            </div>
        </div>
    </div>
</section>

<section class="lms-portal-section">
    <div class="container">
        <?php if (!empty($success)): ?>
            <div class="lms-alert lms-alert-success" role="status"><?= htmlspecialchars((string)$success) ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="lms-alert lms-alert-error" role="alert"><?= htmlspecialchars((string)$error) ?></div>
        <?php endif; ?>

        <!-- Learner Profile Banner -->
        <div class="bg-white border rounded-4 p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3" style="border-color:#e2e8f0 !important;">
            <div class="d-flex align-items-center gap-3">
                <div class="d-flex align-items-center justify-content-center rounded-circle text-white fw-bold" style="width:52px; height:52px; background:#110f0d; font-family:'Poppins',sans-serif; font-size:1.15rem;">
                    <?= htmlspecialchars(strtoupper(substr((string)($member['name'] ?? 'L'), 0, 2))) ?>
                </div>
                <div>
                    <h2 class="mb-0" style="font-family:'Poppins',sans-serif; font-weight:700; font-size:1.25rem; color:#0f172a;">
                        <?= htmlspecialchars((string)($member['name'] ?? 'Learner')) ?>
                    </h2>
                    <div class="text-muted" style="font-size:0.86rem;"><?= htmlspecialchars((string)($member['email'] ?? '')) ?></div>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= BASE_URL ?>/forum/profile" class="lms-btn-outline">Edit Profile</a>
            </div>
        </div>

        <!-- KPI Overview Cards -->
        <div class="lms-kpi-grid">
            <div class="lms-kpi-card">
                <div class="lms-kpi-label">Active Courses</div>
                <div class="lms-kpi-val"><?= (int)($stats['active_courses'] ?? 0) ?></div>
                <div class="small text-muted">Currently in progress</div>
            </div>
            <div class="lms-kpi-card">
                <div class="lms-kpi-label">Lessons Completed</div>
                <div class="lms-kpi-val"><?= (int)($stats['completed_lessons'] ?? 0) ?></div>
                <div class="small text-muted">Verified backend milestones</div>
            </div>
            <div class="lms-kpi-card">
                <div class="lms-kpi-label">Average Quiz Score</div>
                <div class="lms-kpi-val"><?= $stats['avg_score'] !== null ? htmlspecialchars((string)$stats['avg_score']) . '%' : '—' ?></div>
                <div class="small text-muted">Across submitted attempts</div>
            </div>
            <div class="lms-kpi-card">
                <div class="lms-kpi-label">Completed &amp; Certificates</div>
                <div class="lms-kpi-val"><?= (int)($stats['completed_courses'] ?? 0) ?> / <?= (int)($stats['certificates'] ?? 0) ?></div>
                <div class="small text-muted">Courses finished / certificates</div>
            </div>
        </div>

        <!-- My Enrolled Courses -->
        <div class="mb-5">
            <h3 class="lms-section-heading mb-3">
                <span class="material-symbols-outlined">menu_book</span>
                <span>My Enrolled Courses</span>
            </h3>

            <?php if (!empty($enrollments)): ?>
                <div class="row g-4">
                    <?php foreach ($enrollments as $enr):
                        $status = (string)$enr['enrollment_status'];
                        $pct = (int)($enr['progress_percent'] ?? 0);
                        $slug = (string)($enr['course_slug'] ?? '');
                        $resumeUrl = !empty($enr['last_lesson_slug'])
                            ? BASE_URL . '/student/course/' . rawurlencode($slug) . '/lesson/' . rawurlencode((string)$enr['last_lesson_slug'])
                            : BASE_URL . '/student/course/' . rawurlencode($slug);
                    ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="lms-course-enroll-card">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge <?= $status === 'completed' ? 'bg-success' : ($status === 'active' ? 'bg-dark' : 'bg-warning text-dark') ?>" style="font-size:0.72rem; text-transform:uppercase;">
                                    <?= htmlspecialchars($status) ?>
                                </span>
                                <span class="small text-muted"><?= htmlspecialchars((string)($enr['skill_level'] ?? 'Beginner')) ?></span>
                            </div>

                            <h4 class="mb-2" style="font-family:'Poppins',sans-serif; font-weight:700; font-size:1.05rem; color:#0f172a;">
                                <?= htmlspecialchars((string)$enr['training_name']) ?>
                            </h4>

                            <div class="small text-muted mb-3">
                                <?= (int)($enr['completed_lessons'] ?? 0) ?> of <?= (int)($enr['total_lessons'] ?? 0) ?> lessons completed
                            </div>

                            <div class="mb-3">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="text-muted">Course Progress</span>
                                    <strong style="color:#0f172a;"><?= $pct ?>%</strong>
                                </div>
                                <div class="lms-progress-track">
                                    <div class="lms-progress-fill" style="width: <?= $pct ?>%;"></div>
                                </div>
                            </div>

                            <div class="mt-auto d-flex flex-column gap-2 pt-2">
                                <?php if (in_array($status, ['active', 'completed'], true)): ?>
                                    <a href="<?= htmlspecialchars($resumeUrl) ?>" class="lms-btn-primary w-100">
                                        <span><?= $pct > 0 ? 'Continue Learning' : 'Start Course' ?></span>
                                        <span class="material-symbols-outlined" style="font-size:18px;">play_arrow</span>
                                    </a>
                                    <?php if (!empty($enr['certificate_code'])): ?>
                                        <a href="<?= BASE_URL ?>/student/certificate/<?= rawurlencode((string)$enr['certificate_code']) ?>" target="_blank" class="lms-btn-outline w-100">
                                            <span class="material-symbols-outlined" style="font-size:17px;">workspace_premium</span>
                                            <span>View Certificate</span>
                                        </a>
                                    <?php endif; ?>
                                <?php elseif ($status === 'pending'): ?>
                                    <form method="POST" action="<?= BASE_URL ?>/student/enroll" class="m-0">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token) ?>">
                                        <input type="hidden" name="course_id" value="<?= (int)$enr['course_id'] ?>">
                                        <button type="submit" class="lms-btn-dark w-100">Complete Payment</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="bg-white border rounded-4 p-5 text-center" style="border-style:dashed !important;">
                    <span class="material-symbols-outlined" style="font-size:46px; color:#f48221;">school</span>
                    <h4 class="mt-2" style="font-family:'Poppins',sans-serif; font-weight:700;">No Enrolled Courses Yet</h4>
                    <p class="text-muted mb-3">Explore our structured programmes in Cybersecurity, Data Analysis, and Web Development.</p>
                    <a href="<?= BASE_URL ?>/trainings" class="lms-btn-primary">Explore Course Catalogue</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Recent Assessment Results -->
        <div class="bg-white border rounded-4 p-4" style="border-color:#e2e8f0 !important;">
            <h3 class="lms-section-heading mb-3">
                <span class="material-symbols-outlined">quiz</span>
                <span>Recent Assessment Results</span>
            </h3>
            <?php if (!empty($attempts)): ?>
                <div class="lesson-table-wrap m-0">
                    <table class="lesson-block-table">
                        <thead>
                            <tr>
                                <th>Assessment</th>
                                <th>Course</th>
                                <th>Attempt</th>
                                <th>Score</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attempts as $att): ?>
                                <tr>
                                    <td>
                                        <a href="<?= BASE_URL ?>/student/assessment/<?= (int)$att['assessment_id'] ?>" class="fw-semibold text-dark text-decoration-none">
                                            <?= htmlspecialchars((string)$att['assessment_title']) ?>
                                        </a>
                                    </td>
                                    <td><?= htmlspecialchars((string)$att['course_title']) ?></td>
                                    <td>#<?= (int)$att['attempt_number'] ?></td>
                                    <td><strong><?= htmlspecialchars((string)$att['score_percent']) ?>%</strong> (<?= (int)$att['score_points'] ?>/<?= (int)$att['max_points'] ?>)</td>
                                    <td>
                                        <?php if (!empty($att['passed'])): ?>
                                            <span class="badge bg-success">Passed</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Retry Recommended</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted"><?= date('M j, Y H:i', strtotime((string)$att['submitted_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted mb-0">You haven't completed any quizzes or knowledge checks yet.</p>
            <?php endif; ?>
        </div>
    </div>
</section>
