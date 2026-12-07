<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Certificate of Completion — Spider Technologies</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700;800&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/lms.css?v=<?= filemtime(ROOT_PATH . '/css/lms.css') ?>">
</head>
<body style="background:#f1f5f9; padding:36px 16px; font-family:'Open Sans',sans-serif;">
    <div class="container">
        <div class="text-center mb-4 no-print d-flex justify-content-center gap-2">
            <button type="button" onclick="window.print()" class="lms-btn-primary">Print / Save as PDF</button>
            <a href="<?= BASE_URL ?>/student/dashboard" class="lms-btn-outline">Back to Dashboard</a>
        </div>

        <div class="lms-cert-frame">
            <img src="<?= BASE_URL ?>/images/spider-tech.png" alt="Spider Technologies" style="height:46px; margin-bottom:18px;">
            <div style="font-family:'Poppins',sans-serif; font-size:0.82rem; font-weight:700; letter-spacing:3px; text-transform:uppercase; color:#f48221;">
                Spider Technologies Learning Platform
            </div>
            <h1 style="font-family:'Poppins',sans-serif; font-weight:800; font-size:2.2rem; color:#110f0d; margin:12px 0 8px;">
                Certificate of Completion
            </h1>
            <p style="color:#64748b; font-size:0.98rem; margin-bottom:24px;">This certifies that</p>

            <div style="font-family:'Poppins',sans-serif; font-weight:700; font-size:1.95rem; color:#0f172a; border-bottom:2px solid #f48221; display:inline-block; padding:0 28px 8px; margin-bottom:22px;">
                <?= htmlspecialchars((string)$certificate['learner_name']) ?>
            </div>

            <p style="color:#475569; font-size:1rem; max-width:600px; margin:0 auto 14px;">
                has successfully completed all required curriculum modules and assessments for the programme:
            </p>

            <h2 style="font-family:'Poppins',sans-serif; font-weight:700; font-size:1.5rem; color:#110f0d; margin-bottom:28px;">
                <?= htmlspecialchars((string)$certificate['course_title']) ?>
            </h2>

            <div class="row justify-content-center mt-4 pt-3 border-top" style="font-size:0.86rem; color:#475569;">
                <div class="col-md-4 mb-2">
                    <div class="text-muted text-uppercase" style="font-size:0.7rem; letter-spacing:1px;">Issued Date</div>
                    <strong class="text-dark"><?= date('F j, Y', strtotime((string)$certificate['issued_at'])) ?></strong>
                </div>
                <div class="col-md-4 mb-2">
                    <div class="text-muted text-uppercase" style="font-size:0.7rem; letter-spacing:1px;">Verification Code</div>
                    <strong class="text-dark"><?= htmlspecialchars((string)$certificate['certificate_code']) ?></strong>
                </div>
                <div class="col-md-4 mb-2">
                    <div class="text-muted text-uppercase" style="font-size:0.7rem; letter-spacing:1px;">Issuer</div>
                    <strong class="text-dark">Spider Technologies Limited</strong>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
