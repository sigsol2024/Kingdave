<?php

declare(strict_types=1);

/**
 * Server-side admin PIN/login attempt log (not session-backed).
 */
return [
    'id' => '2026_04_02_admin_gate_attempts',
    'description' => 'Create admin_gate_attempts table for durable PIN/login rate limits',
    'up' => static function (PDO $pdo): void {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `admin_gate_attempts` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `kind` VARCHAR(32) NOT NULL,
                `ip_address` VARCHAR(45) NOT NULL,
                `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `admin_gate_attempts_lookup` (`kind`, `ip_address`, `attempted_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    },
];
