<?php

declare(strict_types=1);

const ADMIN_ENTRY_PIN_TTL_SECONDS = 1800; // 30 minutes
const ADMIN_ENTRY_PIN_MAX_ATTEMPTS = 8;
const ADMIN_ENTRY_PIN_WINDOW_SECONDS = 900; // 15 minutes
const ADMIN_LOGIN_MAX_ATTEMPTS = 10;
const ADMIN_LOGIN_WINDOW_SECONDS = 900;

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

/**
 * Public URL into the admin UI via the secret path (never expose via public pages).
 * Accepts "login.php", "booking.php?id=1", or legacy "admin/login.php".
 */
function admin_url(string $path = 'index.php'): string
{
    $path = ltrim($path, '/');
    if (str_starts_with($path, 'admin/')) {
        $path = substr($path, strlen('admin/'));
    }
    $slug = admin_path_slug();
    if (!admin_path_is_valid($slug)) {
        // Fail closed: do not fall back to predictable /admin.
        return app_url('404');
    }
    return app_url($slug . '/' . $path);
}

/**
 * Candidate URL paths for the browser request.
 * After Apache internal rewrite, REQUEST_URI can become /admin/... while the
 * original secret path still appears in REDIRECT_* / UNENCODED_URL.
 *
 * @return list<string>
 */
function admin_request_path_candidates(): array
{
    $keys = [
        'REQUEST_URI',
        'REDIRECT_URL',
        'REDIRECT_URI',
        'HTTP_X_ORIGINAL_URI',
        'HTTP_X_REWRITE_URL',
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
            // Some servers store path-only values without a scheme/host.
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
 * True when the browser URL is under /{admin_path}/...
 * Checks several server vars because nginx keeps $request_uri while Apache
 * may rewrite REQUEST_URI to the physical /admin/... script.
 */
function admin_request_uses_secret_path(): bool
{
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
 * Block direct /admin/*.php access. Must be reached via /{admin_path}/ rewrite.
 */
function enforce_admin_entry_path(): void
{
    if (!is_admin_php_script()) {
        return;
    }
    if (admin_request_uses_secret_path()) {
        header('X-Robots-Tag: noindex, nofollow, noarchive');
        return;
    }
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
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

function admin_entry_pin_hash(): string
{
    return (string) config('admin_entry_pin_hash', '');
}

function admin_entry_pin_verify(string $pin): bool
{
    $hash = admin_entry_pin_hash();
    if ($hash === '' || !str_starts_with($hash, '$2')) {
        return false;
    }
    // Normalize to digits only for comparison against hashed PIN.
    $pin = preg_replace('/\D+/', '', $pin) ?? '';
    if ($pin === '' || strlen($pin) > 12) {
        return false;
    }
    return password_verify($pin, $hash);
}

function admin_gate_throttle_key(string $kind): string
{
    return '_admin_gate_' . $kind . '_' . preg_replace('/[^a-f0-9.:]/i', '', client_ip());
}

/**
 * @return array{allowed:bool,retry_after:int}
 */
function admin_gate_throttle_check(string $kind, int $maxAttempts, int $windowSeconds): array
{
    $key = admin_gate_throttle_key($kind);
    $bucket = $_SESSION[$key] ?? ['count' => 0, 'start' => time()];
    if (!is_array($bucket)) {
        $bucket = ['count' => 0, 'start' => time()];
    }
    $start = (int) ($bucket['start'] ?? time());
    $count = (int) ($bucket['count'] ?? 0);
    if ((time() - $start) > $windowSeconds) {
        $bucket = ['count' => 0, 'start' => time()];
        $count = 0;
        $start = (int) $bucket['start'];
    }
    $_SESSION[$key] = $bucket;
    if ($count >= $maxAttempts) {
        return [
            'allowed' => false,
            'retry_after' => max(1, $windowSeconds - (time() - $start)),
        ];
    }
    return ['allowed' => true, 'retry_after' => 0];
}

function admin_gate_throttle_hit(string $kind, int $windowSeconds): void
{
    $key = admin_gate_throttle_key($kind);
    $bucket = $_SESSION[$key] ?? ['count' => 0, 'start' => time()];
    if (!is_array($bucket)) {
        $bucket = ['count' => 0, 'start' => time()];
    }
    $start = (int) ($bucket['start'] ?? time());
    if ((time() - $start) > $windowSeconds) {
        $bucket = ['count' => 0, 'start' => time()];
    }
    $bucket['count'] = (int) ($bucket['count'] ?? 0) + 1;
    $_SESSION[$key] = $bucket;
}

function admin_gate_throttle_clear(string $kind): void
{
    unset($_SESSION[admin_gate_throttle_key($kind)]);
}
