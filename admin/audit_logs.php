<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

if (!is_authenticated()) {
    header('Location: login.php');
    exit;
}
require_role_admin();

$search = trim($_GET['search'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;
$where = '1 = 1';
$params = [];

if ($search !== '') {
    $where = '(admin_email LIKE :search OR action LIKE :search OR detail LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}

$totalStmt = $pdo->prepare('SELECT COUNT(*) FROM audit_logs WHERE ' . $where);
$totalStmt->execute($params);
$totalCount = (int) $totalStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalCount / $perPage));
$offset = ($page - 1) * $perPage;

$dataStmt = $pdo->prepare('SELECT * FROM audit_logs WHERE ' . $where . ' ORDER BY created_at DESC LIMIT :limit OFFSET :offset');
foreach ($params as $key => $value) {
    $dataStmt->bindValue($key, $value, PDO::PARAM_STR);
}
$dataStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$dataStmt->execute();
$logs = $dataStmt->fetchAll();

// Export CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="audit_logs.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['id','admin_email','action','detail','created_at']);
    $stmt = $pdo->query('SELECT * FROM audit_logs ORDER BY id ASC');
    while ($row = $stmt->fetch()) {
        fputcsv($out, [$row['id'],$row['admin_email'],$row['action'],$row['detail'],$row['created_at']]);
    }
    fclose($out);
    exit;
}

function esc($s){return htmlspecialchars($s,ENT_QUOTES,'UTF-8');}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Audit Logs</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-dark text-white">
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Audit Logs</h1>
        <div class="d-flex gap-2">
            <form method="get" style="display:inline-block;">
                <button name="export" value="csv" class="btn btn-outline-light">Export CSV</button>
            </form>
            <a href="dashboard.php" class="btn btn-outline-light">Back to Dashboard</a>
        </div>
    </div>

    <form class="mb-3" method="get">
        <div class="input-group">
            <input name="search" value="<?= esc($search) ?>" class="form-control form-control-dark" placeholder="Search admin, action, detail">
            <button class="btn btn-outline-light" type="submit">Search</button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-dark table-striped align-middle mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Admin</th>
                    <th>Action</th>
                    <th>Detail</th>
                    <th>Time</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $r): ?>
                    <tr>
                        <td><?= (int)$r['id'] ?></td>
                        <td><?= esc($r['admin_email']) ?></td>
                        <td><?= esc($r['action']) ?></td>
                        <td><?= esc($r['detail']) ?></td>
                        <td><?= esc($r['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <nav class="mt-4" aria-label="Pagination">
        <ul class="pagination pagination-dark justify-content-center mb-0">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item<?= $i === $page ? ' active' : '' ?>">
                    <a class="page-link" href="audit_logs.php?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>

</div>
</body>
</html>
