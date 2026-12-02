<?php

declare(strict_types=1);

/**
 * Hit this on a schedule (every 5–15 minutes), e.g.:
 *   curl -H "X-Cron-Key: YOUR_CRON_KEY" "https://YOUR_DOMAIN/api/cron/booking-maintenance.php"
 *
 * Prefer the header over ?key= (keys in query strings land in access logs / Referer).
 *
 * - Expires stale unpaid checkouts
 * - Emails buyers who started payment but didn’t finish
 * - Reconciles webhook events that arrived before a booking row was found
 */

require_once dirname(__DIR__, 2) . '/lib/bootstrap.php';

$headerKey = (string) ($_SERVER['HTTP_X_CRON_KEY'] ?? '');
$queryKey = (string) ($_GET['key'] ?? $_POST['key'] ?? '');
$provided = $headerKey !== '' ? $headerKey : $queryKey;

$configured = (string) config('cron_key', '');
// Do not fall back to setup_key — that dual-use was a confirmed critical finding.

if ($configured === '' || $provided === '' || !hash_equals($configured, $provided)) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['ok' => false, 'error' => 'unauthorized']);
    exit;
}

$expired = bookings_expire_stale(200);
$reminded = 0;
$failed = 0;
$reconciled = 0;
$minutes = max(5, (int) config('bachs.incomplete_reminder_minutes', 20));

foreach (bookings_needing_incomplete_reminder($minutes, 40) as $booking) {
    $booking = booking_expire_if_stale($booking);
    if (!in_array(($booking['status'] ?? ''), ['pending', 'processing'], true)) {
        continue;
    }
    try {
        if (send_incomplete_booking_email($booking, 'reminder')) {
            $reminded++;
        }
    } catch (Throwable) {
        $failed++;
    }
}

try {
    $reconciled = webhook_reconcile_unknown_bookings(25);
} catch (Throwable) {
    // Non-fatal for cron; logged inside reconciler when possible.
}

header('Content-Type: application/json');
echo json_encode([
    'ok' => true,
    'expired' => $expired,
    'reminded' => $reminded,
    'failed' => $failed,
    'webhooks_reconciled' => $reconciled,
]);
