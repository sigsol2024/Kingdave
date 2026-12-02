<?php

declare(strict_types=1);

const ADMIN_ENTRY_PIN_TTL_SECONDS = 1800; // 30 minutes
const ADMIN_ENTRY_PIN_MAX_ATTEMPTS = 8;
const ADMIN_ENTRY_PIN_WINDOW_SECONDS = 900; // 15 minutes
const ADMIN_LOGIN_MAX_ATTEMPTS = 10;
const ADMIN_LOGIN_WINDOW_SECONDS = 900;

/** Allowed admin front-controller scripts (not partials like _layout.php). */
const ADMIN_ENTRY_SCRIPTS = [
    'index.php',
    'login.php',
    'logout.php',
    'bookings.php',
    'booking.php',
    'tickets.php',
    'settings.php',
    'gate-pin.php',
];

/**
 * Configured obscure admin URL segment (24–64 lowercase alphanumeric).
 */
function admin_path_slug(): string
{
    return strtolower(trim((string) config('admin_path', '')));
}

function admin_path_is_valid(?string $slug = null): bool
{
    $slug = $slug ?? admin_path_slug();
    return (bool) preg_match('/^[a-z0-9]{24,64}$/', $slug);
}

function admin_entry_script_allowed(string $basename): bool
{
    $basename = strtolower(basename($basename));
    return in_array($basename, ADMIN_ENTRY_SCRIPTS, true);
}

/**
 * Public URL into the admin UI via the secret path (never expose via public pages).
 * Accepts "login.php", "booking.php?id=1", or legacy "admin/login.php".
 */
function admin_require_obscure_path(): bool
{
    return (bool) config('admin_require_obscure_path', false);
}

function admin_url(string $path = 'index.php'): string
{
    $path = ltrim($path, '/');
    if (str_starts_with($path, 'admin/')) {
        $path = substr($path, strlen('admin/'));
    }

    // Until server rewrite is live, use normal /admin/... URLs (PIN still required).
    if (!admin_require_obscure_path()) {
        return app_url('admin/' . $path);
    }

    $slug = admin_path_slug();
    if (!admin_path_is_valid($slug)) {
        return app_url('404');
    }
    return app_url($slug . '/' . $path);
}

/**
 * Candidate URL paths for the browser request.
 * After Apache internal rewrite, REQUEST_URI can become /admin/... while the
 * original secret path still appears in REDIRECT_* / UNENCODED_URL.
 * Never trust client-controlled HTTP_* headers (X-Original-URI, etc.).
 *
 * @return list<string>
 */
function admin_request_path_candidates(): array
{
    $keys = [
        'REQUEST_URI',
        'REDIRECT_URL',
        'REDIRECT_URI',
        'UNENCODED_URL',
    ];
    $paths = [];
    foreach ($keys as $key) {
        $raw = (string) ($_SERVER[$key] ?? '');
        if ($raw === '') {
            continue;
        }
        $path = parse_url($raw, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            $path = explode('?', $raw, 2)[0];
        }
        if ($path !== '') {
            $paths[] = $path;
        }
    }
    return array_values(array_unique($paths));
}

function admin_request_path(): string
{
    $candidates = admin_request_path_candidates();
    return $candidates[0] ?? '';
}

/**
 * Server-set rewrite marker (nginx fastcgi_param / Apache [E=ADMIN_GATE:1]).
 */
function admin_gate_env_ok(): bool
{
    foreach (['ADMIN_GATE', 'REDIRECT_ADMIN_GATE'] as $key) {
        $v = (string) ($_SERVER[$key] ?? '');
        if ($v === '1' || strtolower($v) === 'true' || strtolower($v) === 'on') {
            return true;
        }
    }
    return false;
}

/**
 * True when the browser URL is under /{admin_path}/...
 * or the rewrite layer explicitly marked ADMIN_GATE.
 */
function admin_request_uses_secret_path(): bool
{
    if (admin_gate_env_ok()) {
        return true;
    }

    $slug = admin_path_slug();
    if (!admin_path_is_valid($slug)) {
        return false;
    }
    $pattern = '#^/' . preg_quote($slug, '#') . '(?:/|$)#';
    foreach (admin_request_path_candidates() as $path) {
        if (preg_match($pattern, $path)) {
            return true;
        }
    }
    return false;
}

function is_admin_php_script(): bool
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $adminDir = str_replace('\\', '/', dirname(__DIR__) . '/admin/');
    return str_starts_with($script, $adminDir) && str_ends_with($script, '.php');
}

/**
 * Guard admin PHP entrypoints.
 * When admin_require_obscure_path is true, /admin/*.php is blocked unless the
 * request came through /{admin_path}/ (rewrite). Until that rewrite is configured
 * on the server, keep admin_require_obscure_path false so /admin/login.php works.
 */
function enforce_admin_entry_path(): void
{
    if (!is_admin_php_script()) {
        return;
    }

    $basename = basename(str_replace('\\', '/', (string) ($_SERVER['SCRIPT_FILENAME'] ?? '')));
    if (!admin_entry_script_allowed($basename)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        header('X-Robots-Tag: noindex, nofollow, noarchive');
        echo 'Not Found';
        exit;
    }

    header('X-Robots-Tag: noindex, nofollow, noarchive');

    if (!admin_require_obscure_path()) {
        return;
    }

    if (admin_request_uses_secret_path()) {
        return;
    }
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not Found';
    exit;
}

function admin_entry_pin_ok(): bool
{
    $at = (int) ($_SESSION['admin_entry_pin_ok_at'] ?? 0);
    if ($at <= 0) {
        return false;
    }
    if ((time() - $at) > ADMIN_ENTRY_PIN_TTL_SECONDS) {
        unset($_SESSION['admin_entry_pin_ok_at']);
        return false;
    }
    return true;
}

function admin_entry_pin_mark_ok(): void
{
    session_regenerate_id(true);
    $_SESSION['admin_entry_pin_ok_at'] = time();
}

function admin_entry_pin_clear(): void
{
    unset($_SESSION['admin_entry_pin_ok_at']);
}

function require_admin_entry_pin(): void
{
    if (admin_entry_pin_ok()) {
        return;
    }
    redirect(admin_url('login.php'));
}

function admin_entry_pin_verify(string $pin): bool
{
    // Normalize to digits only.
    $pin = preg_replace('/\D+/', '', $pin) ?? '';
    if ($pin === '' || strlen($pin) < 4 || strlen($pin) > 12) {
        return false;
    }

    // Preferred: plain PIN in config.php (same pattern as setup_key / cron_key).
    $plain = preg_replace('/\D+/', '', (string) config('admin_entry_pin', '')) ?? '';
    if ($plain !== '') {
        return hash_equals($plain, $pin);
    }

    // Optional legacy: bcrypt hash if someone still uses admin_entry_pin_hash.
    $hash = (string) config('admin_entry_pin_hash', '');
    if ($hash !== '' && preg_match('/^\$2[ayb]\$\d{2}\$.{53}$/', $hash)) {
        return password_verify($pin, $hash);
    }

    return false;
}

/**
 * @return array{allowed:bool,retry_after:int}
 */
function admin_gate_throttle_check(string $kind, int $maxAttempts, int $windowSeconds): array
{
    $kind = preg_replace('/[^a-z0-9_]/', '', strtolower($kind)) ?: 'unknown';
    $ip = client_ip();
    $windowMinutes = max(1, (int) ceil($windowSeconds / 60));

    try {
        $stmt = db()->prepare(
            'SELECT COUNT(*) AS c, MIN(attempted_at) AS first_at
             FROM admin_gate_attempts
             WHERE kind = ? AND ip_address = ?
               AND attempted_at >= (NOW() - INTERVAL ? MINUTE)'
        );
        $stmt->execute([$kind, $ip, $windowMinutes]);
        $row = $stmt->fetch() ?: ['c' => 0, 'first_at' => null];
        $count = (int) ($row['c'] ?? 0);
        if ($count >= $maxAttempts) {
            $first = strtotime((string) ($row['first_at'] ?? '')) ?: time();
            return [
                'allowed' => false,
                'retry_after' => max(1, $windowSeconds - (time() - $first)),
            ];
        }
    } catch (Throwable $e) {
        // Fail closed on throttle-store errors rather than allowing unlimited guesses.
        error_log('admin_gate_throttle_check failed: ' . $e->getMessage());
        return ['allowed' => false, 'retry_after' => $windowSeconds];
    }

    return ['allowed' => true, 'retry_after' => 0];
}

function admin_gate_throttle_hit(string $kind, int $windowSeconds = 0): void
{
    $kind = preg_replace('/[^a-z0-9_]/', '', strtolower($kind)) ?: 'unknown';
    try {
        $stmt = db()->prepare(
            'INSERT INTO admin_gate_attempts (kind, ip_address) VALUES (?, ?)'
        );
        $stmt->execute([$kind, client_ip()]);
    } catch (Throwable $e) {
        error_log('admin_gate_throttle_hit failed: ' . $e->getMessage());
    }
}

function admin_gate_throttle_clear(string $kind): void
{
    $kind = preg_replace('/[^a-z0-9_]/', '', strtolower($kind)) ?: 'unknown';
    try {
        $stmt = db()->prepare(
            'DELETE FROM admin_gate_attempts WHERE kind = ? AND ip_address = ?'
        );
        $stmt->execute([$kind, client_ip()]);
    } catch (Throwable $e) {
        error_log('admin_gate_throttle_clear failed: ' . $e->getMessage());
    }
}
