<?php

declare(strict_types=1);

/**
 * Track webhook processing outcome so unknown-booking events can be reconciled.
 */
return [
    'id' => '2026_04_02_webhook_event_outcome',
    'description' => 'Add webhook_events.outcome and outcome_note for recoverable reconciliation',
    'up' => static function (PDO $pdo): void {
        if (!DatabaseAutoMigrate::tableExists($pdo, 'webhook_events')) {
            return;
        }

        DatabaseAutoMigrate::ensureColumn(
            $pdo,
            'webhook_events',
            'outcome',
            "`outcome` VARCHAR(32) NOT NULL DEFAULT 'processed' AFTER `event_type`"
        );
        DatabaseAutoMigrate::ensureColumn(
            $pdo,
            'webhook_events',
            'outcome_note',
            '`outcome_note` VARCHAR(255) NULL DEFAULT NULL AFTER `outcome`'
        );
        DatabaseAutoMigrate::ensureIndex(
            $pdo,
            'webhook_events',
            'webhook_events_outcome_idx',
            'INDEX `webhook_events_outcome_idx` (`outcome`)'
        );
    },
];
