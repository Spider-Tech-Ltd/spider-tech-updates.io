<link rel="stylesheet" href="<?= BASE_URL ?>/css/trainings.css?v=<?= filemtime(ROOT_PATH . '/css/trainings.css') ?>" />
<link rel="stylesheet" href="<?= BASE_URL ?>/css/lms.css?v=<?= filemtime(ROOT_PATH . '/css/lms.css') ?>" />

<section class="page-header">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <h1 class="page-title">Create Learner <span>Account</span></h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb-custom">
                        <li class="breadcrumb-item-custom"><a href="<?= BASE_URL ?>/">Home</a></li>
                        <li class="breadcrumb-item-custom"><a href="<?= BASE_URL ?>/trainings">Trainings</a></li>
                        <li class="breadcrumb-item-custom active" aria-current="page">Register</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</section>

<section class="lms-portal-section">
    <div class="container">
        <div class="lms-auth-wrap" style="max-width:520px;">
            <div class="text-center mb-4">
                <span class="material-symbols-outlined" style="font-size:40px; color:#f48221;">person_add</span>
                <h2 class="mt-2 mb-1" style="font-family:'Poppins',sans-serif; font-weight:700; font-size:1.45rem; color:#0f172a;">Start Your Learning Journey</h2>
                <p class="text-muted mb-0" style="font-size:0.88rem;">Create one unified account to enroll in courses, save lesson progress, and earn certificates.</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="lms-alert lms-alert-error" role="alert"><?= htmlspecialchars((string)$error) ?></div>
            <?php endif; ?>

            <form method="POST" action="<?= BASE_URL ?>/student/register">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrf_token) ?>">
                <?php if (!empty($return_to)): ?>
                    <input type="hidden" name="return_to" value="<?= htmlspecialchars((string)$return_to) ?>">
                <?php endif; ?>

                <div class="mb-3">
                    <label for="regName" class="form-label fw-semibold" style="font-size:0.86rem;">Full Name</label>
                    <input type="text" id="regName" name="name" class="form-control" required value="<?= htmlspecialchars((string)($old['name'] ?? '')) ?>" placeholder="e.g. Amina Bello">
                </div>

                <div class="mb-3">
                    <label for="regEmail" class="form-label fw-semibold" style="font-size:0.86rem;">Email Address</label>
                    <input type="email" id="regEmail" name="email" class="form-control" required value="<?= htmlspecialchars((string)($old['email'] ?? '')) ?>" placeholder="you@example.com">
                </div>

                <div class="mb-3">
                    <label for="regPhone" class="form-label fw-semibold" style="font-size:0.86rem;">Phone Number <span class="text-muted fw-normal">(Optional)</span></label>
                    <input type="tel" id="regPhone" name="phone" class="form-control" value="<?= htmlspecialchars((string)($old['phone'] ?? '')) ?>" placeholder="+234 800 000 0000">
                </div>

                <div class="mb-3">
                    <label for="regPass" class="form-label fw-semibold" style="font-size:0.86rem;">Password</label>
                    <input type="password" id="regPass" name="password" class="form-control" required autocomplete="new-password" placeholder="Min. 8 chars with upper, lower, number & symbol">
                </div>

                <div class="mb-3">
                    <label for="regPassConfirm" class="form-label fw-semibold" style="font-size:0.86rem;">Confirm Password</label>
                    <input type="password" id="regPassConfirm" name="confirm_password" class="form-control" required autocomplete="new-password" placeholder="Re-enter password">
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="acceptTerms" name="accept_terms" value="1" required>
                    <label class="form-check-label" for="acceptTerms" style="font-size:0.83rem; color:#475569;">
                        I agree to Spider Technologies' learning platform terms and academic integrity guidelines.
                    </label>
                </div>

                <button type="submit" class="lms-btn-primary w-100">
                    <span>Create Account & Continue</span>
                    <span class="material-symbols-outlined" style="font-size:18px;">arrow_forward</span>
                </button>
            </form>

            <div class="text-center mt-4 pt-3 border-top" style="font-size:0.88rem; color:#475569;">
                Already have an account?
                <a href="<?= BASE_URL ?>/student/login<?= !empty($return_to) ? '?return_to=' . urlencode((string)$return_to) : '' ?>" style="color:#f48221; font-weight:600;">Sign In</a>
            </div>
        </div>
    </div>
</section>
