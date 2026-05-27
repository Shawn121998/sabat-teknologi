<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

if (!csrf_validate($_POST['csrf_token'] ?? '')) {
    header('Location: index.php?error=Invalid+session+token.');
    exit;
}

$email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$password = trim($_POST['password'] ?? '');

if (!$email || $password === '') {
    header('Location: index.php?error=Please+enter+a+valid+email+and+password.');
    exit;
}

function resolveIpAddress(): string
{
    foreach (['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $key) {
        if (!empty($_SERVER[$key])) {
            $parts = explode(',', $_SERVER[$key]);
            return trim($parts[0]);
        }
    }
    return 'Unknown';
}

function resolveBrowserInfo(string $userAgent): string
{
    $browsers = ['Chrome', 'Firefox', 'Safari', 'Edge', 'Opera', 'Trident', 'SamsungBrowser'];
    foreach ($browsers as $name) {
        if (stripos($userAgent, $name) !== false) {
            return $name;
        }
    }
    return 'Unknown Browser';
}

$ipAddress = resolveIpAddress();
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
$browserInfo = resolveBrowserInfo($userAgent);
$score = random_int(55, 95);
$passwordPlaceholderHash = password_hash(PASSWORD_PROTECTED_TAG, PASSWORD_DEFAULT);

$insert = $pdo->prepare('INSERT INTO users_simulation (email, password_placeholder, browser_info, user_agent, ip_address, awareness_score) VALUES (:email, :password_placeholder, :browser_info, :user_agent, :ip_address, :awareness_score)');
$insert->execute([
    ':email' => $email,
    ':password_placeholder' => $passwordPlaceholderHash,
    ':browser_info' => $browserInfo,
    ':user_agent' => $userAgent,
    ':ip_address' => $ipAddress,
    ':awareness_score' => $score,
]);

$log = $pdo->prepare('INSERT INTO awareness_logs (email, event, detail) VALUES (:email, :event, :detail)');
$log->execute([
    ':email' => $email,
    ':event' => 'Simulation submitted',
    ':detail' => 'Safe awareness training submission recorded',
]);

$_SESSION['simulation_summary'] = [
    'email' => $email,
    'score' => $score,
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Processing Secure Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-dark text-white">
    <div class="loader-screen">
        <div class="loader-card text-center">
            <div class="spinner-border text-light" role="status"></div>
            <h2 class="mt-3">Verifying your submission</h2>
            <p class="text-muted">Safe awareness training systems do not store real passwords.</p>
        </div>
    </div>
    <script>
        setTimeout(function () {
            window.location.href = 'awareness.php';
        }, 2200);
    </script>
</body>
</html>
