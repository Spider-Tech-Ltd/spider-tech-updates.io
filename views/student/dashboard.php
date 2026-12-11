<link rel="stylesheet" href="<?= BASE_URL ?>/css/trainings.css?v=<?= filemtime(ROOT_PATH . '/css/trainings.css') ?>" />
<link rel="stylesheet" href="<?= BASE_URL ?>/css/lms.css?v=<?= filemtime(ROOT_PATH . '/css/lms.css') ?>" />

<section class="page-header">
    <div class="container">
        <div class="lms-page-header-inner">
            <div class="lms-page-header-copy">
                <h1 class="page-title">Learner <span>Dashboard</span></h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb-custom">
                        <li class="breadcrumb-item-custom"><a href="<?= BASE_URL ?>/">Home</a></li>
                        <li class="breadcrumb-item-custom"><a href="<?= BASE_URL ?>/trainings">Trainings</a></li>
                        <li class="breadcrumb-item-custom active" aria-current="page">Dashboard</li>
                    </ol>
                </nav>
            </div>
            <div class="lms-page-header-actions">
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
        <div class="lms-profile-banner">
            <div class="lms-profile-identity">
                <div class="lms-profile-avatar" aria-hidden="true">
                    <?= htmlspecialchars(strtoupper(substr((string)($member['name'] ?? 'L'), 0, 2)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </div>
                <div class="lms-profile-meta">
                    <h2 class="lms-profile-name">
                        <?= htmlspecialchars((string)($member['name'] ?? 'Learner'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                    </h2>
                    <div class="lms-profile-email"><?= htmlspecialchars((string)($member['email'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                </div>
            </div>
            <div class="lms-profile-actions">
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
                <div class="row">
                    <?php foreach ($enrollments as $enr):
                        $status = (string)$enr['enrollment_status'];
                        $pct = (int)($enr['progress_percent'] ?? 0);
                        $slug = (string)($enr['course_slug'] ?? '');
                        $resumeUrl = !empty($enr['last_lesson_slug'])
                            ? BASE_URL . '/student/course/' . rawurlencode($slug) . '/lesson/' . rawurlencode((string)$enr['last_lesson_slug'])
                            : BASE_URL . '/student/course/' . rawurlencode($slug);
                        $badgeStatusClass = $status === 'completed'
                            ? 'is-completed'
                            : ($status === 'active' ? 'is-active' : 'is-pending');
                    ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="lms-course-enroll-card">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="lms-badge <?= $badgeStatusClass ?>">
                                    <?= htmlspecialchars($status, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </span>
                                <span class="small text-muted"><?= htmlspecialchars((string)($enr['skill_level'] ?? 'Beginner'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                            </div>

                            <h4 class="mb-2" style="font-family:'Poppins',sans-serif; font-weight:700; font-size:1.05rem; color:#0f172a;">
                                <?= htmlspecialchars((string)$enr['training_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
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

                            <div class="lms-enroll-actions">
                                <?php if (in_array($status, ['active', 'completed'], true)): ?>
                                    <a href="<?= htmlspecialchars($resumeUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="lms-btn-primary w-100">
                                        <span><?= $pct > 0 ? 'Continue Learning' : 'Start Course' ?></span>
                                        <span class="material-symbols-outlined" style="font-size:18px;">play_arrow</span>
                                    </a>
                                    <?php if (!empty($enr['certificate_code'])): ?>
                                        <a href="<?= BASE_URL ?>/student/certificate/<?= rawurlencode((string)$enr['certificate_code']) ?>" target="_blank" rel="noopener noreferrer" class="lms-btn-outline w-100">
                                            <span class="material-symbols-outlined" style="font-size:17px;">workspace_premium</span>
                                            <span>View Certificate</span>
                                        </a>
                                    <?php endif; ?>
                                <?php elseif ($status === 'pending'): ?>
                                    <form method="POST" action="<?= BASE_URL ?>/student/enroll" class="m-0">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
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
                <div class="lms-empty-state-card">
                    <span class="material-symbols-outlined" style="font-size:46px; color:#f48221;">school</span>
                    <h4 class="mt-2" style="font-family:'Poppins',sans-serif; font-weight:700;">No Enrolled Courses Yet</h4>
                    <p class="text-muted mb-3">Explore our structured programmes in Cybersecurity, Data Analysis, and Web Development.</p>
                    <a href="<?= BASE_URL ?>/trainings" class="lms-btn-primary">Explore Course Catalogue</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Recent Assessment Results -->
        <div class="lms-dashboard-card">
            <h3 class="lms-section-heading mb-3">
                <span class="material-symbols-outlined">quiz</span>
                <span>Recent Assessment Results</span>
            </h3>
            <?php if (!empty($attempts)): ?>
                <div class="lesson-table-wrap lms-responsive-stack-wrap m-0">
                    <table class="lesson-block-table lms-responsive-stack-table">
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
                                    <td data-label="Assessment">
                                        <a href="<?= BASE_URL ?>/student/assessment/<?= (int)$att['assessment_id'] ?>" class="lms-assessment-link">
                                            <?= htmlspecialchars((string)$att['assessment_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                        </a>
                                    </td>
                                    <td data-label="Course"><?= htmlspecialchars((string)$att['course_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                    <td data-label="Attempt">#<?= (int)$att['attempt_number'] ?></td>
                                    <td data-label="Score"><strong><?= htmlspecialchars((string)$att['score_percent'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>%</strong> (<?= (int)$att['score_points'] ?>/<?= (int)$att['max_points'] ?>)</td>
                                    <td data-label="Status">
                                        <?php if (!empty($att['passed'])): ?>
                                            <span class="lms-badge is-passed">Passed</span>
                                        <?php else: ?>
                                            <span class="lms-badge is-retry">Retry Recommended</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Date" class="text-muted"><?= date('M j, Y H:i', strtotime((string)$att['submitted_at'])) ?></td>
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
