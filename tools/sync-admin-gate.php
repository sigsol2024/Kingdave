<?php

declare(strict_types=1);

/**
 * Creates /{admin_path}/login.php (etc.) stubs so the obscure admin URL works
 * on any host — including nginx — without custom rewrite rules.
 *
 *   php tools/sync-admin-gate.php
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
    fwrite(STDERR, "config admin_path must be 24–64 chars [a-z0-9].\n");
    exit(1);
}

$markerFile = $root . '/.admin-gate-path';
$previous = is_file($markerFile) ? trim((string) file_get_contents($markerFile)) : '';

$scripts = [
    'index.php',
    'login.php',
    'logout.php',
    'bookings.php',
    'booking.php',
    'tickets.php',
    'settings.php',
    'gate-pin.php',
];

$stub = <<<'PHP'
<?php

declare(strict_types=1);

/**
 * Generated admin gate stub — do not edit. Recreate with:
 *   php tools/sync-admin-gate.php
 */
$_SERVER['ADMIN_GATE'] = '1';
require dirname(__DIR__) . '/admin/__SCRIPT__';
PHP;

$gateDir = $root . DIRECTORY_SEPARATOR . $slug;

if ($previous !== '' && $previous !== $slug && preg_match('/^[a-z0-9]{24,64}$/', $previous)) {
    $oldDir = $root . DIRECTORY_SEPARATOR . $previous;
    if (is_dir($oldDir)) {
        foreach ($scripts as $script) {
            $oldFile = $oldDir . DIRECTORY_SEPARATOR . $script;
            if (is_file($oldFile)) {
                unlink($oldFile);
            }
        }
        $keep = glob($oldDir . DIRECTORY_SEPARATOR . '*') ?: [];
        if (!$keep) {
            rmdir($oldDir);
            echo "Removed old gate folder: {$previous}\n";
        }
    }
}

if (!is_dir($gateDir) && !mkdir($gateDir, 0755, true)) {
    fwrite(STDERR, "Could not create {$gateDir}\n");
    exit(1);
}

foreach ($scripts as $script) {
    $code = str_replace('__SCRIPT__', $script, $stub);
    $target = $gateDir . DIRECTORY_SEPARATOR . $script;
    if (file_put_contents($target, $code) === false) {
        fwrite(STDERR, "Could not write {$target}\n");
        exit(1);
    }
}

file_put_contents($markerFile, $slug . PHP_EOL);

$ignore = $root . '/.gitignore';
$ignoreLine = '/' . $slug . '/';
if (is_file($ignore)) {
    $ignoreText = (string) file_get_contents($ignore);
    if (!str_contains($ignoreText, $ignoreLine)) {
        file_put_contents($ignore, rtrim($ignoreText) . PHP_EOL . $ignoreLine . PHP_EOL);
        echo "Added {$ignoreLine} to .gitignore\n";
    }
}

echo "Admin gate ready: /{$slug}/login.php\n";
echo "Set admin_require_obscure_path => true in config.php (already recommended).\n";
exit(0);
