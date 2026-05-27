<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/csrf.php';

$error = filter_input(INPUT_GET, 'error', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Portal | Cyber Awareness Simulation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-dark text-white">
    <div class="page-container">
        <div class="hero-panel">
            <div class="hero-copy">
                <span class="eyebrow">Training Portal</span>
                <h1>Secure Access Simulation</h1>
                <p>Practice safe cybersecurity habits in a realistic login environment and learn how phishing works.</p>
            </div>
            <div class="login-card shadow-lg">
                <div class="login-card-header">
                    <h2>Employee Sign In</h2>
                    <p>Use a safe simulation account for awareness training.</p>
                </div>
                <?php if ($error): ?>
                    <div class="alert alert-warning" role="alert"><?= $error ?></div>
                <?php endif; ?>
                <form id="simulationForm" action="process.php" method="post" autocomplete="off">
                    <?= csrf_input_field() ?>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email address</label>
                        <input type="email" class="form-control form-control-lg" id="email" name="email" placeholder="you@company.com" required>
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group input-group-lg">
                            <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg w-100">Sign In</button>
                </form>
                <div class="login-footer mt-4">
                    <small class="text-muted">This portal is a safe phishing awareness simulation. No real credentials are stored.</small>
                </div>
            </div>
        </div>
    </div>

    <div id="loaderOverlay" class="loader-overlay d-none">
        <div class="loader-card text-center">
            <div class="spinner-border text-light" role="status"></div>
            <p class="mt-3">Validating secure access... please wait.</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/app.js"></script>
</body>
</html>
