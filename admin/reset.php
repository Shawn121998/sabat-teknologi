<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../config/auth.php';

$message = '';
$token = $_GET['token'] ?? $_POST['token'] ?? null;
if (!$token) {
    header('Location: login.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM admin_password_resets WHERE token = :token LIMIT 1');
$stmt->execute([':token' => $token]);
$row = $stmt->fetch();
if (!$row || strtotime($row['expires_at']) < time()) {
    $message = 'Invalid or expired token.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password']) && $row) {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        $message = 'Invalid token.';
    } else {
        $password = trim($_POST['password']);
        if ($password !== '') {
            if (!password_meets_policy($password)) {
                $message = 'Password does not meet the required policy: min ' . PASSWORD_MIN_LENGTH . ' chars, include upper, lower, digit, and symbol.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $u = $pdo->prepare('UPDATE admin_users SET password_hash = :hash WHERE email = :email');
                $u->execute([':hash' => $hash, ':email' => $row['admin_email']]);
                $pdo->prepare('DELETE FROM admin_password_resets WHERE id = :id')->execute([':id' => $row['id']]);
                $pdo->prepare('INSERT INTO audit_logs (admin_email, action, detail) VALUES (:admin, :action, :detail)')->execute([':admin' => $row['admin_email'], ':action' => 'password_reset_complete', ':detail' => 'Password reset via token']);
                $message = 'Password updated. You may now <a href="login.php">login</a>.';
            }
        }
    }
}

function esc($s){return htmlspecialchars($s,ENT_QUOTES,'UTF-8');}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Reset Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-dark text-white">
<div class="container py-5">
    <div class="col-md-6 mx-auto">
        <h3>Reset Password</h3>
        <?php if ($message): ?>
            <div class="alert alert-info"><?= $message ?></div>
        <?php endif; ?>
        <?php if ($row && strtotime($row['expires_at']) >= time()): ?>
            <form method="post">
                <?= csrf_input_field() ?>
                <input type="hidden" name="token" value="<?= esc($token) ?>">
                <div class="mb-3">
                    <label class="form-label">New Password</label>
                    <input name="password" type="password" class="form-control" required>
                </div>
                <button class="btn btn-primary">Set Password</button>
            </form>
        <?php endif; ?>
    </div>
</div>
</div>
<script src="../assets/js/password_policy.js"></script>
</body>
</html>
