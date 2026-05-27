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
// Create / Update / Delete profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        $message = 'Invalid security token.';
    } else {
        $action = $_POST['action'];
        if ($action === 'create') {
            $name = trim($_POST['name'] ?? '');
            $location = trim($_POST['location'] ?? '');
            $posts = array_values(array_filter(array_map('trim', explode("\n", $_POST['posts'] ?? ''))));
            $contacts = array_values(array_filter(array_map('trim', explode("\n", $_POST['contacts'] ?? ''))));
            if ($name !== '') {
                $stmt = $pdo->prepare('INSERT INTO sim_profiles (name, location, posts, contacts, active) VALUES (:name, :location, :posts, :contacts, 0)');
                $stmt->execute([
                    ':name' => $name,
                    ':location' => $location,
                    ':posts' => json_encode($posts),
                    ':contacts' => json_encode($contacts),
                ]);
                // audit log
                $log = $pdo->prepare('INSERT INTO audit_logs (admin_email, action, detail) VALUES (:admin, :action, :detail)');
                $log->execute([':admin' => $_SESSION['admin_email'] ?? null, ':action' => 'create_profile', ':detail' => 'Created profile: ' . $name]);
                $message = 'Profile created.';
            }
        }

        if ($action === 'update' && !empty($_POST['id'])) {
            $id = (int) $_POST['id'];
            $name = trim($_POST['name'] ?? '');
            $location = trim($_POST['location'] ?? '');
            $posts = array_values(array_filter(array_map('trim', explode("\n", $_POST['posts'] ?? ''))));
            $contacts = array_values(array_filter(array_map('trim', explode("\n", $_POST['contacts'] ?? ''))));
            if ($name !== '') {
                $stmt = $pdo->prepare('UPDATE sim_profiles SET name = :name, location = :location, posts = :posts, contacts = :contacts WHERE id = :id');
                $stmt->execute([
                    ':name' => $name,
                    ':location' => $location,
                    ':posts' => json_encode($posts),
                    ':contacts' => json_encode($contacts),
                    ':id' => $id,
                ]);
                $message = 'Profile updated.';
                $log = $pdo->prepare('INSERT INTO audit_logs (admin_email, action, detail) VALUES (:admin, :action, :detail)');
                $log->execute([':admin' => $_SESSION['admin_email'] ?? null, ':action' => 'update_profile', ':detail' => 'Updated profile id: ' . $id]);
            }
        }

        if ($action === 'set_active' && !empty($_POST['id'])) {
            $pdo->prepare('UPDATE sim_profiles SET active = 0')->execute();
            $stmt = $pdo->prepare('UPDATE sim_profiles SET active = 1 WHERE id = :id');
            $stmt->execute([':id' => (int) $_POST['id']]);
            $message = 'Active profile updated.';
            $log = $pdo->prepare('INSERT INTO audit_logs (admin_email, action, detail) VALUES (:admin, :action, :detail)');
            $log->execute([':admin' => $_SESSION['admin_email'] ?? null, ':action' => 'set_active', ':detail' => 'Set active id: ' . (int) $_POST['id']]);
        }

        if ($action === 'delete' && !empty($_POST['id'])) {
            $stmt = $pdo->prepare('DELETE FROM sim_profiles WHERE id = :id');
            $stmt->execute([':id' => (int) $_POST['id']]);
            $message = 'Profile deleted.';
            $log = $pdo->prepare('INSERT INTO audit_logs (admin_email, action, detail) VALUES (:admin, :action, :detail)');
            $log->execute([':admin' => $_SESSION['admin_email'] ?? null, ':action' => 'delete_profile', ':detail' => 'Deleted id: ' . (int) $_POST['id']]);
        }
    }
}

// Export CSV handler
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="sim_profiles.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['id','name','location','posts','contacts','active','created_at']);
    $stmt = $pdo->query('SELECT * FROM sim_profiles ORDER BY id ASC');
    while ($row = $stmt->fetch()) {
        fputcsv($out, [$row['id'],$row['name'],$row['location'],$row['posts'],$row['contacts'],$row['active'],$row['created_at']]);
    }
    fclose($out);
    exit;
}

// Import CSV handler (simple, expects header row matching export)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import') {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        $message = 'Invalid security token for import.';
    } elseif (!empty($_FILES['import_file']['tmp_name'])) {
        $tmp = $_FILES['import_file']['tmp_name'];
        if (($h = fopen($tmp, 'r')) !== false) {
            $header = fgetcsv($h);
            $count = 0;
            while (($data = fgetcsv($h)) !== false) {
                $row = array_combine($header, $data);
                $stmt = $pdo->prepare('INSERT INTO sim_profiles (name, location, posts, contacts, active) VALUES (:name, :location, :posts, :contacts, :active)');
                $stmt->execute([
                    ':name' => $row['name'] ?? 'Imported',
                    ':location' => $row['location'] ?? null,
                    ':posts' => $row['posts'] ?? '[]',
                    ':contacts' => $row['contacts'] ?? '[]',
                    ':active' => isset($row['active']) ? (int)$row['active'] : 0,
                ]);
                $count++;
            }
            fclose($h);
            $message = 'Imported ' . $count . ' profiles.';
            $log = $pdo->prepare('INSERT INTO audit_logs (admin_email, action, detail) VALUES (:admin, :action, :detail)');
            $log->execute([':admin' => $_SESSION['admin_email'] ?? null, ':action' => 'import_profiles', ':detail' => 'Imported ' . $count . ' profiles via CSV']);
        }
    }
}

$profiles = $pdo->query('SELECT * FROM sim_profiles ORDER BY created_at DESC')->fetchAll();

function esc($s){return htmlspecialchars($s,ENT_QUOTES,'UTF-8');}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Manage Simulated Profiles</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-dark text-white">
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Simulated Profiles</h1>
        <div class="d-flex gap-2">
            <form method="get" style="display:inline-block;">
                <button name="export" value="csv" class="btn btn-outline-light">Export CSV</button>
            </form>
            <form method="post" enctype="multipart/form-data" style="display:inline-block;">
                <?= csrf_input_field() ?>
                <input type="hidden" name="action" value="import">
                <input type="file" name="import_file" accept=".csv" style="display:inline-block;">
                <button class="btn btn-outline-info" type="submit">Import CSV</button>
            </form>
            <a href="dashboard.php" class="btn btn-outline-light">Back to Dashboard</a>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-info"><?= esc($message) ?></div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-6">
            <div class="card bg-secondary mb-3">
                <div class="card-body">
                    <?php
                    $editing = null;
                    if (!empty($_GET['edit'])) {
                        $id = (int) $_GET['edit'];
                        $editing = $pdo->prepare('SELECT * FROM sim_profiles WHERE id = :id');
                        $editing->execute([':id' => $id]);
                        $editing = $editing->fetch();
                    }
                    ?>

                    <?php if ($editing): ?>
                        <h5>Edit Profile</h5>
                        <form method="post">
                            <?= csrf_input_field() ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id" value="<?= (int)$editing['id'] ?>">
                            <div class="mb-2">
                                <label class="form-label">Name</label>
                                <input name="name" class="form-control" required value="<?= esc($editing['name']) ?>">
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Location</label>
                                <input name="location" class="form-control" value="<?= esc($editing['location']) ?>">
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Posts (one per line)</label>
                                <textarea name="posts" class="form-control" rows="4"><?php
                                    echo esc(implode("\n", json_decode($editing['posts'] ?: '[]', true) ?: []));
                                ?></textarea>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Contacts (one per line)</label>
                                <textarea name="contacts" class="form-control" rows="3"><?php
                                    echo esc(implode("\n", json_decode($editing['contacts'] ?: '[]', true) ?: []));
                                ?></textarea>
                            </div>
                            <button class="btn btn-primary" type="submit">Update</button>
                            <a href="manage_profiles.php" class="btn btn-link text-muted">Cancel</a>
                        </form>
                    <?php else: ?>
                        <h5>Create New Profile</h5>
                        <form method="post">
                            <?= csrf_input_field() ?>
                            <input type="hidden" name="action" value="create">
                            <div class="mb-2">
                                <label class="form-label">Name</label>
                                <input name="name" class="form-control" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Location</label>
                                <input name="location" class="form-control">
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Posts (one per line)</label>
                                <textarea name="posts" class="form-control" rows="4"></textarea>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Contacts (one per line)</label>
                                <textarea name="contacts" class="form-control" rows="3"></textarea>
                            </div>
                            <button class="btn btn-primary" type="submit">Create</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card bg-secondary mb-3">
                <div class="card-body">
                    <h5>Existing Profiles</h5>
                    <?php if (empty($profiles)): ?>
                        <p class="text-muted">No profiles found.</p>
                    <?php else: ?>
                        <div class="list-group">
                            <?php foreach ($profiles as $p): ?>
                                <div class="list-group-item bg-black text-white d-flex justify-content-between align-items-start">
                                    <div>
                                        <strong><?= esc($p['name']) ?></strong>
                                        <div class="small text-muted"><?= esc($p['location']) ?> · Created: <?= esc($p['created_at']) ?></div>
                                    </div>
                                    <div class="btn-group">
                                        <?php if ($p['active']): ?>
                                            <span class="badge bg-success align-self-center me-2">Active</span>
                                        <?php else: ?>
                                            <form method="post" style="display:inline-block;">
                                                <?= csrf_input_field() ?>
                                                <input type="hidden" name="action" value="set_active">
                                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                                <button class="btn btn-sm btn-outline-light">Set Active</button>
                                            </form>
                                        <?php endif; ?>

                                        <a href="manage_profiles.php?edit=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-warning">Edit</a>

                                        <form method="post" style="display:inline-block; margin-left:6px;">
                                            <?= csrf_input_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                            <button class="btn btn-sm btn-danger" onclick="return confirm('Delete this profile?')">Delete</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
