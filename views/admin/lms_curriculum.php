<?php
/**
 * Course Curriculum Studio — Spider Tech Admin Operations Console
 */
$courseId = (int)$course['id'];
$courseModules = $modules ?? [];
$courseResources = $resources ?? [];
$courseStatus = (string)($course['course_status'] ?? 'published');
if (!in_array($courseStatus, ['published', 'draft', 'archived'], true)) {
    $courseStatus = 'published';
}
$courseSlug = (string)($course['slug'] ?? '');
$publicCourseUrl = $courseSlug !== ''
    ? BASE_URL . '/trainings/' . rawurlencode($courseSlug)
    : BASE_URL . '/trainings/detail?id=' . $courseId;

$totalModules = count($courseModules);
$totalLessons = 0;
foreach ($courseModules as $m) {
    $totalLessons += count($m['lessons'] ?? []);
}
$totalResources = count($courseResources);
$isPaid = !empty($course['payments_enabled']);
$feeLabel = $isPaid ? PaystackService::formatKobo((int)($course['payment_amount'] ?? 0)) : 'Free';
$passScore = (int)($course['passing_score_percent'] ?? 70);

$statusBadgeClass = match ($courseStatus) {
    'published' => 'badge-soft-green',
    'draft'     => 'badge-soft-amber',
    default     => 'badge-soft-muted',
};

$lessonTypeMeta = [
    'text'        => ['icon' => 'article', 'label' => 'Text Lesson', 'class' => 'lms-type-text'],
    'video'       => ['icon' => 'play_circle', 'label' => 'Video Lesson', 'class' => 'lms-type-video'],
    'interactive' => ['icon' => 'science', 'label' => 'Interactive Lab', 'class' => 'lms-type-interactive'],
    'assessment'  => ['icon' => 'quiz', 'label' => 'Assessment', 'class' => 'lms-type-assessment'],
    'resource'    => ['icon' => 'description', 'label' => 'Resource', 'class' => 'lms-type-resource'],
    'assignment'  => ['icon' => 'assignment', 'label' => 'Assignment', 'class' => 'lms-type-assignment'],
];

$resourceTypeMeta = [
    'link'    => ['icon' => 'link', 'label' => 'External Link', 'class' => 'lms-type-resource'],
    'pdf'     => ['icon' => 'picture_as_pdf', 'label' => 'PDF Document', 'class' => 'lms-type-video'],
    'dataset' => ['icon' => 'table_chart', 'label' => 'Dataset', 'class' => 'lms-type-assessment'],
    'diagram' => ['icon' => 'image', 'label' => 'Diagram / Image', 'class' => 'lms-type-interactive'],
    'file'    => ['icon' => 'attach_file', 'label' => 'File', 'class' => 'lms-type-text'],
];
?>

<div class="lms-admin-page">
    <!-- Header -->
    <div class="dashboard-header mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center">
                <a href="<?= BASE_URL ?>/admin/lms/courses" class="btn-action btn-back-header" title="Back to Online Courses">
                    <span class="material-symbols-outlined">arrow_back</span>
                </a>
                <div>
                    <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                        <h1 class="dashboard-title mb-0"><?= htmlspecialchars((string)$course['training_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
                        <span class="badge-status-pill <?= $statusBadgeClass ?>" style="cursor: default;">
                            <?php if ($courseStatus === 'published'): ?>
                                <span class="status-pulse-dot" style="background-color: #10b981; box-shadow: 0 0 0 2px rgba(16,185,129,.25);"></span>
                            <?php endif; ?>
                            <span><?= ucfirst($courseStatus) ?></span>
                        </span>
                    </div>
                    <p class="dashboard-subtitle">Curriculum Studio &bull; Configure metadata, modules, safe content-block lessons, and protected resources.</p>
                </div>
            </div>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <a href="<?= BASE_URL ?>/admin/lms/course/<?= $courseId ?>/assessments" class="btn-outline-custom">
                    <span class="material-symbols-outlined fs-16">quiz</span>
                    <span>Manage Quizzes</span>
                </a>
                <a href="<?= htmlspecialchars($publicCourseUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="btn-primary-custom">
                    <span class="material-symbols-outlined fs-16">open_in_new</span>
                    <span>Preview Public Page</span>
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

    <!-- Compact Summary Strip -->
    <div class="apps-stats-grid mb-4">
        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="stat-label">Modules</span>
                <span class="stat-icon bg-soft-blue text-blue">
                    <span class="material-symbols-outlined">folder_open</span>
                </span>
            </div>
            <div class="stat-value"><?= number_format($totalModules) ?></div>
            <div class="stat-desc">Structured learning sections</div>
        </div>

        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="stat-label">Lessons</span>
                <span class="stat-icon bg-soft-orange text-orange">
                    <span class="material-symbols-outlined">play_lesson</span>
                </span>
            </div>
            <div class="stat-value"><?= number_format($totalLessons) ?></div>
            <div class="stat-desc">Safe structured content lessons</div>
        </div>

        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="stat-label">Resources</span>
                <span class="stat-icon bg-soft-purple text-purple">
                    <span class="material-symbols-outlined">attach_file</span>
                </span>
            </div>
            <div class="stat-value"><?= number_format($totalResources) ?></div>
            <div class="stat-desc">Downloads &amp; reference links</div>
        </div>

        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="stat-label">Fee &amp; Pass Mark</span>
                <span class="stat-icon bg-soft-green text-green">
                    <span class="material-symbols-outlined">payments</span>
                </span>
            </div>
            <div class="stat-value"><?= htmlspecialchars($feeLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
            <div class="stat-desc">Pass score threshold: <?= $passScore ?>%</div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Left Column: Course Settings & Resource Upload -->
        <div class="col-lg-5">
            <!-- Course Settings & Metadata -->
            <div class="admin-card mb-4">
                <div class="admin-card-header">
                    <div class="lms-card-title-wrap">
                        <span class="lms-card-icon"><span class="material-symbols-outlined">tune</span></span>
                        <h5 class="admin-card-title">Course Settings &amp; Metadata</h5>
                    </div>
                </div>
                <div class="card-body-custom">
                    <form method="POST" action="<?= BASE_URL ?>/admin/lms/course/save">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                        <input type="hidden" name="course_id" value="<?= $courseId ?>">

                        <div class="mb-3">
                            <label class="form-label-custom">Course Title</label>
                            <input type="text" name="training_name" class="form-control-custom" value="<?= htmlspecialchars((string)$course['training_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label-custom">URL Slug</label>
                                <input type="text" name="slug" class="form-control-custom" value="<?= htmlspecialchars($courseSlug, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label-custom">Status</label>
                                <select name="course_status" class="lms-select-custom">
                                    <option value="published" <?= $courseStatus === 'published' ? 'selected' : '' ?>>Published</option>
                                    <option value="draft" <?= $courseStatus === 'draft' ? 'selected' : '' ?>>Draft</option>
                                    <option value="archived" <?= $courseStatus === 'archived' ? 'selected' : '' ?>>Archived</option>
                                </select>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-4">
                                <label class="form-label-custom">Skill Level</label>
                                <select name="skill_level" class="lms-select-custom">
                                    <?php foreach (['Beginner', 'Intermediate', 'Advanced', 'All Levels'] as $lvl): ?>
                                        <option value="<?= $lvl ?>" <?= ($course['skill_level'] ?? 'Beginner') === $lvl ? 'selected' : '' ?>><?= $lvl ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label-custom">Duration</label>
                                <input type="text" name="duration_label" class="form-control-custom" value="<?= htmlspecialchars((string)($course['duration_label'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" placeholder="6 Weeks">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label-custom">Pass Score %</label>
                                <input type="number" name="passing_score_percent" class="form-control-custom" min="1" max="100" value="<?= $passScore ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label-custom">Learning Format</label>
                            <input type="text" name="learning_format" class="form-control-custom" value="<?= htmlspecialchars((string)($course['learning_format'] ?? 'Self-Paced Online'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label-custom">Short Description</label>
                            <textarea name="training_description" class="form-control-custom" rows="3" required><?= htmlspecialchars((string)($course['training_description'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label-custom">Prerequisites</label>
                            <textarea name="prerequisites" class="form-control-custom" rows="2" placeholder="Recommended background or tools..."><?= htmlspecialchars((string)($course['prerequisites'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label-custom">Learning Objectives <span class="text-muted fw-normal" style="font-size: 0.74rem;">(one per line)</span></label>
                            <textarea name="learning_objectives_text" class="form-control-custom" rows="4"><?= htmlspecialchars((string)($objectives_text ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label-custom">Enrollment Fee (NGN)</label>
                            <input type="number" step="100" min="0" name="payment_amount_naira" class="form-control-custom" value="<?= (int)round(((int)($course['payment_amount'] ?? 0)) / 100) ?>">
                        </div>

                        <div class="lms-settings-toggles mb-4">
                            <div class="lms-toggle-row">
                                <div>
                                    <div class="lms-toggle-title">Paid Enrollment</div>
                                    <div class="lms-toggle-hint">Require Paystack verification before granting access</div>
                                </div>
                                <label class="form-switch-custom m-0" aria-label="Paid Enrollment">
                                    <input type="checkbox" name="payments_enabled" value="1" <?= !empty($course['payments_enabled']) ? 'checked' : '' ?>>
                                </label>
                            </div>
                            <div class="lms-toggle-row">
                                <div>
                                    <div class="lms-toggle-title">Online Course</div>
                                    <div class="lms-toggle-hint">Enable self-paced LMS player and module navigation</div>
                                </div>
                                <label class="form-switch-custom m-0" aria-label="Online Course">
                                    <input type="checkbox" name="is_online_course" value="1" <?= !empty($course['is_online_course']) ? 'checked' : '' ?>>
                                </label>
                            </div>
                            <div class="lms-toggle-row">
                                <div>
                                    <div class="lms-toggle-title">Enable Certificate</div>
                                    <div class="lms-toggle-hint">Issue verifiable certificate upon 100% completion</div>
                                </div>
                                <label class="form-switch-custom m-0" aria-label="Enable Certificate">
                                    <input type="checkbox" name="certificate_enabled" value="1" <?= !empty($course['certificate_enabled']) ? 'checked' : '' ?>>
                                </label>
                            </div>
                            <div class="lms-toggle-row">
                                <div>
                                    <div class="lms-toggle-title">Registration Open</div>
                                    <div class="lms-toggle-hint">Allow new learners to enroll in this course</div>
                                </div>
                                <label class="form-switch-custom m-0" aria-label="Registration Open">
                                    <input type="checkbox" name="registration_available" value="1" <?= !empty($course['registration_available']) ? 'checked' : '' ?>>
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn-primary-custom w-100">
                            <span class="material-symbols-outlined">save</span>
                            <span>Save Course Details</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Course Resources & Downloads -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <div class="lms-card-title-wrap">
                        <span class="lms-card-icon"><span class="material-symbols-outlined">folder_zip</span></span>
                        <h5 class="admin-card-title">Course Resources &amp; Downloads</h5>
                    </div>
                    <span class="title-badge-count"><?= $totalResources ?></span>
                </div>
                <div class="card-body-custom">
                    <?php if (!empty($courseResources)): ?>
                        <div class="lms-resource-list">
                            <?php foreach ($courseResources as $res):
                                $rType = (string)($res['resource_type'] ?? 'file');
                                $rMeta = $resourceTypeMeta[$rType] ?? $resourceTypeMeta['file'];
                                $sizeBytes = (int)($res['file_size_bytes'] ?? 0);
                                $sizeLabel = $sizeBytes > 0 ? number_format($sizeBytes / 1024, 1) . ' KB' : '';
                            ?>
                                <div class="lms-resource-row">
                                    <div class="d-flex align-items-center gap-3 min-w-0">
                                        <span class="lms-resource-type-icon <?= $rMeta['class'] ?>">
                                            <span class="material-symbols-outlined"><?= $rMeta['icon'] ?></span>
                                        </span>
                                        <div class="min-w-0">
                                            <div class="fw-semibold text-dark text-truncate" style="font-size: 0.84rem; font-family: 'Poppins', sans-serif;">
                                                <?= htmlspecialchars((string)$res['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                            </div>
                                            <div class="d-flex align-items-center flex-wrap gap-1 mt-1">
                                                <span class="lms-meta-pill"><?= htmlspecialchars($rMeta['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                                <?php if ($sizeLabel !== ''): ?>
                                                    <span class="text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($sizeLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <form method="POST" action="<?= BASE_URL ?>/admin/lms/resource/delete" class="m-0 flex-shrink-0">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                        <input type="hidden" name="course_id" value="<?= $courseId ?>">
                                        <input type="hidden" name="resource_id" value="<?= (int)$res['id'] ?>">
                                        <button type="button"
                                                class="btn-action delete"
                                                title="Remove Resource"
                                                onclick="lmsConfirmFormSubmit(this.form, 'Remove Resource', 'Are you sure you want to remove this downloadable resource from the course?', 'Yes, Remove')">
                                            <span class="material-symbols-outlined">delete</span>
                                        </button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-3 mb-3 rounded-2" style="background: #f8fafc; border: 1px dashed #cbd5e1;">
                            <span class="material-symbols-outlined text-muted" style="font-size: 24px;">attach_file</span>
                            <div class="text-muted mt-1" style="font-size: 0.78rem;">No downloadable resources attached yet.</div>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?= BASE_URL ?>/admin/lms/resource/save" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                        <input type="hidden" name="course_id" value="<?= $courseId ?>">

                        <div class="mb-3">
                            <label class="form-label-custom">Resource Title</label>
                            <input type="text" name="title" class="form-control-custom" placeholder="e.g. Week 1 Practice Dataset" required>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-5">
                                <label class="form-label-custom">Resource Type</label>
                                <select name="resource_type" class="lms-select-custom">
                                    <option value="link">External Link</option>
                                    <option value="pdf">PDF Document</option>
                                    <option value="dataset">Dataset (CSV/XLSX)</option>
                                    <option value="diagram">Diagram / Image</option>
                                    <option value="file">Other File</option>
                                </select>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label-custom">External URL</label>
                                <input type="url" name="external_url" class="form-control-custom" placeholder="https://... (for links)">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label-custom">Protected File Upload</label>
                            <label class="lms-file-dropzone">
                                <input type="file" name="resource_file" onchange="lmsUpdateFileDropzone(this)">
                                <span class="lms-file-dropzone-icon">
                                    <span class="material-symbols-outlined">cloud_upload</span>
                                </span>
                                <span class="lms-file-dropzone-title">Click to choose a file</span>
                                <span class="lms-file-dropzone-hint">PDF, PNG, JPG, WEBP, CSV, TXT, ZIP, DOCX, XLSX (max 15 MB) &bull; Stored outside public web root</span>
                                <span class="lms-file-selected-name" data-file-preview>
                                    <span class="material-symbols-outlined fs-14">description</span>
                                    <span data-file-name></span>
                                </span>
                            </label>
                        </div>

                        <button type="submit" class="btn-primary-custom w-100">
                            <span class="material-symbols-outlined">add_circle</span>
                            <span>Add Resource</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right Column: Modules & Lessons Builder -->
        <div class="col-lg-7">
            <!-- Add Curriculum Module Card -->
            <div class="admin-card mb-4">
                <div class="admin-card-header">
                    <div class="lms-card-title-wrap">
                        <span class="lms-card-icon"><span class="material-symbols-outlined">library_add</span></span>
                        <h5 class="admin-card-title">Add Curriculum Module</h5>
                    </div>
                </div>
                <div class="card-body-custom">
                    <form method="POST" action="<?= BASE_URL ?>/admin/lms/module/save">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                        <input type="hidden" name="course_id" value="<?= $courseId ?>">
                        <input type="hidden" name="is_published" value="1">

                        <div class="row g-2 mb-3">
                            <div class="col-md-8">
                                <label class="form-label-custom">Module Title</label>
                                <input type="text" name="title" class="form-control-custom" placeholder="e.g. Week 7: Cloud Security Basics" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label-custom">Module Code</label>
                                <input type="text" name="module_code" class="form-control-custom" placeholder="e.g. w7">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label-custom">Module Summary</label>
                            <textarea name="summary" class="form-control-custom" rows="2" placeholder="Concise overview of what learners will achieve in this module..."></textarea>
                        </div>

                        <button type="submit" class="btn-primary-custom">
                            <span class="material-symbols-outlined">add_circle</span>
                            <span>Add Module</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Existing Modules & Lessons -->
            <?php if (!empty($courseModules)): ?>
                <?php foreach ($courseModules as $mod):
                    $modLessons = $mod['lessons'] ?? [];
                    $modLessonCount = count($modLessons);
                ?>
                    <div class="admin-card mb-3">
                        <div class="lms-module-header">
                            <div class="d-flex align-items-start gap-3 min-w-0">
                                <span class="lms-order-badge">#<?= (int)$mod['sort_order'] ?></span>
                                <div class="min-w-0">
                                    <div class="d-flex align-items-center flex-wrap gap-2">
                                        <h6 class="mb-0 fw-bold text-dark" style="font-family: 'Poppins', sans-serif; font-size: 0.94rem;">
                                            <?= htmlspecialchars((string)$mod['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                        </h6>
                                        <span class="lms-meta-pill"><?= $modLessonCount ?> <?= $modLessonCount === 1 ? 'Lesson' : 'Lessons' ?></span>
                                        <?php if (!empty($mod['module_code'])): ?>
                                            <span class="lms-slug-code"><?= htmlspecialchars((string)$mod['module_code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($mod['summary'])): ?>
                                        <p class="text-muted mb-0 mt-1" style="font-size: 0.8rem; line-height: 1.45;">
                                            <?= htmlspecialchars((string)$mod['summary'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <form method="POST" action="<?= BASE_URL ?>/admin/lms/module/delete" class="m-0 flex-shrink-0">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                <input type="hidden" name="course_id" value="<?= $courseId ?>">
                                <input type="hidden" name="module_id" value="<?= (int)$mod['id'] ?>">
                                <button type="button"
                                        class="btn-action delete"
                                        title="Delete Module and Its Lessons"
                                        onclick="lmsConfirmFormSubmit(this.form, 'Delete Curriculum Module', 'Deleting this module will permanently remove all lessons inside it. Continue?', 'Yes, Delete Module')">
                                    <span class="material-symbols-outlined">delete</span>
                                </button>
                            </form>
                        </div>

                        <div class="card-body-custom">
                            <?php if (!empty($modLessons)): ?>
                                <div class="lms-lesson-list">
                                    <?php foreach ($modLessons as $les):
                                        $lType = (string)($les['lesson_type'] ?? 'text');
                                        $lMeta = $lessonTypeMeta[$lType] ?? $lessonTypeMeta['text'];
                                    ?>
                                        <div class="lms-lesson-row">
                                            <div class="d-flex align-items-center gap-3 min-w-0">
                                                <span class="lms-lesson-type-icon <?= $lMeta['class'] ?>" title="<?= htmlspecialchars($lMeta['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                                    <span class="material-symbols-outlined"><?= $lMeta['icon'] ?></span>
                                                </span>
                                                <div class="min-w-0">
                                                    <div class="fw-semibold text-dark" style="font-family: 'Poppins', sans-serif; font-size: 0.85rem; line-height: 1.3;">
                                                        <?= htmlspecialchars((string)$les['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                                    </div>
                                                    <div class="d-flex align-items-center flex-wrap gap-2 mt-1">
                                                        <span class="lms-meta-pill"><?= htmlspecialchars($lMeta['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                                        <span class="text-muted d-inline-flex align-items-center gap-1" style="font-size: 0.73rem;">
                                                            <span class="material-symbols-outlined fs-14">schedule</span>
                                                            <span><?= (int)$les['duration_minutes'] ?> min</span>
                                                        </span>
                                                        <?php if (!empty($les['is_preview'])): ?>
                                                            <span class="badge-status-pill badge-soft-green" style="padding: 2px 8px; font-size: 0.69rem; cursor: default;">Free Preview</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <form method="POST" action="<?= BASE_URL ?>/admin/lms/lesson/delete" class="m-0 flex-shrink-0">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                                <input type="hidden" name="course_id" value="<?= $courseId ?>">
                                                <input type="hidden" name="lesson_id" value="<?= (int)$les['id'] ?>">
                                                <button type="button"
                                                        class="btn-action delete"
                                                        title="Delete Lesson"
                                                        onclick="lmsConfirmFormSubmit(this.form, 'Delete Lesson', 'Are you sure you want to permanently delete this lesson?', 'Yes, Delete')">
                                                    <span class="material-symbols-outlined">delete</span>
                                                </button>
                                            </form>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-muted small mb-3 px-2 py-2 rounded-2" style="background: #f8fafc; border: 1px dashed #e2e8f0;">
                                    No lessons added to this module yet. Use the button below to author your first lesson.
                                </div>
                            <?php endif; ?>

                            <!-- Add Lesson Branded Collapsible Panel -->
                            <div class="lms-collapsible-card" data-lms-collapsible x-data="{ open: false }">
                                <button type="button"
                                        class="lms-collapsible-trigger"
                                        data-lms-collapse-trigger
                                        :class="{ 'is-open': open }"
                                        :aria-expanded="open.toString()"
                                        @click="open = !open">
                                    <span class="lms-collapsible-trigger-left">
                                        <span class="lms-collapsible-plus">
                                            <span class="material-symbols-outlined">add</span>
                                        </span>
                                        <span>Add Lesson to Module</span>
                                    </span>
                                    <span class="material-symbols-outlined lms-collapsible-chevron">expand_more</span>
                                </button>

                                <div class="lms-collapsible-body" data-lms-collapse-body x-show="open" x-transition.opacity.duration.150ms x-cloak>
                                    <form method="POST" action="<?= BASE_URL ?>/admin/lms/lesson/save">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                        <input type="hidden" name="course_id" value="<?= $courseId ?>">
                                        <input type="hidden" name="module_id" value="<?= (int)$mod['id'] ?>">
                                        <input type="hidden" name="is_published" value="1">

                                        <div class="row g-2 mb-3">
                                            <div class="col-md-6">
                                                <label class="form-label-custom">Lesson Title</label>
                                                <input type="text" name="title" class="form-control-custom" placeholder="e.g. Understanding HTTP Requests" required>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label-custom">Lesson Type</label>
                                                <select name="lesson_type" class="lms-select-custom">
                                                    <option value="text">Text Lesson</option>
                                                    <option value="video">Video Lesson</option>
                                                    <option value="interactive">Interactive Lab</option>
                                                    <option value="assessment">Assessment</option>
                                                    <option value="resource">Resource</option>
                                                    <option value="assignment">Assignment</option>
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label-custom">Minutes</label>
                                                <input type="number" name="duration_minutes" class="form-control-custom" value="15" min="1">
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label-custom">Short Summary</label>
                                            <input type="text" name="summary" class="form-control-custom" placeholder="Brief summary displayed on the course syllabus">
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label-custom">Optional Video URL</label>
                                            <input type="url" name="video_url" class="form-control-custom" placeholder="https://youtube.com/... or https://vimeo.com/...">
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label-custom">Lesson Text Paragraphs</label>
                                            <textarea name="lesson_body_text" class="form-control-custom" rows="3" placeholder="Separate paragraphs with a blank line — safely escaped on render"></textarea>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label-custom">Structured JSON Content Blocks <span class="text-muted fw-normal" style="font-size: 0.72rem;">(optional advanced override)</span></label>
                                            <textarea name="content_blocks_json" class="form-control-custom font-monospace" rows="2" placeholder='[{"type":"callout","variant":"tip","title":"Note","text":"..."}]'></textarea>
                                        </div>

                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pt-2 border-top">
                                            <label class="form-switch-custom m-0">
                                                <input type="checkbox" name="is_preview" value="1">
                                                <span class="fw-semibold text-dark" style="font-size: 0.8rem;">Allow Free Public Preview</span>
                                            </label>
                                            <button type="submit" class="btn-primary-custom">
                                                <span class="material-symbols-outlined">save</span>
                                                <span>Save Lesson</span>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="admin-card">
                    <div class="lms-empty-state">
                        <div class="lms-empty-state-icon">
                            <span class="material-symbols-outlined">folder_open</span>
                        </div>
                        <h5>No Curriculum Modules Yet</h5>
                        <p>Start structuring this course by adding your first module above, then attach lessons and learning activities.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function lmsUpdateFileDropzone(input) {
    const zone = input.closest('.lms-file-dropzone');
    if (!zone) return;
    const preview = zone.querySelector('[data-file-preview]');
    const nameEl = zone.querySelector('[data-file-name]');
    if (!preview || !nameEl) return;
    if (input.files && input.files.length > 0) {
        nameEl.textContent = input.files[0].name;
        preview.classList.add('has-file');
    } else {
        nameEl.textContent = '';
        preview.classList.remove('has-file');
    }
}

function lmsConfirmFormSubmit(form, title, message, confirmText) {
    if (!form) return;
    const openBrandModal = function () {
        if (window.Alpine && Alpine.store('actionModal')) {
            Alpine.store('actionModal').show({
                id: 'lms-form-action',
                title: title || 'Confirm Action',
                message: message || 'Please confirm you want to proceed.',
                confirmText: confirmText || 'Yes, Delete',
                variant: 'danger',
                icon: 'delete_forever',
                callback: function () {
                    form.submit();
                }
            });
            return true;
        }
        return false;
    };

    if (openBrandModal()) return;
    setTimeout(function () {
        if (!openBrandModal()) {
            lmsShowFallbackConfirmModal(form, title, message, confirmText);
        }
    }, 150);
}

function lmsShowFallbackConfirmModal(form, title, message, confirmText) {
    let overlay = document.getElementById('lmsFallbackConfirmModal');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'lmsFallbackConfirmModal';
        overlay.className = 'modal-custom show';
        overlay.innerHTML =
            '<div class="modal-content-custom" style="max-width:440px;">' +
                '<div class="modal-header-custom">' +
                    '<h5 class="m-0 fw-700" id="lmsFallbackTitle"></h5>' +
                    '<button type="button" class="btn-action" id="lmsFallbackClose"><span class="material-symbols-outlined">close</span></button>' +
                '</div>' +
                '<div class="modal-body-custom"><p class="m-0 text-secondary" id="lmsFallbackMessage" style="font-size:0.86rem;"></p></div>' +
                '<div class="modal-footer-custom">' +
                    '<button type="button" class="btn-pill-cancel" id="lmsFallbackCancel">Cancel</button>' +
                    '<button type="button" class="btn-danger-brand" id="lmsFallbackConfirm"></button>' +
                '</div>' +
            '</div>';
        document.body.appendChild(overlay);
    }
    overlay.querySelector('#lmsFallbackTitle').textContent = title || 'Confirm Action';
    overlay.querySelector('#lmsFallbackMessage').textContent = message || '';
    overlay.querySelector('#lmsFallbackConfirm').textContent = confirmText || 'Confirm';
    overlay.classList.add('show');

    const closeModal = function () { overlay.classList.remove('show'); };
    overlay.querySelector('#lmsFallbackClose').onclick = closeModal;
    overlay.querySelector('#lmsFallbackCancel').onclick = closeModal;
    overlay.querySelector('#lmsFallbackConfirm').onclick = function () {
        closeModal();
        form.submit();
    };
}

// Vanilla JS fallback for collapsible panels when Alpine CDN is unavailable, with clean handoff on late alpine:init
document.addEventListener('alpine:init', function () {
    document.querySelectorAll('[data-lms-collapsible]').forEach(function (card) {
        const trigger = card.querySelector('[data-lms-collapse-trigger]');
        const body = card.querySelector('[data-lms-collapse-body]');
        if (body) body.classList.remove('lms-fallback-hidden');
        if (trigger) {
            trigger.classList.remove('is-open');
            trigger.setAttribute('aria-expanded', 'false');
        }
    });
});

document.addEventListener('DOMContentLoaded', function () {
    setTimeout(function () {
        if (window.Alpine) return;
        document.querySelectorAll('[data-lms-collapsible]').forEach(function (card) {
            const trigger = card.querySelector('[data-lms-collapse-trigger]');
            const body = card.querySelector('[data-lms-collapse-body]');
            if (!trigger || !body) return;
            body.removeAttribute('x-cloak');
            body.classList.add('lms-fallback-hidden');
            trigger.addEventListener('click', function () {
                if (window.Alpine) return;
                const isOpen = !body.classList.contains('lms-fallback-hidden');
                body.classList.toggle('lms-fallback-hidden', isOpen);
                trigger.classList.toggle('is-open', !isOpen);
                trigger.setAttribute('aria-expanded', (!isOpen).toString());
            });
        });
    }, 350);
});
</script>
