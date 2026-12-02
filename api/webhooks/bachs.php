<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/lib/bootstrap.php';

$raw = file_get_contents('php://input') ?: '';
$sigV2 = (string) ($_SERVER['HTTP_X_BACHS_SIGNATURE_V2'] ?? '');
$legacyTs = (string) ($_SERVER['HTTP_X_BACHS_TIMESTAMP'] ?? '');
$legacySig = (string) ($_SERVER['HTTP_X_BACHS_SIGNATURE'] ?? '');

if (!bachs_verify_webhook_signature($raw, $sigV2, $legacyTs, $legacySig)) {
    http_response_code(401);
    echo 'invalid signature';
    exit;
}

$payload = json_decode($raw, true);
if (!is_array($payload)) {
    http_response_code(400);
    echo 'invalid payload';
    exit;
}

$eventId = (string) ($payload['id'] ?? '');
$type = (string) ($payload['type'] ?? '');
$data = (array) ($payload['data'] ?? []);

if ($eventId === '') {
    http_response_code(400);
    echo 'missing event id';
    exit;
}

// Claim event.id first (unique) so concurrent redeliveries are ignored.
// On processing failure we release the claim and return 5xx so Bachs retries.
try {
    $claimed = webhook_event_claim($eventId, $type, $raw, 'claimed');
} catch (Throwable $e) {
    error_log('bachs webhook claim failed event_id=' . $eventId . ' err=' . $e->getMessage());
    http_response_code(500);
    echo 'claim error';
    exit;
}
if (!$claimed) {
    http_response_code(200);
    echo 'ok';
    exit;
}

$checkoutId = (string) ($data['checkout_id'] ?? '');
$reference = (string) ($data['reference'] ?? ($data['metadata']['reference'] ?? ''));
[$amount, $currency] = bachs_extract_amount_currency($data);

$booking = null;
if ($checkoutId !== '') {
    $booking = booking_find_by_checkout($checkoutId);
}
if (!$booking && $reference !== '') {
    $booking = booking_find_by_reference($reference);
}

if (!$booking) {
    // Keep claim so Bachs is not thrashed, but mark for cron reconciliation.
    error_log(sprintf(
        'bachs webhook unknown_booking event_id=%s type=%s checkout_id=%s reference=%s',
        $eventId,
        $type,
        $checkoutId,
        $reference
    ));
    webhook_event_set_outcome(
        $eventId,
        'unknown_booking',
        'no booking for checkout/reference; awaiting reconcile'
    );
    http_response_code(200);
    echo 'ignored';
    exit;
}

// Reference must always match when both sides present.
if ($reference !== '' && !empty($booking['reference'])
    && !hash_equals((string) $booking['reference'], $reference)) {
    error_log('bachs webhook reference mismatch event_id=' . $eventId);
    webhook_event_set_outcome($eventId, 'rejected', 'reference mismatch');
    http_response_code(200);
    echo 'rejected';
    exit;
}

// Checkout id mismatch: booking was refreshed to a newer session.
// Never 409+release (Bachs does not retry most 4xx; release deletes audit trail).
$checkoutMismatch = !empty($booking['bachs_checkout_id']) && $checkoutId !== ''
    && (string) $booking['bachs_checkout_id'] !== $checkoutId;

try {
    if (bachs_webhook_indicates_paid($type, $data)) {
        if ($checkoutMismatch) {
            // Allow recovery only when booking is still unpaid and paid amount matches
            // the current booking amount (typical refresh without price change).
            $unpaid = in_array(($booking['status'] ?? ''), ['pending', 'processing', 'expired', 'failed'], true);
            if (
                !$unpaid
                || $amount === null
                || $amount === ''
                || !amounts_match((string) $booking['amount'], (string) $amount)
            ) {
                error_log(sprintf(
                    'bachs webhook orphan_checkout event_id=%s booking=%s event_checkout=%s booking_checkout=%s',
                    $eventId,
                    (string) $booking['id'],
                    $checkoutId,
                    (string) $booking['bachs_checkout_id']
                ));
                webhook_event_set_outcome(
                    $eventId,
                    'orphan_checkout',
                    'paid event for superseded checkout; manual review/refund may be needed'
                );
                http_response_code(200);
                echo 'orphan';
                exit;
            }
            // Re-bind to the checkout that actually paid (amount still matches).
            booking_update_checkout((int) $booking['id'], $checkoutId, (string) $booking['reference']);
            $booking = booking_find_by_id((int) $booking['id']) ?: $booking;
        } elseif ($checkoutId !== '' && empty($booking['bachs_checkout_id'])) {
            booking_update_checkout((int) $booking['id'], $checkoutId, (string) $booking['reference']);
            $booking = booking_find_by_id((int) $booking['id']) ?: $booking;
        }

        fulfill_paid_booking(
            $booking,
            $checkoutId !== '' ? $checkoutId : null,
            $amount,
            $currency
        );
        webhook_event_set_outcome($eventId, 'processed');
    } elseif ($type === 'checkout.expired') {
        // Only expire unpaid rows; SQL guard prevents demoting paid after race with succeeded.
        if (!$checkoutMismatch) {
            booking_expire_unpaid((int) $booking['id']);
        }
        webhook_event_set_outcome($eventId, 'processed', 'checkout.expired');
    } elseif ($type === 'refund.paid') {
        $refund = db()->prepare(
            "UPDATE bookings SET status = 'refunded', updated_at = NOW()
             WHERE id = ? AND status = 'paid'"
        );
        $refund->execute([(int) $booking['id']]);
        webhook_event_set_outcome($eventId, 'processed', 'refund.paid');
    } elseif ($type === 'collection.failed' || $type === 'collection.underpaid') {
        // Leave booking pending/processing — customer can retry on the same checkout.
        webhook_event_set_outcome($eventId, 'ignored', $type);
    } elseif ($type === 'checkout.completed') {
        // Completed but not paid (e.g. no_payment_required) — do not issue tickets.
        webhook_event_set_outcome($eventId, 'ignored', 'checkout.completed unpaid');
    } else {
        webhook_event_set_outcome($eventId, 'ignored', 'unhandled type');
    }
} catch (Throwable $e) {
    $message = $e->getMessage();
    // Amount/currency mismatches are data integrity issues — keep claim, do not retry forever.
    // Transient API/DB failures release the claim and return 5xx for Bachs retry.
    $permanent = str_contains($message, 'does not match')
        || str_contains($message, 'Cannot verify');

    if ($permanent) {
        error_log('bachs webhook rejected event_id=' . $eventId . ' err=' . $message);
        webhook_event_set_outcome($eventId, 'rejected', $message);
        http_response_code(200);
        echo 'rejected';
        exit;
    }

    webhook_event_release($eventId);
    http_response_code(500);
    echo 'processing error';
    exit;
}

http_response_code(200);
echo 'ok';
