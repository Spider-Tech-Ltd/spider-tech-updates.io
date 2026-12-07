<!-- Course Curriculum Studio — Spider Tech Admin -->
<div class="dashboard-header mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <a href="<?= BASE_URL ?>/admin/lms/courses" class="small text-muted text-decoration-none d-inline-flex align-items-center gap-1 mb-1">
                <span class="material-symbols-outlined fs-16">arrow_back</span> Back to Online Courses
            </a>
            <h1 class="dashboard-title mb-0"><?= htmlspecialchars((string)$course['training_name']) ?> — Curriculum Studio</h1>
            <p class="dashboard-subtitle">Configure course details, structured modules, safe content-block lessons, and protected resources.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/admin/lms/course/<?= (int)$course['id'] ?>/assessments" class="btn btn-sm btn-light border">Manage Quizzes</a>
            <a href="<?= BASE_URL ?>/trainings/<?= rawurlencode((string)($course['slug'] ?? '')) ?>" target="_blank" class="btn btn-sm btn-dark">Preview Public Page</a>
        </div>
    </div>
</div>

<?php if (!empty($flash_success)): ?>
    <div class="alert alert-success rounded-3"><?= htmlspecialchars((string)$flash_success) ?></div>
<?php endif; ?>
<?php if (!empty($flash_error)): ?>
    <div class="alert alert-danger rounded-3"><?= htmlspecialchars((string)$flash_error) ?></div>
<?php endif; ?>

<div class="row g-4">
    <!-- Left Column: Course Settings & Resource Upload -->
    <div class="col-lg-5">
        <div class="admin-card mb-4">
            <div class="p-3 border-bottom fw-bold">Course Settings &amp; Metadata</div>
            <div class="p-3">
                <form method="POST" action="<?= BASE_URL ?>/admin/lms/course/save">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token) ?>">
                    <input type="hidden" name="course_id" value="<?= (int)$course['id'] ?>">

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Course Title</label>
                        <input type="text" name="training_name" class="form-control form-control-sm" value="<?= htmlspecialchars((string)$course['training_name']) ?>" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">URL Slug</label>
                            <input type="text" name="slug" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($course['slug'] ?? '')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Status</label>
                            <select name="course_status" class="form-select form-select-sm">
                                <?php $cs = (string)($course['course_status'] ?? 'published'); ?>
                                <option value="published" <?= $cs === 'published' ? 'selected' : '' ?>>Published</option>
                                <option value="draft" <?= $cs === 'draft' ? 'selected' : '' ?>>Draft</option>
                                <option value="archived" <?= $cs === 'archived' ? 'selected' : '' ?>>Archived</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Level</label>
                            <select name="skill_level" class="form-select form-select-sm">
                                <?php foreach (['Beginner', 'Intermediate', 'Advanced', 'All Levels'] as $lvl): ?>
                                    <option value="<?= $lvl ?>" <?= ($course['skill_level'] ?? 'Beginner') === $lvl ? 'selected' : '' ?>><?= $lvl ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Duration</label>
                            <input type="text" name="duration_label" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($course['duration_label'] ?? '')) ?>" placeholder="6 Weeks">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Pass Score %</label>
                            <input type="number" name="passing_score_percent" class="form-control form-control-sm" min="1" max="100" value="<?= (int)($course['passing_score_percent'] ?? 70) ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Learning Format</label>
                        <input type="text" name="learning_format" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($course['learning_format'] ?? 'Self-Paced Online')) ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Short Description</label>
                        <textarea name="training_description" class="form-control form-control-sm" rows="2" required><?= htmlspecialchars((string)($course['training_description'] ?? '')) ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Prerequisites</label>
                        <textarea name="prerequisites" class="form-control form-control-sm" rows="2"><?= htmlspecialchars((string)($course['prerequisites'] ?? '')) ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Learning Objectives (one per line)</label>
                        <textarea name="learning_objectives_text" class="form-control form-control-sm" rows="4"><?= htmlspecialchars((string)($objectives_text ?? '')) ?></textarea>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Fee (NGN)</label>
                            <input type="number" step="100" min="0" name="payment_amount_naira" class="form-control form-control-sm" value="<?= (int)round(((int)($course['payment_amount'] ?? 0)) / 100) ?>">
                        </div>
                        <div class="col-md-6 d-flex flex-column justify-content-end gap-1">
                            <label class="small"><input type="checkbox" name="payments_enabled" value="1" <?= !empty($course['payments_enabled']) ? 'checked' : '' ?>> Paid Enrollment</label>
                            <label class="small"><input type="checkbox" name="is_online_course" value="1" <?= !empty($course['is_online_course']) ? 'checked' : '' ?>> Online Course</label>
                            <label class="small"><input type="checkbox" name="certificate_enabled" value="1" <?= !empty($course['certificate_enabled']) ? 'checked' : '' ?>> Enable Certificate</label>
                            <label class="small"><input type="checkbox" name="registration_available" value="1" <?= !empty($course['registration_available']) ? 'checked' : '' ?>> Registration Open</label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-sm btn-primary-custom w-100">Save Course Details</button>
                </form>
            </div>
        </div>

        <!-- Protected Resources & External Links -->
        <div class="admin-card">
            <div class="p-3 border-bottom fw-bold">Course Resources &amp; Downloads</div>
            <div class="p-3">
                <?php if (!empty($resources)): ?>
                    <ul class="list-group list-group-flush mb-3">
                        <?php foreach ($resources as $res): ?>
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <div class="fw-semibold small"><?= htmlspecialchars((string)$res['title']) ?></div>
                                    <div class="text-muted" style="font-size:0.74rem;"><?= htmlspecialchars((string)$res['resource_type']) ?></div>
                                </div>
                                <form method="POST" action="<?= BASE_URL ?>/admin/lms/resource/delete" class="m-0">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token) ?>">
                                    <input type="hidden" name="course_id" value="<?= (int)$course['id'] ?>">
                                    <input type="hidden" name="resource_id" value="<?= (int)$res['id'] ?>">
                                    <button type="submit" class="btn btn-xs btn-outline-danger" style="font-size:0.72rem;">Remove</button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <form method="POST" action="<?= BASE_URL ?>/admin/lms/resource/save" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token) ?>">
                    <input type="hidden" name="course_id" value="<?= (int)$course['id'] ?>">
                    <div class="mb-2">
                        <input type="text" name="title" class="form-control form-control-sm" placeholder="Resource title" required>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-5">
                            <select name="resource_type" class="form-select form-select-sm">
                                <option value="link">External Link</option>
                                <option value="pdf">PDF Document</option>
                                <option value="dataset">Dataset (CSV/XLSX)</option>
                                <option value="diagram">Diagram / Image</option>
                                <option value="file">Other File</option>
                            </select>
                        </div>
                        <div class="col-7">
                            <input type="url" name="external_url" class="form-control form-control-sm" placeholder="https://... (for links)">
                        </div>
                    </div>
                    <div class="mb-2">
                        <input type="file" name="resource_file" class="form-control form-control-sm">
                        <div class="text-muted" style="font-size:0.7rem;">Allowed files: pdf, png, jpg, webp, csv, txt, zip, docx, xlsx (max 15 MB). Stored outside public web access.</div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-dark w-100">Add Resource</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Right Column: Modules & Lessons Builder -->
    <div class="col-lg-7">
        <!-- Add Module Card -->
        <div class="admin-card mb-4">
            <div class="p-3 border-bottom fw-bold">Add Curriculum Module</div>
            <div class="p-3">
                <form method="POST" action="<?= BASE_URL ?>/admin/lms/module/save">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token) ?>">
                    <input type="hidden" name="course_id" value="<?= (int)$course['id'] ?>">
                    <input type="hidden" name="is_published" value="1">
                    <div class="row g-2 mb-2">
                        <div class="col-md-8">
                            <input type="text" name="title" class="form-control form-control-sm" placeholder="e.g. Week 7: Cloud Security Basics" required>
                        </div>
                        <div class="col-md-4">
                            <input type="text" name="module_code" class="form-control form-control-sm" placeholder="Code (e.g. w7)">
                        </div>
                    </div>
                    <div class="mb-2">
                        <textarea name="summary" class="form-control form-control-sm" rows="2" placeholder="Module overview / summary"></textarea>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary-custom">Add Module</button>
                </form>
            </div>
        </div>

        <!-- Existing Modules & Lessons -->
        <?php foreach ($modules as $mod): ?>
            <div class="admin-card mb-3">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-light">
                    <div>
                        <strong class="text-dark"><?= htmlspecialchars((string)$mod['title']) ?></strong>
                        <span class="badge bg-white text-muted border ms-1">#<?= (int)$mod['sort_order'] ?></span>
                        <?php if (!empty($mod['summary'])): ?>
                            <div class="small text-muted"><?= htmlspecialchars((string)$mod['summary']) ?></div>
                        <?php endif; ?>
                    </div>
                    <form method="POST" action="<?= BASE_URL ?>/admin/lms/module/delete" class="m-0" onsubmit="return confirm('Delete this module and its lessons?');">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token) ?>">
                        <input type="hidden" name="course_id" value="<?= (int)$course['id'] ?>">
                        <input type="hidden" name="module_id" value="<?= (int)$mod['id'] ?>">
                        <button type="submit" class="btn btn-xs btn-outline-danger" style="font-size:0.74rem;">Delete Module</button>
                    </form>
                </div>

                <div class="p-3">
                    <?php if (!empty($mod['lessons'])): ?>
                        <ul class="list-group list-group-flush mb-3">
                            <?php foreach ($mod['lessons'] as $les): ?>
                                <li class="list-group-item px-0 d-flex justify-content-between align-items-center gap-2">
                                    <div>
                                        <span class="fw-semibold text-dark small"><?= htmlspecialchars((string)$les['title']) ?></span>
                                        <div class="text-muted" style="font-size:0.74rem;">
                                            <?= htmlspecialchars((string)$les['lesson_type']) ?> &bull; <?= (int)$les['duration_minutes'] ?> min
                                            <?= !empty($les['is_preview']) ? ' &bull; <span class="text-success">Free Preview</span>' : '' ?>
                                        </div>
                                    </div>
                                    <form method="POST" action="<?= BASE_URL ?>/admin/lms/lesson/delete" class="m-0" onsubmit="return confirm('Delete this lesson?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token) ?>">
                                        <input type="hidden" name="course_id" value="<?= (int)$course['id'] ?>">
                                        <input type="hidden" name="lesson_id" value="<?= (int)$les['id'] ?>">
                                        <button type="submit" class="btn btn-xs btn-light border text-danger" style="font-size:0.72rem;">Delete</button>
                                    </form>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <!-- Add Lesson Form (Structured Safe Blocks — No Arbitrary HTML/JS) -->
                    <details>
                        <summary class="small fw-semibold text-primary" style="cursor:pointer;">+ Add Lesson to Module</summary>
                        <form method="POST" action="<?= BASE_URL ?>/admin/lms/lesson/save" class="mt-3 p-3 bg-light rounded-3 border">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token) ?>">
                            <input type="hidden" name="course_id" value="<?= (int)$course['id'] ?>">
                            <input type="hidden" name="module_id" value="<?= (int)$mod['id'] ?>">
                            <input type="hidden" name="is_published" value="1">

                            <div class="row g-2 mb-2">
                                <div class="col-md-7">
                                    <input type="text" name="title" class="form-control form-control-sm" placeholder="Lesson title" required>
                                </div>
                                <div class="col-md-3">
                                    <select name="lesson_type" class="form-select form-select-sm">
                                        <option value="text">Text Lesson</option>
                                        <option value="video">Video Lesson</option>
                                        <option value="interactive">Interactive Lab</option>
                                        <option value="assessment">Assessment</option>
                                        <option value="resource">Resource</option>
                                        <option value="assignment">Assignment</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <input type="number" name="duration_minutes" class="form-control form-control-sm" value="15" min="1" title="Minutes">
                                </div>
                            </div>
                            <div class="mb-2">
                                <input type="text" name="summary" class="form-control form-control-sm" placeholder="Short summary">
                            </div>
                            <div class="mb-2">
                                <input type="url" name="video_url" class="form-control form-control-sm" placeholder="Optional YouTube or Vimeo URL">
                            </div>
                            <div class="mb-2">
                                <textarea name="lesson_body_text" class="form-control form-control-sm" rows="3" placeholder="Lesson text paragraphs (separated by blank lines — safely escaped on render)"></textarea>
                            </div>
                            <div class="mb-2">
                                <textarea name="content_blocks_json" class="form-control form-control-sm font-monospace" rows="2" placeholder='Optional structured JSON blocks (e.g. [{"type":"callout","variant":"tip","title":"Note","text":"..."}])'></textarea>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <label class="small"><input type="checkbox" name="is_preview" value="1"> Allow Free Public Preview</label>
                                <button type="submit" class="btn btn-sm btn-dark">Save Lesson</button>
                            </div>
                        </form>
                    </details>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
