<?php

declare(strict_types=1);

/**
 * Smoke-check that rewrite templates mention the configured admin_path.
 *   php tools/check-admin-path-deploy.php
 *
 * Exit 0 = OK or nothing to check; exit 1 = mismatch / missing slug replacement.
 */

$root = dirname(__DIR__);
$configFile = $root . '/config/config.php';
if (!is_file($configFile)) {
    fwrite(STDERR, "Missing config/config.php\n");
    exit(1);
}

/** @var array $cfg */
$cfg = require $configFile;
$slug = strtolower(trim((string) ($cfg['admin_path'] ?? '')));
if (!preg_match('/^[a-z0-9]{24,64}$/', $slug)) {
    fwrite(STDERR, "config admin_path is missing or invalid (need 24–64 [a-z0-9]).\n");
    exit(1);
}

$fail = 0;
$files = [
    $root . '/nginx.example.conf',
    $root . '/.htaccess',
];

foreach ($files as $file) {
    if (!is_file($file)) {
        continue;
    }
    $text = (string) file_get_contents($file);
    $base = basename($file);
    if (str_contains($text, 'ADMIN_PATH_SLUG')) {
        fwrite(STDERR, "{$base}: still contains ADMIN_PATH_SLUG placeholder — replace with {$slug} on the live host copy.\n");
        $fail++;
        continue;
    }
    if (!str_contains($text, $slug)) {
        fwrite(STDERR, "{$base}: does not contain config admin_path ({$slug}).\n");
        $fail++;
    } else {
        echo "OK {$base} contains admin_path\n";
    }
}

$pin = preg_replace('/\D+/', '', (string) ($cfg['admin_entry_pin'] ?? '')) ?? '';
$hash = (string) ($cfg['admin_entry_pin_hash'] ?? '');
$pinOk = $pin !== '' && strlen($pin) >= 4 && strlen($pin) <= 12;
$hashOk = $hash !== '' && (bool) preg_match('/^\$2[ayb]\$\d{2}\$.{53}$/', $hash);
if (!$pinOk && !$hashOk) {
    fwrite(STDERR, "config needs admin_entry_pin (4–12 digits) or a valid admin_entry_pin_hash.\n");
    $fail++;
}

$cron = (string) ($cfg['cron_key'] ?? '');
if ($cron === '' || str_contains($cron, 'change-me')) {
    fwrite(STDERR, "config cron_key looks unset/placeholder.\n");
    $fail++;
}

exit($fail > 0 ? 1 : 0);
