<?php
declare(strict_types=1);
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_samesite', 'Lax');

session_start();

const DB_HOST = '127.0.0.1';
const DB_NAME = 'phish_awareness';
const DB_USER = 'root';
const DB_PASS = '';
const ADMIN_DEFAULT_EMAIL = 'admin@example.com';
const ADMIN_DEFAULT_PASSWORD = 'AdminPass2026!';
const PASSWORD_PROTECTED_TAG = '[PROTECTED]';
const PROJECT_NAME = 'Cybersecurity Awareness Simulator';
const PROJECT_DESCRIPTION = 'A safe phishing awareness training simulation for learning how to recognize scams.';
// Additional security settings
const ENABLE_EMAIL = false; // Set true and configure mail on production if desired
const RESET_MAX_REQUESTS_PER_HOUR = 3;
const PASSWORD_MIN_LENGTH = 10;
