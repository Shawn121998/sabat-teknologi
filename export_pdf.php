<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/lib/SimplePDF.php';

if (empty($_SESSION['admin_authenticated']) || !$_SESSION['admin_authenticated']) {
    header('Location: admin/login.php');
    exit;
}

$stmt = $pdo->query('SELECT email, submission_time, browser_info, ip_address, awareness_score FROM users_simulation ORDER BY submission_time DESC LIMIT 200');
$records = $stmt->fetchAll();

$pdf = new SimplePDF();
$pdf->addPage();
$pdf->setFont('Helvetica', '', 16);
$pdf->cell(0, 18, 'Cyber Awareness Simulation Report', 0, 1);
$pdf->ln(4);
$pdf->setFont('Helvetica', '', 11);
$pdf->cell(0, 14, 'Generated report of training submissions for awareness analytics.', 0, 1);
$pdf->ln(8);

foreach ($records as $row) {
    $pdf->setFont('Helvetica', '', 10);
    $pdf->cell(0, 12, 'Email: ' . $row['email'], 0, 1);
    $pdf->cell(0, 12, 'Time: ' . $row['submission_time'], 0, 1);
    $pdf->cell(0, 12, 'Browser: ' . $row['browser_info'], 0, 1);
    $pdf->cell(0, 12, 'IP: ' . $row['ip_address'], 0, 1);
    $pdf->cell(0, 12, 'Awareness Score: ' . $row['awareness_score'] . '%', 0, 1);
    $pdf->ln(6);
}

$pdf->output('awareness-report.pdf');
