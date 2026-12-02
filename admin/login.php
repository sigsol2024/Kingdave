<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/bootstrap.php';

if (admin_user()) {
    redirect(admin_url('index.php'));
}

$error = null;
$step = admin_entry_pin_ok() ? 'login' : 'pin';

if (request_method() === 'POST') {
    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        $error = 'Invalid session.';
    } else {
        $action = post_string('action', 'login');

        if ($action === 'pin') {
            $throttle = admin_gate_throttle_check(
                'pin',
                ADMIN_ENTRY_PIN_MAX_ATTEMPTS,
                ADMIN_ENTRY_PIN_WINDOW_SECONDS
            );
            if (!$throttle['allowed']) {
                $error = 'Too many attempts. Try again later.';
            } elseif (!admin_entry_pin_verify((string) ($_POST['entry_pin'] ?? ''))) {
                admin_gate_throttle_hit('pin', ADMIN_ENTRY_PIN_WINDOW_SECONDS);
                // Generic — do not reveal whether the PIN or admin account is wrong.
                $error = 'Unable to continue. Check the code and try again.';
            } else {
                admin_gate_throttle_clear('pin');
                admin_entry_pin_mark_ok();
                redirect(admin_url('login.php'));
            }
            $step = 'pin';
        } else {
            // Password login requires a valid PIN session (blocks direct POST bypass).
            if (!admin_entry_pin_ok()) {
                $error = 'Unable to continue. Check the code and try again.';
                $step = 'pin';
            } else {
                $loginResult = attempt_admin_login_result(
                    post_string('email'),
                    (string) ($_POST['password'] ?? '')
                );
                if ($loginResult === 'ok') {
                    redirect(admin_url('index.php'));
                }
                if ($loginResult === 'throttled') {
                    $error = 'Too many attempts. Try again later.';
                } else {
                    $error = 'Invalid email or password.';
                }
                $step = 'login';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow, noarchive" />
  <title>Admin login</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="<?= e(asset_url('admin/admin.css')) ?>" />
</head>
<body class="admin-body">
  <div class="admin-login-shell">
    <div class="admin-login-card">
      <p class="admin-brand-kicker">Fight Night with Kingdav</p>
      <?php if ($step === 'pin'): ?>
        <h1>Access code</h1>
        <p>Enter the administrator access code to continue.</p>
        <?php if ($error): ?><div class="admin-alert admin-alert-error"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="admin-form" autocomplete="off">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="pin" />
          <label class="admin-label">Access code
            <input type="password" name="entry_pin" inputmode="numeric" pattern="[0-9]*" maxlength="12" required autofocus />
          </label>
          <button class="admin-btn admin-btn-primary" type="submit" style="background:#dc2626;">Continue</button>
        </form>
      <?php else: ?>
        <h1>Admin sign in</h1>
        <p>Manage tickets, bookings, and gate access.</p>
        <?php if ($error): ?><div class="admin-alert admin-alert-error"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="admin-form">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="login" />
          <label class="admin-label">Email
            <input type="email" name="email" required value="<?= e(post_string('email')) ?>" autocomplete="username" />
          </label>
          <label class="admin-label">Password
            <input type="password" name="password" required autocomplete="current-password" />
          </label>
          <button class="admin-btn admin-btn-primary" type="submit" style="background:#dc2626;">Sign in</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
