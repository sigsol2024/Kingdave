<?php

declare(strict_types=1);

/**
 * PHP built-in server router:
 *   php -S 127.0.0.1:8080 router.php
 *
 * Mirrors nginx obscure-admin rewrite for local development.
 */

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($uri) ? $uri : '/';

$configFile = __DIR__ . '/config/config.php';
$adminPath = '';
if (is_file($configFile)) {
    /** @var array $cfg */
    $cfg = require $configFile;
    $adminPath = strtolower(trim((string) ($cfg['admin_path'] ?? '')));
}

$adminEntryScripts = [
    'index.php',
    'login.php',
    'logout.php',
    'bookings.php',
    'booking.php',
    'tickets.php',
    'gate-pin.php',
];

// Deny direct admin PHP (static css/js still served as files below).
if (preg_match('#^/admin(?:/.*)?\.php$#', $path) || $path === '/admin' || $path === '/admin/') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not Found';
    return true;
}

if ($adminPath !== '' && preg_match('/^[a-z0-9]{24,64}$/', $adminPath)) {
    $prefix = '/' . $adminPath;
    if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
        $rest = trim(substr($path, strlen($prefix)), '/');
        if ($rest === '') {
            $rest = 'index.php';
        }
        if (!preg_match('/^[A-Za-z0-9._-]+$/', $rest) || !in_array(strtolower($rest), $adminEntryScripts, true)) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Not Found';
            return true;
        }
        $target = __DIR__ . DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR . $rest;
        $adminRoot = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'admin');
        $realTarget = is_file($target) ? realpath($target) : false;
        if (
            $adminRoot !== false
            && $realTarget !== false
            && str_starts_with($realTarget, $adminRoot . DIRECTORY_SEPARATOR)
        ) {
            $_SERVER['SCRIPT_FILENAME'] = $realTarget;
            $_SERVER['ADMIN_GATE'] = '1';
            require $realTarget;
            return true;
        }
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Not Found';
        return true;
    }
}

$file = __DIR__ . $path;
if ($path !== '/' && is_file($file)) {
    return false; // let the built-in server serve the file
}

if (str_ends_with($path, '.php') && is_file($file)) {
    require $file;
    return true;
}

if ($path === '/' || $path === '') {
    require __DIR__ . '/index.php';
    return true;
}

http_response_code(404);
echo 'Not Found';
return true;
