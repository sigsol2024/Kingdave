<?php
/** @var string $title */
/** @var string $content */
/** @var array $admin */
/** @var string $active */

$nav = [
    ['key' => 'dashboard', 'label' => 'Overview', 'href' => admin_url('index.php'), 'section' => 'Main'],
    ['key' => 'bookings', 'label' => 'Bookings', 'href' => admin_url('bookings.php'), 'section' => 'Main'],
    ['key' => 'tickets', 'label' => 'Tickets', 'href' => admin_url('tickets.php'), 'section' => 'Catalog'],
    ['key' => 'settings', 'label' => 'Settings', 'href' => admin_url('settings.php'), 'section' => 'Integrations'],
    ['key' => 'gate', 'label' => 'Gate PIN', 'href' => admin_url('gate-pin.php'), 'section' => 'Security'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($title) ?> — Admin</title>
  <meta name="robots" content="noindex, nofollow, noarchive" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="<?= e(asset_url('admin/admin.css')) ?>" />
</head>
<body class="admin-body">
  <div class="admin-shell" data-admin-shell>
    <button class="admin-overlay" type="button" data-admin-close aria-label="Close menu"></button>

    <aside class="admin-sidebar" id="admin-sidebar" aria-label="Admin navigation">
      <div class="admin-sidebar-head">
        <div class="admin-brand">
          <p class="admin-brand-kicker">Admin</p>
          <p class="admin-brand-title">Kingdav</p>
        </div>
        <button class="admin-icon-btn admin-sidebar-close" type="button" data-admin-close aria-label="Close menu">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        </button>
      </div>

      <nav class="admin-nav-list">
        <?php
        $lastSection = null;
        foreach ($nav as $item):
          if ($lastSection !== $item['section']):
            $lastSection = $item['section'];
        ?>
          <p class="admin-nav-section"><?= e($item['section']) ?></p>
        <?php endif; ?>
          <a
            class="admin-nav-link <?= $active === $item['key'] ? 'is-active' : '' ?>"
            href="<?= e($item['href']) ?>"
          >
            <?php if ($item['key'] === 'dashboard'): ?>
              <svg class="admin-nav-ico" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 10.5L12 4l8 6.5V20a1 1 0 0 1-1 1h-5v-6H10v6H5a1 1 0 0 1-1-1v-9.5z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
            <?php elseif ($item['key'] === 'bookings'): ?>
              <svg class="admin-nav-ico" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 4h10a2 2 0 0 1 2 2v14l-7-3-7 3V6a2 2 0 0 1 2-2z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
            <?php elseif ($item['key'] === 'tickets'): ?>
              <svg class="admin-nav-ico" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 9a2 2 0 0 0 2-2V5h12v2a2 2 0 1 0 0 4v2a2 2 0 1 0 0 4v2H6v-2a2 2 0 1 0 0-4V9z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
            <?php elseif ($item['key'] === 'settings'): ?>
              <svg class="admin-nav-ico" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7z" stroke="currentColor" stroke-width="1.8"/><path d="M19.4 13.1a1.4 1.4 0 0 0 .28 1.54l.06.06a1.7 1.7 0 1 1-2.4 2.4l-.06-.06a1.4 1.4 0 0 0-1.54-.28 1.4 1.4 0 0 0-.85 1.28V18a1.7 1.7 0 1 1-3.4 0v-.1a1.4 1.4 0 0 0-.85-1.28 1.4 1.4 0 0 0-1.54.28l-.06.06a1.7 1.7 0 1 1-2.4-2.4l.06-.06a1.4 1.4 0 0 0 .28-1.54 1.4 1.4 0 0 0-1.28-.85H5a1.7 1.7 0 1 1 0-3.4h.1a1.4 1.4 0 0 0 1.28-.85 1.4 1.4 0 0 0-.28-1.54l-.06-.06a1.7 1.7 0 1 1 2.4-2.4l.06.06a1.4 1.4 0 0 0 1.54.28h.01A1.4 1.4 0 0 0 10.2 5.1V5a1.7 1.7 0 1 1 3.4 0v.1a1.4 1.4 0 0 0 .85 1.28h.01a1.4 1.4 0 0 0 1.54-.28l.06-.06a1.7 1.7 0 1 1 2.4 2.4l-.06.06a1.4 1.4 0 0 0-.28 1.54v.01a1.4 1.4 0 0 0 1.28.85H19a1.7 1.7 0 1 1 0 3.4h-.1a1.4 1.4 0 0 0-1.28.85z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/></svg>
            <?php else: ?>
              <svg class="admin-nav-ico" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="4" y="10" width="16" height="10" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M8 10V8a4 4 0 1 1 8 0v2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            <?php endif; ?>
            <span><?= e($item['label']) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>

      <div class="admin-sidebar-foot">
        <div class="admin-user">
          <strong><?= e((string) ($admin['email'] ?? 'Admin')) ?></strong>
          <span>Signed in</span>
        </div>
        <form method="post" action="<?= e(admin_url('logout.php')) ?>" class="admin-logout-form">
          <?= csrf_field() ?>
          <button class="admin-side-link is-logout" type="submit">Log out</button>
        </form>
      </div>
    </aside>

    <div class="admin-main">
      <header class="admin-topbar">
        <div class="admin-topbar-left">
          <button class="admin-menu-btn" type="button" data-admin-open aria-controls="admin-sidebar" aria-expanded="false" aria-label="Open menu">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
          </button>
          <h1><?= e($title) ?></h1>
        </div>
        <div class="admin-topbar-actions">
          <a class="admin-btn admin-btn-secondary admin-btn-sm" href="<?= e(app_url('index.php')) ?>" target="_blank" rel="noopener">View site</a>
        </div>
      </header>

      <main class="admin-content">
        <div class="admin-content-inner">
          <?php if ($dbFlash = flash('db')): ?>
            <div class="admin-alert admin-alert-success" role="status"><?= e($dbFlash) ?></div>
          <?php endif; ?>
          <?php if ($dbError = flash('db_error')): ?>
            <div class="admin-alert admin-alert-error" role="alert"><?= e($dbError) ?></div>
          <?php endif; ?>
          <?= $content ?>
        </div>
      </main>
    </div>
  </div>
  <script src="<?= e(asset_url('admin/admin.js')) ?>"></script>
</body>
</html>
