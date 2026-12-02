<?php

declare(strict_types=1);

function bachs_mode(): string
{
    $mode = strtolower(trim((string) config('bachs.mode', 'sandbox')));
    return $mode === 'live' ? 'live' : 'sandbox';
}

function bachs_secret_key(): string
{
    // Trim — pasted keys often pick up trailing newlines/spaces and then fail auth.
    return trim((string) config('bachs.secret_key', ''));
}

function bachs_base_url(): string
{
    return bachs_mode() === 'live' ? 'https://api.bachs.io' : 'https://sandbox-api.bachs.io';
}

/**
 * Masked key preview for admin UI (never expose the full secret).
 */
function bachs_secret_key_hint(string $key = ''): string
{
    $key = $key !== '' ? $key : bachs_secret_key();
    if ($key === '') {
        return '(empty)';
    }
    if (preg_match('/^sk_(sandbox|live)_/i', $key, $m) === 1) {
        $prefix = 'sk_' . strtolower($m[1]) . '_';
        $tail = strlen($key) > 8 ? substr($key, -4) : '????';
        return $prefix . '…' . $tail;
    }
    return 'unrecognized format (expected sk_sandbox_… or sk_live_…)';
}

/**
 * Lightweight auth check against Bachs (GET /v1/products).
 *
 * @return array{
 *   ok: bool,
 *   http_status: int,
 *   mode: string,
 *   base_url: string,
 *   key_hint: string,
 *   key_env_match: bool,
 *   message: string,
 *   detail: string
 * }
 */
function bachs_probe_connection(): array
{
    $mode = bachs_mode();
    $key = bachs_secret_key();
    $base = bachs_base_url();
    $hint = bachs_secret_key_hint($key);
    $isSandboxKey = str_starts_with($key, 'sk_sandbox_');
    $isLiveKey = str_starts_with($key, 'sk_live_');
    $keyEnvMatch = ($mode === 'sandbox' && $isSandboxKey) || ($mode === 'live' && $isLiveKey);

    $result = [
        'ok' => false,
        'http_status' => 0,
        'mode' => $mode,
        'base_url' => $base,
        'key_hint' => $hint,
        'key_env_match' => $keyEnvMatch,
        'message' => '',
        'detail' => '',
    ];

    if ($key === '' || str_contains($key, 'xxxxxxxx')) {
        $result['message'] = 'Secret key is missing or still the placeholder in config/config.php.';
        $result['detail'] = 'This app reads Bachs keys from config/config.php (bachs.secret_key), not from a .env file.';
        return $result;
    }

    if (!$keyEnvMatch) {
        $result['message'] = $mode === 'live'
            ? 'Mode is live but the key looks like a sandbox key (sk_sandbox_…).'
            : 'Mode is sandbox but the key looks like a live key (sk_live_…).';
        $result['detail'] = 'Use sk_sandbox_ with mode=sandbox (sandbox-api.bachs.io), or sk_live_ with mode=live (api.bachs.io).';
        // Still attempt the request so the admin sees the real HTTP response too.
    }

    $url = rtrim($base, '/') . '/v1/products';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $key,
            'Accept: application/json',
        ],
        CURLOPT_TIMEOUT => 20,
    ]);
    $raw = curl_exec($ch);
    $errno = curl_errno($ch);
    $error = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $result['http_status'] = $status;

    if ($errno) {
        $result['message'] = 'Could not reach Bachs from this server.';
        $result['detail'] = $error !== '' ? $error : ('curl error ' . $errno);
        return $result;
    }

    $decoded = json_decode((string) $raw, true);
    $apiDetail = '';
    if (is_array($decoded)) {
        $apiDetail = (string) ($decoded['detail'] ?? ($decoded['message'] ?? ($decoded['error_code'] ?? '')));
    }

    if ($status >= 200 && $status < 300) {
        $result['ok'] = true;
        $result['message'] = 'Connected — API key accepted by ' . $base . '.';
        $result['detail'] = 'Probe used GET /v1/products (products:read). Checkout still needs payments:write on the same key.';
        return $result;
    }

    if ($status === 401) {
        $result['message'] = $apiDetail !== '' ? $apiDetail : 'Invalid API key (HTTP 401).';
        $hints = [];
        if (!$keyEnvMatch) {
            $hints[] = 'Key prefix does not match bachs.mode.';
        }
        $hints[] = 'Confirm the value is in config/config.php under bachs.secret_key (this project does not load .env).';
        $hints[] = 'Key must be the secret key shown once at creation (sk_sandbox_… / sk_live_…), not the webhook signing secret (whsec_…).';
        $hints[] = 'If you rotated/revoked the key in Bachs, update config.php with the new secret.';
        $result['detail'] = implode(' ', $hints);
        return $result;
    }

    if ($status === 403) {
        // Auth worked; scopes are incomplete for products — still a useful “key works” signal.
        $result['ok'] = true;
        $result['message'] = 'API key is valid, but missing products:read (HTTP 403).';
        $result['detail'] = ($apiDetail !== '' ? $apiDetail . ' ' : '')
            . 'Auth succeeded. Add products:read (or Select all) on the key, or ignore if checkout already works with payments:write.';
        return $result;
    }

    $result['message'] = 'Unexpected Bachs response (HTTP ' . $status . ').';
    $result['detail'] = $apiDetail !== '' ? $apiDetail : trim(substr((string) $raw, 0, 200));
    return $result;
}

function bachs_request(string $method, string $path, ?array $body = null, ?string $idempotencyKey = null): array
{
    $url = rtrim(bachs_base_url(), '/') . $path;
    $headers = [
        'Authorization: Bearer ' . bachs_secret_key(),
        'Content-Type: application/json',
        'Accept: application/json',
    ];
    if ($idempotencyKey) {
        $headers[] = 'Idempotency-Key: ' . $idempotencyKey;
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 30,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    $raw = curl_exec($ch);
    $errno = curl_errno($ch);
    $error = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($errno) {
        throw new RuntimeException('Bachs connection failed: ' . $error);
    }

    $decoded = json_decode((string) $raw, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('Invalid Bachs response (HTTP ' . $status . ').');
    }
    if ($status >= 400) {
        $detail = $decoded['detail'] ?? ($decoded['error_code'] ?? 'Bachs request failed');
        throw new RuntimeException((string) $detail);
    }
    return $decoded;
}

/**
 * Normalize Nigerian / international phones to E.164-ish form for Bachs.
 */
function normalize_phone_e164(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if ($digits === '') {
        return $phone;
    }
    if (str_starts_with($digits, '234') && strlen($digits) >= 13) {
        return '+' . $digits;
    }
    if (str_starts_with($digits, '0') && strlen($digits) === 11) {
        return '+234' . substr($digits, 1);
    }
    if (strlen($digits) === 10 && (
        str_starts_with($digits, '7')
        || str_starts_with($digits, '8')
        || str_starts_with($digits, '9')
    )) {
        return '+234' . $digits;
    }
    if ($phone[0] === '+') {
        return '+' . $digits;
    }
    return '+' . $digits;
}

function bachs_create_checkout(array $booking, ?string $idempotencyKey = null): array
{
    $payload = [
        'pricing' => [
            'currency' => strtoupper((string) $booking['currency']),
            'amount' => money_string($booking['amount']),
        ],
        'customer' => [
            'email' => $booking['email'],
            'name' => mb_substr(trim((string) $booking['full_name']), 0, 120),
            'phone_number' => normalize_phone_e164((string) $booking['phone']),
        ],
        'reference' => $booking['reference'],
        'success_url' => app_url('thank-you.php?ref=' . urlencode($booking['reference']) . '&token=' . urlencode($booking['access_token'])),
        'cancel_url' => app_url(
            'resume.php?ref=' . urlencode((string) $booking['reference'])
            . '&token=' . urlencode((string) $booking['access_token'])
            . '&cancelled=1'
        ),
        'metadata' => [
            'booking_id' => (string) $booking['id'],
            'reference' => (string) $booking['reference'],
            'ticket_id' => (string) $booking['ticket_id'],
        ],
        'expires_in_minutes' => max(1, min(1440, (int) config('bachs.checkout_expires_minutes', 60))),
        'customer_creation' => 'always',
    ];

    $methods = config('bachs.payment_method_types', []);
    if (is_array($methods) && $methods) {
        $payload['payment_method_types'] = array_values($methods);
    }

    $key = $idempotencyKey ?: ('checkout-' . $booking['reference']);
    return bachs_request('POST', '/v1/checkout-sessions', $payload, $key);
}

function bachs_get_checkout(string $checkoutId): array
{
    return bachs_request('GET', '/v1/checkout-sessions/' . rawurlencode($checkoutId));
}

/**
 * Prefer X-Bachs-Signature-V2 per docs.bachs.io/guides/webhooks/overview.
 * Accept ANY matching v1= during secret rotation. Reject skew > 300s.
 */
function bachs_verify_webhook_signature(string $rawBody, string $signatureHeader, string $legacyTimestamp = '', string $legacySignature = ''): bool
{
    $secret = trim((string) config('bachs.webhook_secret', ''));
    if ($secret === '') {
        return false;
    }

    $timestamp = null;
    $signatures = [];

    if ($signatureHeader !== '') {
        foreach (explode(',', $signatureHeader) as $part) {
            [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($k === 't') {
                $timestamp = $v;
            } elseif ($k === 'v1' && $v !== '') {
                $signatures[] = strtolower($v);
            }
        }
    } else {
        // Legacy headers still sent by Bachs; keep as fallback.
        $timestamp = $legacyTimestamp;
        if ($legacySignature !== '') {
            $signatures[] = strtolower($legacySignature);
        }
    }

    if (!is_numeric((string) $timestamp) || !$signatures) {
        return false;
    }
    if (abs(time() - (int) $timestamp) > 300) {
        return false;
    }

    $expected = hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
    foreach ($signatures as $signature) {
        if (hash_equals($expected, $signature)) {
            return true;
        }
    }
    return false;
}

/**
 * Only treat a checkout as paid when Bachs payment_status is explicitly "paid".
 * Do NOT use session status "completed" alone (covers free/setup too).
 * Do NOT accept no_payment_required for paid event tickets.
 */
function bachs_session_is_paid(array $session): bool
{
    $paymentStatus = strtolower((string) ($session['payment_status'] ?? ''));
    return $paymentStatus === 'paid';
}

/**
 * Extract amount + currency for fulfilment comparison against bookings.amount.
 *
 * Bachs collection.succeeded field meanings (docs.bachs.io):
 * - amount: original charged / requested amount
 * - expected_amount: present when status=OVERPAID — amount that was due
 * - received_amount: present when OVERPAID — money that arrived (do NOT match booking to this)
 * - overpaid_amount: excess over due
 * - settlement_amount / processing_fee: settlement/fee — do NOT use for ticket fulfilment
 *
 * Verified Phase 2a: for OVERPAID, compare booking to expected_amount (amount due).
 * For SUCCEEDED, compare to amount (original charged). Never use received/settlement/fees.
 */
function bachs_extract_amount_currency(array $payload): array
{
    $amount = null;
    $currency = null;
    $status = strtoupper((string) ($payload['status'] ?? ''));

    if ($status === 'OVERPAID'
        && isset($payload['expected_amount'])
        && $payload['expected_amount'] !== ''
        && $payload['expected_amount'] !== null
    ) {
        $amount = (string) $payload['expected_amount'];
    } elseif (isset($payload['amount']) && $payload['amount'] !== '' && $payload['amount'] !== null) {
        $amount = (string) $payload['amount'];
    } elseif (isset($payload['pricing']['amount'])) {
        $amount = (string) $payload['pricing']['amount'];
    } elseif (isset($payload['charge']['amount'])) {
        $amount = (string) $payload['charge']['amount'];
    } elseif (isset($payload['expected_amount']) && $payload['expected_amount'] !== '') {
        $amount = (string) $payload['expected_amount'];
    }

    if (isset($payload['currency']) && $payload['currency'] !== '' && $payload['currency'] !== null) {
        $currency = (string) $payload['currency'];
    } elseif (isset($payload['pricing']['currency'])) {
        $currency = (string) $payload['pricing']['currency'];
    } elseif (isset($payload['charge']['currency'])) {
        $currency = (string) $payload['charge']['currency'];
    }

    return [$amount, $currency];
}

function webhook_event_seen(string $eventId): bool
{
    $stmt = db()->prepare('SELECT id FROM webhook_events WHERE event_id = ? LIMIT 1');
    $stmt->execute([$eventId]);
    return (bool) $stmt->fetch();
}

/**
 * Claim an event id before processing (unique). Returns false if already claimed.
 * On processing failure, release so Bachs 5xx retries can re-run.
 */
function webhook_event_claim(string $eventId, string $type, string $payload, string $outcome = 'claimed'): bool
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO webhook_events (event_id, event_type, outcome, payload) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$eventId, $type, $outcome, $payload]);
        return true;
    } catch (PDOException $e) {
        // Duplicate event_id only — treat as already claimed.
        // Other DB errors (missing column, etc.) must not look like successful dedupe.
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        if ($sqlState === '23000') {
            return false;
        }
        throw $e;
    }
}

function webhook_event_release(string $eventId): void
{
    db()->prepare('DELETE FROM webhook_events WHERE event_id = ?')->execute([$eventId]);
}

function webhook_event_set_outcome(string $eventId, string $outcome, ?string $note = null): void
{
    $stmt = db()->prepare(
        'UPDATE webhook_events SET outcome = ?, outcome_note = ? WHERE event_id = ?'
    );
    $stmt->execute([$outcome, $note, $eventId]);
}

/**
 * Re-process webhook rows left as unknown_booking, or stuck in claimed after a crash/timeout.
 * Returns number of events successfully fulfilled (or permanently resolved).
 */
function webhook_reconcile_unknown_bookings(int $limit = 25): int
{
    $limit = max(1, min(100, $limit));
    $stmt = db()->prepare(
        "SELECT event_id, event_type, payload, outcome FROM webhook_events
         WHERE outcome = 'unknown_booking'
            OR (outcome = 'claimed' AND processed_at < (NOW() - INTERVAL 2 MINUTE))
         ORDER BY id ASC
         LIMIT ?"
    );
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();
    $done = 0;

    foreach ($rows as $row) {
        $eventId = (string) $row['event_id'];
        $type = (string) $row['event_type'];
        $priorOutcome = (string) ($row['outcome'] ?? '');
        $payload = json_decode((string) $row['payload'], true);
        if (!is_array($payload)) {
            webhook_event_set_outcome($eventId, 'rejected', 'invalid payload on reconcile');
            $done++;
            continue;
        }
        $data = (array) ($payload['data'] ?? $payload);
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
            if ($priorOutcome === 'claimed') {
                // Still unknown after crash; park for later unknown_booking passes.
                webhook_event_set_outcome(
                    $eventId,
                    'unknown_booking',
                    'reconcile: claimed with no booking yet'
                );
                $done++;
            }
            continue;
        }

        if ($reference !== '' && !empty($booking['reference'])
            && !hash_equals((string) $booking['reference'], $reference)) {
            webhook_event_set_outcome($eventId, 'rejected', 'reconcile: reference mismatch');
            $done++;
            continue;
        }

        $checkoutMismatch = !empty($booking['bachs_checkout_id']) && $checkoutId !== ''
            && (string) $booking['bachs_checkout_id'] !== $checkoutId;

        try {
            if (bachs_webhook_indicates_paid($type, $data)) {
                if ($checkoutMismatch) {
                    $unpaid = in_array(($booking['status'] ?? ''), ['pending', 'processing', 'expired', 'failed'], true);
                    if (
                        !$unpaid
                        || $amount === null
                        || $amount === ''
                        || !amounts_match((string) $booking['amount'], (string) $amount)
                    ) {
                        webhook_event_set_outcome(
                            $eventId,
                            'orphan_checkout',
                            'reconcile: paid event for superseded checkout'
                        );
                        $done++;
                        continue;
                    }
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
                webhook_event_set_outcome($eventId, 'processed', 'reconciled ' . $priorOutcome);
                $done++;
            } elseif ($type === 'checkout.expired') {
                if (!$checkoutMismatch) {
                    booking_expire_unpaid((int) $booking['id']);
                }
                webhook_event_set_outcome($eventId, 'processed', 'reconcile: checkout.expired');
                $done++;
            } else {
                webhook_event_set_outcome($eventId, 'ignored', 'reconcile: not a paid event');
                $done++;
            }
        } catch (Throwable $e) {
            error_log('webhook reconcile failed for ' . $eventId . ': ' . $e->getMessage());
            $permanent = str_contains($e->getMessage(), 'does not match')
                || str_contains($e->getMessage(), 'Cannot verify');
            if ($permanent) {
                webhook_event_set_outcome($eventId, 'rejected', $e->getMessage());
                $done++;
            }
        }
    }

    return $done;
}

/**
 * Fulfill a paid booking from webhook or thank-you reconciliation.
 * Amount + currency MUST be verified (never skip).
 */
function fulfill_paid_booking(array $booking, ?string $checkoutId, ?string $paidAmount, ?string $paidCurrency): bool
{
    if ($paidAmount === null || $paidAmount === '' || $paidCurrency === null || $paidCurrency === '') {
        if ($checkoutId) {
            $session = bachs_get_checkout($checkoutId);
            if (!bachs_session_is_paid($session)) {
                throw new RuntimeException('Checkout is not paid yet.');
            }
            [$paidAmount, $paidCurrency] = bachs_extract_amount_currency($session);
        }
    }

    if ($paidAmount === null || $paidAmount === '') {
        throw new RuntimeException('Cannot verify paid amount.');
    }
    if ($paidCurrency === null || $paidCurrency === '') {
        throw new RuntimeException('Cannot verify paid currency.');
    }
    if (!amounts_match((string) $booking['amount'], $paidAmount)) {
        throw new RuntimeException('Paid amount does not match booking amount.');
    }
    if (strtoupper($paidCurrency) !== strtoupper((string) $booking['currency'])) {
        throw new RuntimeException('Paid currency does not match booking currency.');
    }

    $didFulfill = booking_mark_paid($booking, $checkoutId);
    $fresh = booking_find_by_id((int) $booking['id']);
    if ($fresh && $didFulfill) {
        send_booking_emails($fresh);
    }
    return $didFulfill;
}

/**
 * Decide whether a Bachs webhook event should fulfill a booking.
 */
function bachs_webhook_indicates_paid(string $type, array $data): bool
{
    if ($type === 'collection.succeeded') {
        $status = strtoupper((string) ($data['status'] ?? ''));
        // SUCCEEDED = exact amount; OVERPAID = more than due (extract uses expected_amount).
        return in_array($status, ['SUCCEEDED', 'OVERPAID'], true);
    }

    if ($type === 'checkout.completed') {
        // Docs: payment_status is "paid" when a charge was made.
        return strtolower((string) ($data['payment_status'] ?? '')) === 'paid';
    }

    return false;
}
