<?php

function init_database(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS admin_users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(255) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role VARCHAR(64) NOT NULL DEFAULT "administrator",
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS users_simulation (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(255) NOT NULL,
            password_placeholder VARCHAR(255) NOT NULL,
            browser_info VARCHAR(255) NOT NULL,
            user_agent TEXT NOT NULL,
            ip_address VARCHAR(45) NOT NULL,
            submission_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            awareness_score TINYINT NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS awareness_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(255) NULL,
            event VARCHAR(128) NOT NULL,
            detail TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM admin_users WHERE email = :email');
    $stmt->bindValue(':email', ADMIN_DEFAULT_EMAIL, PDO::PARAM_STR);
    $stmt->execute();

    if ((int) $stmt->fetchColumn() === 0) {
        $hash = password_hash(ADMIN_DEFAULT_PASSWORD, PASSWORD_DEFAULT);
        $insert = $pdo->prepare('INSERT INTO admin_users (email, password_hash, role) VALUES (:email, :password_hash, :role)');
        $insert->execute([
            ':email' => ADMIN_DEFAULT_EMAIL,
            ':password_hash' => $hash,
            ':role' => 'administrator',
        ]);
    }

    // Table for customizable simulated profiles (safe, contains only faux data)
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS sim_profiles (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            location VARCHAR(255) NULL,
            posts TEXT NULL,
            contacts TEXT NULL,
            active TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    // Insert default sample profiles if none exist
    $cnt = (int) $pdo->query('SELECT COUNT(*) FROM sim_profiles')->fetchColumn();
    if ($cnt === 0) {
        $sample = $pdo->prepare('INSERT INTO sim_profiles (name, location, posts, contacts, active) VALUES (:name, :location, :posts, :contacts, :active)');
        $sample->execute([
            ':name' => 'Default Simulated User',
            ':location' => 'Jakarta',
            ':posts' => json_encode(['Enjoying community service today.','Join us for volunteer work this weekend.','Important: enable 2FA for your accounts.']),
            ':contacts' => json_encode(['friend1@example.com','friend2@example.com']),
            ':active' => 1,
        ]);
        $sample->execute([
            ':name' => 'Alternate Sample',
            ':location' => 'Bandung',
            ':posts' => json_encode(['Lovely day at the park.','Looking for a good mechanic.']),
            ':contacts' => json_encode(['colleague@example.com','family@example.com']),
            ':active' => 0,
        ]);
    }

    // Audit logs for admin actions (safe, records changes to simulated profiles)
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS audit_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            admin_email VARCHAR(255) NULL,
            action VARCHAR(128) NOT NULL,
            detail TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    // Password reset tokens for admin password recovery (tokens are single-use)
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS admin_password_resets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            admin_email VARCHAR(255) NOT NULL,
            token CHAR(64) NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (admin_email),
            UNIQUE (token)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
}
