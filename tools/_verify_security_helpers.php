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
check('PIN 2468 verifies', admin_entry_pin_verify('2468'));
check('Wrong PIN rejected', !admin_entry_pin_verify('0000'));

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

exit($fail > 0 ? 1 : 0);
