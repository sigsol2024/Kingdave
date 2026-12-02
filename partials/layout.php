<?php
/** @var string $title */
/** @var string $content */
/** @var string $bodyClass */
/** @var bool $showNav */
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($title) ?> — <?= e((string) config('app_name', 'Fight Night with Kingdav')) ?></title>
  <link rel="icon" href="<?= e(asset_url('assets/favicon.svg')) ?>" type="image/svg+xml" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Anton&family=Bebas+Neue&family=Montserrat:wght@400;500;600;700;800&family=Oswald:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="<?= e(asset_url('styles.css')) ?>" />
  <link rel="stylesheet" href="<?= e(asset_url('app.css')) ?>" />
</head>
<body class="<?= e(trim('app-page ' . $bodyClass)) ?>">
<?php if ($showNav): ?>
  <header class="site-nav is-scrolled" data-nav>
    <a class="nav-brand" href="<?= e(app_url('index.php')) ?>">KINGDAV <em>FIGHT NIGHT</em></a>
    <nav class="nav-links" aria-label="Primary">
      <a href="<?= e(app_url('index.php#tickets')) ?>">Tickets</a>
      <a class="nav-cta" href="<?= e(app_url('index.php#tickets')) ?>">Get Tickets</a>
    </nav>
  </header>
<?php endif; ?>
  <main class="app-main">
    <?= $content ?>
  </main>
  <footer class="site-footer">
    <div class="footer-inner">
      <div class="footer-brand">
        <strong>Fight Night with Kingdav</strong>
        <p>Powered by Wiseman Boxing.</p>
      </div>
      <div class="footer-meta">
        <p>December 20, 2026 · 4:00 PM</p>
        <p>No. 2 Medallion, Mopo Palm Beach, Lagos</p>
      </div>
    </div>
  </footer>
</body>
</html>
