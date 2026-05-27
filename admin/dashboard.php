<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

if (!is_authenticated()) {
    header('Location: login.php');
    exit;
}

$search = trim($_GET['search'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 12;
$where = '1 = 1';
$params = [];

if ($search !== '') {
    $where = '(email LIKE :search OR browser_info LIKE :search OR ip_address LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}

$totalStmt = $pdo->prepare('SELECT COUNT(*) FROM users_simulation WHERE ' . $where);
$totalStmt->execute($params);
$totalCount = (int) $totalStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalCount / $perPage));
$offset = ($page - 1) * $perPage;

$dataStmt = $pdo->prepare('SELECT * FROM users_simulation WHERE ' . $where . ' ORDER BY submission_time DESC LIMIT :limit OFFSET :offset');
foreach ($params as $key => $value) {
    $dataStmt->bindValue($key, $value, PDO::PARAM_STR);
}
$dataStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$dataStmt->execute();
$submissions = $dataStmt->fetchAll();

$stats = $pdo->query('SELECT COUNT(*) AS total, AVG(awareness_score) AS average_score FROM users_simulation')->fetch();
$recent = $pdo->query('SELECT COUNT(*) AS recent FROM users_simulation WHERE submission_time >= NOW() - INTERVAL 1 DAY')->fetch();
$browserStats = $pdo->query('SELECT browser_info, COUNT(*) AS total FROM users_simulation GROUP BY browser_info ORDER BY total DESC LIMIT 6')->fetchAll();
$scoreStats = $pdo->query('SELECT awareness_score, COUNT(*) AS total FROM users_simulation GROUP BY awareness_score ORDER BY awareness_score DESC')->fetchAll();

$browserLabels = array_column($browserStats, 'browser_info');
$browserCounts = array_column($browserStats, 'total');
$scoreLabels = array_map(fn($row) => $row['awareness_score'] . '%', $scoreStats);
$scoreCounts = array_column($scoreStats, 'total');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Awareness Simulator</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-dark text-white">
    <nav class="navbar navbar-expand-lg navbar-dark bg-black border-bottom border-secondary">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">Awareness Admin</a>
            <div class="d-flex gap-2">
                <?php if (is_admin()): ?>
                    <a href="manage_profiles.php" class="btn btn-outline-info">Manage Simulated Profiles</a>
                    <a href="users.php" class="btn btn-outline-light">Manage Admins</a>
                    <a href="audit_logs.php" class="btn btn-outline-secondary">Audit Logs</a>
                <?php endif; ?>
                <a href="../export_pdf.php" class="btn btn-outline-light">Export PDF</a>
                <a href="logout.php" class="btn btn-outline-danger">Sign Out</a>
            </div>
        </div>
    </nav>

    <main class="container py-5">
        <div class="row gy-4">
            <div class="col-12">
                <div class="dashboard-header p-4 rounded-4 bg-secondary shadow-sm">
                    <h1>Analytics Dashboard</h1>
                    <p class="text-muted mb-0">Monitor simulation submissions and view awareness analytics safely.</p>
                </div>
            </div>

            <div class="col-lg-3 col-sm-6">
                <div class="stat-card p-4 rounded-4 bg-gradient-primary shadow-sm">
                    <h5>Total Submissions</h5>
                    <p class="display-6 mb-0"><?= number_format((int) $stats['total']) ?></p>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="stat-card p-4 rounded-4 bg-gradient-secondary shadow-sm">
                    <h5>Recent 24h</h5>
                    <p class="display-6 mb-0"><?= number_format((int) $recent['recent']) ?></p>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="stat-card p-4 rounded-4 bg-gradient-success shadow-sm">
                    <h5>Average Score</h5>
                    <p class="display-6 mb-0"><?= $stats['average_score'] ? number_format((float) $stats['average_score'], 1) . '%' : '0%' ?></p>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="stat-card p-4 rounded-4 bg-gradient-warning shadow-sm">
                    <h5>Tracked Devices</h5>
                    <p class="display-6 mb-0"><?= number_format(count($browserStats)) ?></p>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="chart-panel p-4 rounded-4 bg-secondary shadow-sm">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5>Browser Distribution</h5>
                    </div>
                    <canvas id="browserChart" data-labels='<?= htmlspecialchars(json_encode($browserLabels), ENT_QUOTES, 'UTF-8') ?>' data-values='<?= htmlspecialchars(json_encode($browserCounts), ENT_QUOTES, 'UTF-8') ?>'></canvas>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="chart-panel p-4 rounded-4 bg-secondary shadow-sm">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5>Awareness Score Spread</h5>
                    </div>
                    <canvas id="scoreChart" data-labels='<?= htmlspecialchars(json_encode($scoreLabels), ENT_QUOTES, 'UTF-8') ?>' data-values='<?= htmlspecialchars(json_encode($scoreCounts), ENT_QUOTES, 'UTF-8') ?>'></canvas>
                </div>
            </div>

            <div class="col-12">
                <div class="search-panel p-4 rounded-4 bg-secondary shadow-sm">
                    <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-3">
                        <div>
                            <h5>Submission Logs</h5>
                            <p class="text-muted mb-0">Filter, view, and export training records safely.</p>
                        </div>
                        <form class="d-flex" action="dashboard.php" method="get">
                            <input name="search" class="form-control form-control-dark me-2" type="search" placeholder="Search email, device, or IP" aria-label="Search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                            <button class="btn btn-outline-light" type="submit">Search</button>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-dark table-striped align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Email</th>
                                    <th>Submission Time</th>
                                    <th>Device / Browser</th>
                                    <th>IP Address</th>
                                    <th>Score</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($submissions as $row): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($row['submission_time'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($row['browser_info'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($row['ip_address'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($row['awareness_score'], ENT_QUOTES, 'UTF-8') ?>%</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <nav class="mt-4" aria-label="Pagination">
                        <ul class="pagination pagination-dark justify-content-center mb-0">
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item<?= $i === $page ? ' active' : '' ?>">
                                    <a class="page-link" href="dashboard.php?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="../assets/js/charts.js"></script>
</body>
</html>
