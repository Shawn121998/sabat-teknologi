<?php
require_once __DIR__ . '/config/db.php';
$summary = $_SESSION['simulation_summary'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phishing Awareness Training</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-dark text-white">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-xl-10">
                <div class="awareness-panel shadow-lg">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h1>Phishing Awareness</h1>
                            <p class="lead text-muted">Thank you for participating in this secure training exercise.</p>
                        </div>
                        <a href="index.php" class="btn btn-outline-light">Return to Simulation</a>
                    </div>

                    <?php if ($summary): ?>
                        <div class="alert alert-success">
                            <strong>Simulation complete.</strong> Your submission was recorded safely. Awareness score: <span class="fw-bold"><?= htmlspecialchars($summary['score'], ENT_QUOTES, 'UTF-8') ?></span>.
                        </div>
                    <?php endif; ?>

                    <div class="row gy-4">
                        <div class="col-lg-6">
                            <div class="info-card bg-secondary p-4 rounded-4">
                                <h3>What is Phishing?</h3>
                                <p>Phishing is a social engineering attack where malicious actors try to trick users into sharing sensitive information or clicking unsafe links.</p>
                                <ul>
                                    <li>Emails or messages appear legitimate.</li>
                                    <li>Attackers impersonate trusted sources.</li>
                                    <li>Links often lead to fake login pages.</li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="info-card bg-secondary p-4 rounded-4">
                                <h3>How Phishing Works</h3>
                                <p>Attackers use urgency, requests for credentials, and fake branding to lure users into unsafe actions.</p>
                                <ol>
                                    <li>Receive a suspicious message.</li>
                                    <li>Follow a link to a spoofed website.</li>
                                    <li>Enter information and expose credentials.</li>
                                </ol>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="info-card bg-secondary p-4 rounded-4">
                                <h3>Spot Suspicious Links</h3>
                                <p>Always examine the URL and sender carefully before clicking.</p>
                                <ul>
                                    <li>Hover before clicking.</li>
                                    <li>Check for mismatched domains.</li>
                                    <li>Look for misspellings and unusual structures.</li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="info-card bg-secondary p-4 rounded-4">
                                <h3>Best Security Practices</h3>
                                <ul>
                                    <li>Enable multi-factor authentication.</li>
                                    <li>Do not reuse passwords for personal and work accounts.</li>
                                    <li>Verify unexpected requests with the sender through another channel.</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 text-center">
                        <p class="text-muted">This training environment is designed to help you practice safe habits. Always treat unexpected requests with caution.</p>
                        <div class="d-flex justify-content-center gap-3">
                            <a href="simulated_leak.php" class="btn btn-outline-danger">Lihat Contoh Data Terpapar (Simulasi)</a>
                            <a href="admin/login.php" class="btn btn-outline-primary">Admin Dashboard</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
