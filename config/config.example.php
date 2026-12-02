<?php
/**
 * Copy this file to config.php on the server and fill in real values.
 * config.php is gitignored — never commit live secrets.
 *
 * Generate admin_entry_pin_hash (use a 6–12 digit PIN):
 *   php -r "echo password_hash('YOUR_PIN', PASSWORD_DEFAULT), PHP_EOL;"
 *
 * Generate admin_path (24+ lowercase alphanumeric), e.g.:
 *   php -r "echo substr(bin2hex(random_bytes(16)), 0, 24), PHP_EOL;"
 */
return [
    'app_name' => 'Fight Night with Kingdav',
    'app_url' => 'https://example.com', // no trailing slash — set real HTTPS URL in production

    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'events_booking',
        'user' => 'db_user',
        'pass' => 'db_password',
        'charset' => 'utf8mb4',
    ],

    'bachs' => [
        'mode' => 'sandbox', // sandbox | live
        'secret_key' => 'sk_sandbox_xxxxxxxx',
        'webhook_secret' => 'whsec_xxxxxxxx',
        // Optional: restrict corridors. Leave empty array to use account defaults.
        'payment_method_types' => ['NGN_CARD', 'NGN_BANK_TRANSFER'],
        'checkout_expires_minutes' => 60,
        // Minutes after booking create before a follow-up “complete payment” reminder.
        'incomplete_reminder_minutes' => 20,
    ],

    'mail' => [
        'from_email' => 'noreply@example.com',
        'from_name' => 'Fight Night with Kingdav',
        'admin_notify_email' => 'admin@example.com',
        // Optional SMTP (leave host empty to use PHP mail())
        'smtp_host' => '',
        'smtp_port' => 587,
        'smtp_user' => '',
        'smtp_pass' => '',
        'smtp_encryption' => 'tls', // tls | ssl | ''
    ],

    // One-time setup-admin.php only. Never reuse for cron.
    'setup_key' => 'change-me-to-a-long-random-string',

    // Cron / maintenance auth (header X-Cron-Key or POST/GET key). Separate from setup_key.
    'cron_key' => 'change-me-to-a-different-long-random-string',

    // Obscure admin URL segment: 24–64 chars [a-z0-9]. Must match nginx rewrite. Not "admin".
    'admin_path' => 'replacewith24charlowercasexx',

    // bcrypt hash of the admin entry PIN (unlocks login form only; does not replace password).
    // Leave empty until you paste a real password_hash() result (must be a full $2y$… string).
    'admin_entry_pin_hash' => '',

    // Reserved for future HMAC link signing; booking access uses opaque access_token today.
    'app_secret' => 'change-me-to-another-long-random-string',

    'currency' => 'NGN',
    'min_age' => 18,
];
