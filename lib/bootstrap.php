<?php

declare(strict_types=1);

// Harden session cookies before session_start().
$secureCookie = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
    || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secureCookie,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$configPath = dirname(__DIR__) . '/config/config.php';
if (!is_file($configPath)) {
    http_response_code(500);
    echo 'Missing config/config.php. Copy config/config.example.php and fill in your settings.';
    exit;
}

/** @var array $CONFIG */
$CONFIG = require $configPath;

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/admin-gate.php';
require_once __DIR__ . '/database-auto-migrate.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/tickets.php';
require_once __DIR__ . '/bookings.php';
require_once __DIR__ . '/bachs.php';
require_once __DIR__ . '/qr.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/settings.php';

date_default_timezone_set('Africa/Lagos');

// Prevent browsers/CDNs from caching HTML with stale asset ?v= tokens.
send_no_cache_headers();

// Block direct /admin/*.php; require /{admin_path}/...
enforce_admin_entry_path();

// Keep schema current for public booking/gate pages too (not only admin).
// Idempotent + locked; admin flash still reads the same request result.
run_admin_database_auto_migrations();
