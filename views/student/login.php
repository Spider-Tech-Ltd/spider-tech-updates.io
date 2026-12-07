<link rel="stylesheet" href="<?= BASE_URL ?>/css/trainings.css?v=<?= filemtime(ROOT_PATH . '/css/trainings.css') ?>" />
<link rel="stylesheet" href="<?= BASE_URL ?>/css/lms.css?v=<?= filemtime(ROOT_PATH . '/css/lms.css') ?>" />

<section class="page-header">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <h1 class="page-title">Learner <span>Sign In</span></h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb-custom">
                        <li class="breadcrumb-item-custom"><a href="<?= BASE_URL ?>/">Home</a></li>
                        <li class="breadcrumb-item-custom"><a href="<?= BASE_URL ?>/trainings">Trainings</a></li>
                        <li class="breadcrumb-item-custom active" aria-current="page">Sign In</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</section>

<section class="lms-portal-section">
    <div class="container">
        <div class="lms-auth-wrap">
            <div class="text-center mb-4">
                <span class="material-symbols-outlined" style="font-size:40px; color:#f48221;">school</span>
                <h2 class="mt-2 mb-1" style="font-family:'Poppins',sans-serif; font-weight:700; font-size:1.45rem; color:#0f172a;">Welcome Back</h2>
                <p class="text-muted mb-0" style="font-size:0.88rem;">Sign in with your Spider Technologies learner or community account.</p>
            </div>

            <?php if (!empty($success)): ?>
                <div class="lms-alert lms-alert-success" role="status"><?= htmlspecialchars((string)$success) ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="lms-alert lms-alert-error" role="alert"><?= htmlspecialchars((string)$error) ?></div>
            <?php endif; ?>

            <form method="POST" action="<?= BASE_URL ?>/student/login" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token) ?>">
                <?php if (!empty($return_to)): ?>
                    <input type="hidden" name="return_to" value="<?= htmlspecialchars((string)$return_to) ?>">
                <?php endif; ?>

                <div class="mb-3">
                    <label for="studentEmail" class="form-label fw-semibold" style="font-size:0.86rem;">Email Address</label>
                    <input type="email" id="studentEmail" name="email" class="form-control" required autocomplete="email" placeholder="you@example.com">
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="studentPassword" class="form-label fw-semibold mb-0" style="font-size:0.86rem;">Password</label>
                        <a href="<?= BASE_URL ?>/forum/forgot-password" style="font-size:0.8rem; color:#f48221;">Forgot password?</a>
                    </div>
                    <input type="password" id="studentPassword" name="password" class="form-control" required autocomplete="current-password" placeholder="Enter your password">
                </div>

                <button type="submit" class="lms-btn-primary w-100 mt-2">
                    <span>Sign In to Learning Portal</span>
                    <span class="material-symbols-outlined" style="font-size:18px;">arrow_forward</span>
                </button>
            </form>

            <div class="text-center mt-4 pt-3 border-top" style="font-size:0.88rem; color:#475569;">
                New to Spider Technologies Learning?
                <a href="<?= BASE_URL ?>/student/register<?= !empty($return_to) ? '?return_to=' . urlencode((string)$return_to) : '' ?>" style="color:#f48221; font-weight:600;">Create an account</a>
            </div>
        </div>
    </div>
</section>
