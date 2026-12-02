<?php

declare(strict_types=1);

function admin_user(): ?array
{
    if (empty($_SESSION['admin_id'])) {
        return null;
    }
    $stmt = db()->prepare('SELECT id, email FROM admins WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['admin_id']]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function require_admin(): array
{
    $admin = admin_user();
    if (!$admin) {
        redirect(admin_url('login.php'));
    }

    // Reuses this-request migration result (bootstrap already ran it) for admin banners.
    $migrate = run_admin_database_auto_migrations((int) $admin['id']);
    if (is_array($migrate) && !empty($migrate['applied'])) {
        $names = array_map(static fn(array $row): string => (string) $row['description'], $migrate['applied']);
        flash('db', 'Database updated: ' . implode('; ', $names));
    }
    if (is_array($migrate) && !empty($migrate['failed'])) {
        $names = array_map(static fn(array $row): string => (string) ($row['id'] ?? 'migration'), $migrate['failed']);
        flash('db_error', 'Database update failed: ' . implode('; ', $names) . '. Check server logs.');
    }

    return $admin;
}

/**
 * @return 'ok'|'invalid'|'throttled'
 */
function attempt_admin_login_result(string $email, string $password): string
{
    $throttle = admin_gate_throttle_check('login', ADMIN_LOGIN_MAX_ATTEMPTS, ADMIN_LOGIN_WINDOW_SECONDS);
    if (!$throttle['allowed']) {
        return 'throttled';
    }

    $stmt = db()->prepare('SELECT id, email, password_hash FROM admins WHERE email = ? LIMIT 1');
    $stmt->execute([strtolower(trim($email))]);
    $row = $stmt->fetch();
    if (!$row || !password_verify($password, $row['password_hash'])) {
        admin_gate_throttle_hit('login', ADMIN_LOGIN_WINDOW_SECONDS);
        return 'invalid';
    }

    admin_gate_throttle_clear('login');
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $row['id'];
    return 'ok';
}

function attempt_admin_login(string $email, string $password): bool
{
    return attempt_admin_login_result($email, $password) === 'ok';
}

function admin_logout(): void
{
    unset($_SESSION['admin_id']);
    admin_entry_pin_clear();
    admin_gate_throttle_clear('pin');
    admin_gate_throttle_clear('login');
    session_regenerate_id(true);
}

function create_or_reset_admin(string $email, string $password): void
{
    $email = strtolower(trim($email));
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = db()->prepare('SELECT id FROM admins WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $existing = $stmt->fetch();
    if ($existing) {
        $upd = db()->prepare('UPDATE admins SET password_hash = ?, updated_at = NOW() WHERE id = ?');
        $upd->execute([$hash, (int) $existing['id']]);
        return;
    }
    $ins = db()->prepare('INSERT INTO admins (email, password_hash) VALUES (?, ?)');
    $ins->execute([$email, $hash]);
}
