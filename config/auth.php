<?php
require_once __DIR__ . '/config.php';

function current_admin_email(): ?string
{
    return $_SESSION['admin_email'] ?? null;
}

function is_authenticated(): bool
{
    return !empty($_SESSION['admin_authenticated']);
}

function is_admin(): bool
{
    if (!is_authenticated()) return false;
    if (empty($_SESSION['admin_email'])) return false;
    global $pdo;
    try {
        $stmt = $pdo->prepare('SELECT role FROM admin_users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $_SESSION['admin_email']]);
        $row = $stmt->fetch();
        return $row && ($row['role'] === 'administrator');
    } catch (Exception $e) {
        return false;
    }
}

function is_trainer(): bool
{
    if (!is_authenticated()) return false;
    if (empty($_SESSION['admin_email'])) return false;
    global $pdo;
    try {
        $stmt = $pdo->prepare('SELECT role FROM admin_users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $_SESSION['admin_email']]);
        $row = $stmt->fetch();
        return $row && ($row['role'] === 'trainer' || $row['role'] === 'administrator');
    } catch (Exception $e) {
        return false;
    }
}

function require_role_admin(): void
{
    if (!is_admin()) {
        header('HTTP/1.1 403 Forbidden');
        echo 'Forbidden: administrator access required.';
        exit;
    }
}

function password_meets_policy(string $pw): bool
{
    if (strlen($pw) < PASSWORD_MIN_LENGTH) return false;
    if (!preg_match('/[a-z]/', $pw)) return false;
    if (!preg_match('/[A-Z]/', $pw)) return false;
    if (!preg_match('/[0-9]/', $pw)) return false;
    if (!preg_match('/[\W_]/', $pw)) return false;
    return true;
}
