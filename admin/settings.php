<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/bootstrap.php';
$admin = require_admin();

$probe = null;
$error = null;
$message = null;

if (request_method() === 'POST') {
    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        $error = 'Invalid session. Please try again.';
    } else {
        $action = post_string('action');
        if ($action === 'test_bachs') {
            $probe = bachs_probe_connection();
            if ($probe['ok']) {
                $message = $probe['message'];
            } else {
                $error = $probe['message'];
            }
        } else {
            $error = 'Unknown action.';
        }
    }
}

$mode = bachs_mode();
$keyHint = bachs_secret_key_hint();
$baseUrl = bachs_base_url();
$webhookUrl = app_url('api/webhooks/bachs.php');
$webhookSecret = trim((string) config('bachs.webhook_secret', ''));
$webhookHint = $webhookSecret === ''
    ? '(empty)'
    : (str_starts_with($webhookSecret, 'whsec_')
        ? 'whsec_…' . substr($webhookSecret, -4)
        : 'set (' . strlen($webhookSecret) . ' chars)');
$appUrl = (string) config('app_url', '');

ob_start();
?>
<div class="admin-page-head">
  <div>
    <h2>Settings</h2>
    <p>Copy the Bachs webhook URL and verify the API key your server is actually using.</p>
  </div>
</div>

<?php if ($error): ?><div class="admin-alert admin-alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<?php if ($message): ?><div class="admin-alert admin-alert-success" role="status"><?= e($message) ?></div><?php endif; ?>

<div class="admin-panel">
  <div class="admin-panel-head">
    <h3>Bachs webhook</h3>
  </div>
  <p class="admin-muted" style="margin:0 0 1rem;">Paste this into Bachs Developer Portal → Webhooks as the endpoint URL.</p>
  <div class="admin-copy-row">
    <code class="admin-copy-value" id="webhook-url"><?= e($webhookUrl) ?></code>
    <button type="button" class="admin-btn admin-btn-secondary admin-btn-sm" data-copy="#webhook-url">Copy</button>
  </div>
  <dl class="admin-detail-grid" style="margin-top:1.25rem;">
    <div class="admin-detail-row">
      <dt>Signing secret in config</dt>
      <dd><?= e($webhookHint) ?></dd>
    </div>
    <div class="admin-detail-row">
      <dt>Events to subscribe</dt>
      <dd>collection.succeeded, checkout.completed, checkout.expired, refund.paid</dd>
    </div>
  </dl>
</div>

<div class="admin-panel">
  <div class="admin-panel-head">
    <h3>Bachs API connection</h3>
    <span class="admin-status <?= $mode === 'live' ? 'admin-status-paid' : 'admin-status-pending' ?>">
      <?= e($mode) ?>
    </span>
  </div>

  <dl class="admin-detail-grid">
    <div class="admin-detail-row">
      <dt>Mode (config)</dt>
      <dd><code><?= e($mode) ?></code> → <?= e($baseUrl) ?></dd>
    </div>
    <div class="admin-detail-row">
      <dt>Secret key (config)</dt>
      <dd><code><?= e($keyHint) ?></code></dd>
    </div>
    <div class="admin-detail-row">
      <dt>app_url</dt>
      <dd><code><?= e($appUrl !== '' ? $appUrl : '(empty — using request host)') ?></code></dd>
    </div>
    <div class="admin-detail-row">
      <dt>Where keys are loaded</dt>
      <dd><code>config/config.php</code> — not <code>.env</code>. Hosting “ENV” vars are ignored unless you paste them into that file.</dd>
    </div>
  </dl>

  <?php if ($probe !== null): ?>
    <div class="admin-alert <?= $probe['ok'] ? 'admin-alert-success' : 'admin-alert-error' ?>" style="margin-top:1rem;" role="status">
      <strong><?= $probe['ok'] ? 'Pass' : 'Fail' ?></strong>
      <?php if ((int) $probe['http_status'] > 0): ?>
        · HTTP <?= (int) $probe['http_status'] ?>
      <?php endif; ?>
      <div style="margin-top:0.35rem;"><?= e($probe['message']) ?></div>
      <?php if ($probe['detail'] !== ''): ?>
        <div class="admin-muted" style="margin-top:0.45rem;"><?= e($probe['detail']) ?></div>
      <?php endif; ?>
      <?php if (!$probe['key_env_match']): ?>
        <div style="margin-top:0.45rem;"><strong>Mode / key mismatch</strong> — sandbox keys only work with sandbox mode, live keys only with live mode.</div>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <form method="post" class="admin-actions" style="margin-top:1.25rem;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="test_bachs" />
    <button class="admin-btn admin-btn-magenta" type="submit">Test Bachs connection</button>
  </form>
  <p class="admin-muted" style="margin:0.85rem 0 0;">
    Runs a signed GET to Bachs from this server with the key in <code>config.php</code>.
    A 401 almost always means wrong key, wrong mode, or the key was never written into that file.
  </p>
</div>
<?php
render_admin('Settings', ob_get_clean(), 'settings');
