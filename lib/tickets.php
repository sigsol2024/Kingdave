<?php

declare(strict_types=1);

function tickets_all(bool $activeOnly = false): array
{
    $sql = 'SELECT * FROM tickets';
    if ($activeOnly) {
        $sql .= ' WHERE is_active = 1';
    }
    $sql .= ' ORDER BY sort_order ASC, id ASC';
    $tickets = db()->query($sql)->fetchAll();
    foreach ($tickets as &$ticket) {
        $ticket['prices'] = ticket_prices((int) $ticket['id']);
    }
    unset($ticket);
    return $tickets;
}

/**
 * Sort tickets cheapest-first for the public homepage.
 *
 * @param list<array<string,mixed>> $tickets
 * @return list<array<string,mixed>>
 */
function tickets_sort_by_price_asc(array $tickets): array
{
    usort($tickets, static function (array $a, array $b): int {
        $minA = PHP_FLOAT_MAX;
        $minB = PHP_FLOAT_MAX;
        foreach (($a['prices'] ?? []) as $p) {
            $minA = min($minA, (float) ($p['amount'] ?? PHP_FLOAT_MAX));
        }
        foreach (($b['prices'] ?? []) as $p) {
            $minB = min($minB, (float) ($p['amount'] ?? PHP_FLOAT_MAX));
        }
        return $minA <=> $minB;
    });
    return $tickets;
}

/**
 * Map ticket title to landing card skin + CTA label.
 *
 * @return array{class:string,cta:string}
 */
function ticket_card_presentation(string $title): array
{
    $key = strtolower(trim($title));
    if (str_contains($key, 'platinum')) {
        return ['class' => 'platinum', 'cta' => 'Book Platinum'];
    }
    if (str_contains($key, 'gold')) {
        return ['class' => 'gold', 'cta' => 'Book Gold'];
    }
    if (preg_match('/\bvip\b/', $key)) {
        return ['class' => 'vip', 'cta' => 'Get VIP Ticket'];
    }
    if (str_contains($key, 'regular')) {
        return ['class' => 'regular', 'cta' => 'Get Regular Ticket'];
    }
    return ['class' => 'regular', 'cta' => 'Get Ticket'];
}

/**
 * Server-render public ticket cards for the landing page.
 */
function render_landing_ticket_cards(): string
{
    try {
        $tickets = tickets_sort_by_price_asc(tickets_all(true));
    } catch (Throwable $e) {
        return '<p class="ticket-note" style="grid-column:1/-1;">Tickets are temporarily unavailable. Please refresh shortly.</p>';
    }

    if (!$tickets) {
        return '<p class="ticket-note" style="grid-column:1/-1;">Tickets will appear here once published.</p>';
    }

    $html = '';
    foreach ($tickets as $ticket) {
        $presentation = ticket_card_presentation((string) $ticket['title']);
        $bookUrl = app_url('book.php?ticket_id=' . (int) $ticket['id']);

        $prices = $ticket['prices'] ?? [];
        if (($ticket['pricing_mode'] ?? '') === 'tiered' && count($prices) > 1) {
            $pricesHtml = '<div class="price-split">';
            foreach ($prices as $p) {
                $pricesHtml .= '<div><span class="price-label">' . e((string) ($p['label'] ?: 'Option')) . '</span>'
                    . '<span class="price">' . e(format_ngn($p['amount'])) . '</span></div>';
            }
            $pricesHtml .= '</div>';
        } else {
            $display = isset($prices[0]) ? format_ngn($prices[0]['amount']) : '';
            $pricesHtml = '<span class="price">' . e($display) . '</span>';
        }

        $html .= '<article class="ticket-panel ticket-' . e($presentation['class']) . '">'
            . '<p class="ticket-tier">' . e(strtoupper((string) $ticket['title'])) . '</p>'
            . '<h3>' . e((string) $ticket['title']) . '</h3>'
            . '<p class="ticket-note">' . e((string) ($ticket['description'] ?? '')) . '</p>'
            . $pricesHtml
            . '<a class="btn btn-ticket" href="' . e($bookUrl) . '">' . e($presentation['cta']) . '</a>'
            . '</article>';
    }

    return $html;
}

function ticket_find(int $id, bool $activeOnly = false): ?array
{
    $sql = 'SELECT * FROM tickets WHERE id = ?';
    if ($activeOnly) {
        $sql .= ' AND is_active = 1';
    }
    $sql .= ' LIMIT 1';
    $stmt = db()->prepare($sql);
    $stmt->execute([$id]);
    $ticket = $stmt->fetch();
    if (!$ticket) {
        return null;
    }
    $ticket['prices'] = ticket_prices($id);
    return $ticket;
}

function ticket_prices(int $ticketId): array
{
    $stmt = db()->prepare(
        'SELECT * FROM ticket_prices WHERE ticket_id = ? ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute([$ticketId]);
    return $stmt->fetchAll();
}

function ticket_price_find(int $priceId): ?array
{
    $stmt = db()->prepare('SELECT * FROM ticket_prices WHERE id = ? LIMIT 1');
    $stmt->execute([$priceId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * For tiered tickets, map gender to Guys/Girls price rows when those labels exist.
 */
function resolve_price_id_for_gender(array $ticket, string $gender, ?int $priceId = null): ?int
{
    if (($ticket['pricing_mode'] ?? '') !== 'tiered') {
        return $priceId;
    }

    $gender = strtolower(trim($gender));
    $want = $gender === 'male' ? 'guys' : ($gender === 'female' ? 'girls' : '');
    if ($want === '') {
        return $priceId;
    }

    $hasGenderedTiers = false;
    foreach ($ticket['prices'] ?? [] as $price) {
        $label = strtolower(trim((string) ($price['label'] ?? '')));
        if (
            $label === 'guys' || $label === 'girls'
            || str_contains($label, 'guys') || str_contains($label, 'girls')
        ) {
            $hasGenderedTiers = true;
        }
        if ($label === $want || str_contains($label, $want)) {
            // Force the server-selected tier when Guys/Girls mapping applies.
            return (int) $price['id'];
        }
    }

    // Non-Guys/Girls tier labels: keep the client-selected (still validated by resolve_ticket_amount).
    if (!$hasGenderedTiers) {
        return $priceId;
    }

    // Gendered tiers exist but this gender's row is missing — fail closed.
    throw new InvalidArgumentException('Ticket pricing is misconfigured for the selected guest type.');
}

function resolve_ticket_amount(array $ticket, ?int $priceId): array
{
    $prices = $ticket['prices'] ?? ticket_prices((int) $ticket['id']);
    if (!$prices) {
        throw new RuntimeException('Ticket has no price configured.');
    }

    if ($ticket['pricing_mode'] === 'tiered') {
        if (!$priceId) {
            throw new InvalidArgumentException('Please select a price option.');
        }
        foreach ($prices as $price) {
            if ((int) $price['id'] === $priceId) {
                return [
                    'price_id' => (int) $price['id'],
                    'price_label' => (string) $price['label'],
                    'amount' => (float) $price['amount'],
                ];
            }
        }
        throw new InvalidArgumentException('Invalid price option selected.');
    }

    $price = $prices[0];
    return [
        'price_id' => (int) $price['id'],
        'price_label' => (string) ($price['label'] ?: $ticket['title']),
        'amount' => (float) $price['amount'],
    ];
}

function ticket_save(array $data, array $priceRows, ?int $id = null): int
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        if ($id) {
            $stmt = $pdo->prepare(
                'UPDATE tickets SET title = ?, description = ?, pricing_mode = ?, sort_order = ?, is_active = ?, updated_at = NOW() WHERE id = ?'
            );
            $stmt->execute([
                $data['title'],
                $data['description'],
                $data['pricing_mode'],
                (int) $data['sort_order'],
                (int) $data['is_active'],
                $id,
            ]);
            $pdo->prepare('DELETE FROM ticket_prices WHERE ticket_id = ?')->execute([$id]);
            $ticketId = $id;
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO tickets (title, description, pricing_mode, sort_order, is_active) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $data['title'],
                $data['description'],
                $data['pricing_mode'],
                (int) $data['sort_order'],
                (int) $data['is_active'],
            ]);
            $ticketId = (int) $pdo->lastInsertId();
        }

        $ins = $pdo->prepare(
            'INSERT INTO ticket_prices (ticket_id, label, amount, sort_order) VALUES (?, ?, ?, ?)'
        );
        foreach ($priceRows as $i => $row) {
            $ins->execute([
                $ticketId,
                $row['label'],
                money_string($row['amount']),
                $i + 1,
            ]);
        }
        $pdo->commit();
        return $ticketId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function ticket_delete(int $id): void
{
    $stmt = db()->prepare('SELECT COUNT(*) AS c FROM bookings WHERE ticket_id = ?');
    $stmt->execute([$id]);
    if ((int) ($stmt->fetch()['c'] ?? 0) > 0) {
        $upd = db()->prepare('UPDATE tickets SET is_active = 0, updated_at = NOW() WHERE id = ?');
        $upd->execute([$id]);
        return;
    }
    db()->prepare('DELETE FROM tickets WHERE id = ?')->execute([$id]);
}
