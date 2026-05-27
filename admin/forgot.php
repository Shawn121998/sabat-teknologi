<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../config/config.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        $message = 'Invalid token.';
    } else {
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
        if ($email) {
            $stmt = $pdo->prepare('SELECT id FROM admin_users WHERE email = :email');
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();
            // Rate limiting: max RESET_MAX_REQUESTS_PER_HOUR per email
            $rateStmt = $pdo->prepare('SELECT COUNT(*) FROM admin_password_resets WHERE admin_email = :email AND created_at >= NOW() - INTERVAL 1 HOUR');
            $rateStmt->execute([':email' => $email]);
            $recent = (int) $rateStmt->fetchColumn();
            if ($recent >= RESET_MAX_REQUESTS_PER_HOUR) {
                $message = 'Too many reset requests for this email. Try again later.';
            } else {
                if ($user) {
                    $token = bin2hex(random_bytes(32));
                    $expires = date('Y-m-d H:i:s', time() + 3600);
                    $ins = $pdo->prepare('INSERT INTO admin_password_resets (admin_email, token, expires_at) VALUES (:email, :token, :expires)');
                    $ins->execute([':email' => $email, ':token' => $token, ':expires' => $expires]);
                    $resetLink = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['REQUEST_URI']), '\\/') . '/reset.php?token=' . $token;
                    // Optionally send email in production
                    if (defined('ENABLE_EMAIL') && ENABLE_EMAIL) {
                        @mail($email, 'Password reset', "Use this link to reset: {$resetLink}");
                        $message = 'If that email exists, a reset link has been sent.';
                    } else {
                        $message = 'A reset link was generated. (Local env - displayed here):<br><code>' . htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8') . '</code>';
                    }
                    $pdo->prepare('INSERT INTO audit_logs (admin_email, action, detail) VALUES (:admin, :action, :detail)')->execute([':admin' => $email, ':action' => 'request_password_reset', ':detail' => 'Requested password reset']);
                } else {
                    // Do not reveal existence
                    $message = 'If that email exists, a reset link will be sent.';
                }
            }
        }
    }
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Forgot Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-dark text-white">
<div class="container py-5">
    <div class="col-md-6 mx-auto">
        <h3>Forgot Password</h3>
        <?php if ($message): ?>
            <div class="alert alert-info"><?php echo $message; ?></div>
        <?php endif; ?>
        <form method="post">
            <?= csrf_input_field() ?>
            <div class="mb-3">
                <label class="form-label">Admin Email</label>
                <input name="email" type="email" class="form-control" required>
            </div>
            <button class="btn btn-primary">Request Reset</button>
        </form>
        <p class="mt-3"><a href="login.php" class="text-muted">Back to login</a></p>
    </div>
</div>
</body>
</html>
