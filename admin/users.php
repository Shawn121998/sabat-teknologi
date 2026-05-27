<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../config/auth.php';

if (!is_authenticated()) {
    header('Location: login.php');
    exit;
}
require_role_admin();

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        $message = 'Invalid security token.';
    } else {
        $action = $_POST['action'];
        if ($action === 'create') {
            $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
            $password = trim($_POST['password'] ?? '');
            $role = trim($_POST['role'] ?? 'administrator');
            if ($email && $password !== '') {
                if (!password_meets_policy($password)) {
                    $message = 'Password does not meet policy: min ' . PASSWORD_MIN_LENGTH . ' chars, include upper, lower, digit, and symbol.';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare('INSERT INTO admin_users (email, password_hash, role) VALUES (:email, :hash, :role)');
                    try {
                        $stmt->execute([':email' => $email, ':hash' => $hash, ':role' => $role]);
                        $message = 'Admin created.';
                        $pdo->prepare('INSERT INTO audit_logs (admin_email, action, detail) VALUES (:admin, :action, :detail)')->execute([':admin' => $_SESSION['admin_email'] ?? null, ':action' => 'create_admin', ':detail' => $email]);
                    } catch (PDOException $e) {
                        $message = 'Unable to create admin (maybe exists).';
                    }
                }
            }
        }

        if ($action === 'change_role' && !empty($_POST['id'])) {
            $id = (int) $_POST['id'];
            $role = trim($_POST['role'] ?? 'administrator');
            $stmt = $pdo->prepare('UPDATE admin_users SET role = :role WHERE id = :id');
            $stmt->execute([':role' => $role, ':id' => $id]);
            $message = 'Role updated.';
            $pdo->prepare('INSERT INTO audit_logs (admin_email, action, detail) VALUES (:admin, :action, :detail)')->execute([':admin' => $_SESSION['admin_email'] ?? null, ':action' => 'change_admin_role', ':detail' => 'id:' . $id]);
        }

        if ($action === 'reset_password' && !empty($_POST['id'])) {
            $id = (int) $_POST['id'];
            $newpass = trim($_POST['new_password'] ?? '');
            if ($newpass !== '') {
                if (!password_meets_policy($newpass)) {
                    $message = 'Password does not meet policy.';
                } else {
                    $hash = password_hash($newpass, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare('UPDATE admin_users SET password_hash = :hash WHERE id = :id');
                    $stmt->execute([':hash' => $hash, ':id' => $id]);
                    $message = 'Password reset.';
                    $pdo->prepare('INSERT INTO audit_logs (admin_email, action, detail) VALUES (:admin, :action, :detail)')->execute([':admin' => $_SESSION['admin_email'] ?? null, ':action' => 'admin_reset_password', ':detail' => 'id:' . $id]);
                }
            }
        }
    }
}

$admins = $pdo->query('SELECT id, email, role, created_at FROM admin_users ORDER BY id ASC')->fetchAll();
function esc($s){return htmlspecialchars($s,ENT_QUOTES,'UTF-8');}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Manage Admins</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-dark text-white">
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Administrator Accounts</h1>
        <a href="dashboard.php" class="btn btn-outline-light">Back to Dashboard</a>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-info"><?= esc($message) ?></div>
    <?php endif; ?>

    <div class="card bg-secondary mb-3 p-3">
        <h5>Create Admin</h5>
        <form method="post" class="row g-2 align-items-end">
            <?= csrf_input_field() ?>
            <input type="hidden" name="action" value="create">
            <div class="col-md-4">
                <label class="form-label">Email</label>
                <input name="email" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">Role</label>
                <select name="role" class="form-select">
                    <option value="administrator">Administrator</option>
                    <option value="trainer">Trainer</option>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary w-100" type="submit">Create</button>
            </div>
        </form>
    </div>

    <div class="card bg-secondary p-3">
        <h5>Existing Admins</h5>
        <div class="table-responsive">
            <table class="table table-dark table-striped align-middle mb-0">
                <thead>
                    <tr><th>Email</th><th>Role</th><th>Created</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($admins as $a): ?>
                        <tr>
                            <td><?= esc($a['email']) ?></td>
                            <td><?= esc($a['role']) ?></td>
                            <td><?= esc($a['created_at']) ?></td>
                            <td>
                                <form method="post" style="display:inline-block;">
                                    <?= csrf_input_field() ?>
                                    <input type="hidden" name="action" value="change_role">
                                    <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                    <select name="role" class="form-select form-select-sm d-inline-block" style="width:auto;">
                                        <option value="administrator"<?= $a['role']==='administrator' ? ' selected' : '' ?>>Administrator</option>
                                        <option value="trainer"<?= $a['role']==='trainer' ? ' selected' : '' ?>>Trainer</option>
                                    </select>
                                    <button class="btn btn-sm btn-outline-light">Save</button>
                                </form>

                                <form method="post" style="display:inline-block; margin-left:6px;">
                                    <?= csrf_input_field() ?>
                                    <input type="hidden" name="action" value="reset_password">
                                    <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                    <input type="password" name="new_password" placeholder="New password" class="form-control form-control-sm d-inline-block" style="width:160px; display:inline-block;">
                                    <button class="btn btn-sm btn-warning">Reset</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</div>
<script src="../assets/js/password_policy.js"></script>
</body>
</html>
