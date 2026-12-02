<?php

declare(strict_types=1);

/** One-off verification script — run: php tools/_verify_security_helpers.php */

$CONFIG = require dirname(__DIR__) . '/config/config.php';

require dirname(__DIR__) . '/lib/helpers.php';
require dirname(__DIR__) . '/lib/admin-gate.php';
require dirname(__DIR__) . '/lib/bachs.php';

$fail = 0;
function check(string $label, bool $ok): void
{
    global $fail;
    echo ($ok ? 'OK  ' : 'FAIL') . ' ' . $label . PHP_EOL;
    if (!$ok) {
        $fail++;
    }
}

[$a, $c] = bachs_extract_amount_currency([
    'status' => 'OVERPAID',
    'amount' => '100.00',
    'expected_amount' => '100.00',
    'received_amount' => '120.00',
    'currency' => 'NGN',
]);
check('OVERPAID uses expected_amount', $a === '100.00' && $c === 'NGN');
check('OVERPAID does not use received_amount', $a !== '120.00');

[$a2] = bachs_extract_amount_currency([
    'status' => 'SUCCEEDED',
    'amount' => '75000.00',
    'currency' => 'NGN',
    'settlement_amount' => '73875.00',
    'processing_fee' => '1125.00',
]);
check('SUCCEEDED uses amount not settlement', $a2 === '75000.00');

check('admin_path valid', admin_path_is_valid());
check('admin_url uses secret path', str_contains(admin_url('login.php'), '/' . admin_path_slug() . '/login.php'));
check('admin_url strips admin/ prefix', str_contains(admin_url('admin/index.php'), '/' . admin_path_slug() . '/index.php'));
check('entry allowlist accepts login.php', admin_entry_script_allowed('login.php'));
check('entry allowlist rejects _layout.php', !admin_entry_script_allowed('_layout.php'));

// Optional: set ADMIN_VERIFY_PIN to exercise password_verify against local config.
$verifyPin = getenv('ADMIN_VERIFY_PIN');
if (is_string($verifyPin) && $verifyPin !== '') {
    check('configured PIN verifies', admin_entry_pin_verify($verifyPin));
    check('wrong PIN rejected', !admin_entry_pin_verify('000000'));
} else {
    echo "SKIP PIN verify (set ADMIN_VERIFY_PIN to enable)\n";
}

check('paid webhook SUCCEEDED', bachs_webhook_indicates_paid('collection.succeeded', ['status' => 'SUCCEEDED']));
check('paid webhook OVERPAID', bachs_webhook_indicates_paid('collection.succeeded', ['status' => 'OVERPAID']));
check('unpaid checkout.completed ignored', !bachs_webhook_indicates_paid('checkout.completed', ['payment_status' => 'no_payment_required']));

$migration = require dirname(__DIR__) . '/database/auto-migrations/2026_04_02_100000_webhook_event_outcome.php';
check(
    'webhook outcome migration uses array format',
    is_array($migration)
        && !empty($migration['id'])
        && isset($migration['up'])
        && is_callable($migration['up'])
);

$gateMigration = require dirname(__DIR__) . '/database/auto-migrations/2026_04_02_110000_admin_gate_attempts.php';
check(
    'admin gate attempts migration uses array format',
    is_array($gateMigration)
        && !empty($gateMigration['id'])
        && isset($gateMigration['up'])
        && is_callable($gateMigration['up'])
);

// Spoof headers must not unlock the gate by themselves.
$_SERVER['REQUEST_URI'] = '/admin/login.php';
$_SERVER['HTTP_X_ORIGINAL_URI'] = '/' . admin_path_slug() . '/login.php';
unset($_SERVER['ADMIN_GATE'], $_SERVER['REDIRECT_ADMIN_GATE'], $_SERVER['REDIRECT_URL'], $_SERVER['REDIRECT_URI']);
check('X-Original-URI alone does not unlock admin path', !admin_request_uses_secret_path());

exit($fail > 0 ? 1 : 0);
