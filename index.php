<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/bootstrap.php';
$ticketCardsHtml = render_landing_ticket_cards();
$appName = (string) config('app_name', 'Fight Night with Kingdav');
$ogImage = asset_url('assets/og-fight-night.svg');
$hasPortrait = is_file(__DIR__ . '/assets/kingdav-portrait.jpg');
$hasPromo = is_file(__DIR__ . '/assets/kingdav-promo.jpg');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Fight Night with Kingdav | December 20, 2026 | Lagos</title>
  <meta name="description" content="Join Fight Night with Kingdav, powered by Wiseman Boxing, on December 20, 2026, at Mopo Palm Beach, Lagos. Explore ticket packages and secure your place." />
  <meta property="og:title" content="Fight Night with Kingdav | December 20, 2026 | Lagos" />
  <meta property="og:description" content="Join Fight Night with Kingdav, powered by Wiseman Boxing, on December 20, 2026, at Mopo Palm Beach, Lagos. Explore ticket packages and secure your place." />
  <meta property="og:type" content="website" />
  <meta property="og:image" content="<?= e($ogImage) ?>" />
  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:title" content="Fight Night with Kingdav | December 20, 2026 | Lagos" />
  <meta name="twitter:description" content="Join Fight Night with Kingdav, powered by Wiseman Boxing, on December 20, 2026, at Mopo Palm Beach, Lagos." />
  <meta name="twitter:image" content="<?= e($ogImage) ?>" />
  <link rel="icon" href="<?= e(asset_url('assets/favicon.svg')) ?>" type="image/svg+xml" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Anton&family=Bebas+Neue&family=Montserrat:wght@400;500;600;700;800&family=Oswald:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="<?= e(asset_url('styles.css')) ?>" />
</head>
<body>
  <header class="site-nav" data-nav>
    <a class="nav-brand" href="#top">KINGDAV <em>FIGHT NIGHT</em></a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" data-nav-toggle>
      <span class="sr-only">Menu</span>
      <span></span><span></span><span></span>
    </button>
    <nav class="nav-links" id="primary-nav" aria-label="Primary" data-nav-panel>
      <a href="#top">Home</a>
      <a href="#kingdav">Kingdav</a>
      <a href="#event">Event</a>
      <a href="#tickets">Tickets</a>
      <a href="#venue">Venue</a>
      <a class="nav-cta" href="#tickets">Get Tickets</a>
    </nav>
  </header>

  <main id="top">
    <section class="hero" aria-label="Fight Night hero">
      <div class="hero-media" aria-hidden="true">
        <img class="hero-image" src="<?= e(asset_url('assets/hero-kingdav.jpg')) ?>" alt="Kingdav" width="1800" height="1200" />
        <div class="hero-wash"></div>
      </div>

      <div class="hero-shell">
        <p class="hero-presented">Powered by Wiseman Boxing</p>
        <h1>
          <span class="hero-line hero-line--soft">Fight Night</span>
          <span class="hero-line hero-line--hard">with Kingdav</span>
        </h1>
        <p class="hero-motto">The Fight. The Passion. The Legacy.</p>
        <p class="hero-lead">An unforgettable night of boxing, entertainment and championship energy as Kingdav steps into the ring.</p>

        <div class="hero-actions">
          <a class="btn btn-primary" href="#tickets">Get Your Ticket</a>
          <a class="btn btn-ghost" href="#event">Explore the Event</a>
        </div>

        <div class="hero-bar hero-bar--desktop" aria-label="Event details">
          <div><span>Date</span><strong>20 Dec 2026</strong></div>
          <div><span>Time</span><strong>4:00 PM</strong></div>
          <div><span>Venue</span><strong>Mopo Palm Beach, Lagos</strong></div>
        </div>

        <div class="countdown" data-countdown="2026-12-20T16:00:00+01:00" aria-label="Countdown to Fight Night">
          <div class="countdown-item"><span data-days>00</span><small>Days</small></div>
          <div class="countdown-item"><span data-hours>00</span><small>Hours</small></div>
          <div class="countdown-item"><span data-mins>00</span><small>Mins</small></div>
          <div class="countdown-item"><span data-secs>00</span><small>Secs</small></div>
        </div>
      </div>
    </section>

    <section class="section section-event-meta" aria-label="Event details">
      <div class="section-inner">
        <div class="hero-bar hero-bar--mobile">
          <div><span>Date</span><strong>20 Dec 2026</strong></div>
          <div><span>Time</span><strong>4:00 PM</strong></div>
          <div><span>Venue</span><strong>Mopo Palm Beach, Lagos</strong></div>
        </div>
      </div>
    </section>

    <section class="section section-kingdav" id="kingdav">
      <div class="section-inner kingdav-grid">
        <figure class="kingdav-photo">
          <?php if ($hasPortrait): ?>
            <img src="<?= e(asset_url('assets/kingdav-portrait.jpg')) ?>" alt="Kingdav" width="720" height="900" loading="lazy" />
          <?php else: ?>
            <div class="photo-slot" role="img" aria-label="Kingdav portrait placeholder">
              <span>KINGDAV</span>
              <small>Add assets/kingdav-portrait.jpg</small>
            </div>
          <?php endif; ?>
        </figure>
        <div class="kingdav-copy">
          <p class="kicker">Meet Kingdav</p>
          <h2>
            <span class="title-main">Born to fight.<br />Driven to win.</span>
            <span class="title-sub">Destined for greatness.</span>
          </h2>
          <p class="pull">Kingdav — The Fight. The Passion. The Legacy.</p>
          <div class="bio">
            <p>Kingdav is more than a boxer; he is a symbol of courage, discipline, determination and the relentless pursuit of greatness.</p>
            <p>Driven by passion and fuelled by an unbreakable fighting spirit, Kingdav steps into the ring with one mission: to make every fight count.</p>
            <p>His journey represents hard work, resilience and the belief that champions are not made by chance but through sacrifice, consistency and an unyielding desire to succeed.</p>
            <p>Every punch tells a story. Every fight builds a legacy.</p>
          </div>
          <p class="stamp">No Fear. No Limits. No Retreat.</p>
        </div>
      </div>
    </section>

    <section class="section section-event" id="event">
      <div class="section-inner event-layout">
        <div class="event-copy">
          <p class="kicker">The Event</p>
          <h2>One night. One ring.<br />Unforgettable energy.</h2>
          <p>Get ready for Fight Night with Kingdav, powered by Wiseman Boxing. Join fight enthusiasts, supporters, VIP guests and entertainment lovers for a night built around courage, discipline and the fighting spirit.</p>
          <ul class="event-facts">
            <li><span>Event</span><strong>Fight Night with Kingdav</strong></li>
            <li><span>Promoter</span><strong>Wiseman Boxing</strong></li>
            <li><span>Date</span><strong>December 20, 2026</strong></li>
            <li><span>Time</span><strong>4:00 PM</strong></li>
            <li><span>Venue</span><strong>No. 2 Medallion, Mopo Palm Beach, Lagos</strong></li>
          </ul>
        </div>
        <figure class="event-visual">
          <?php if ($hasPromo): ?>
            <img src="<?= e(asset_url('assets/kingdav-promo.jpg')) ?>" alt="" loading="lazy" />
          <?php else: ?>
            <img src="<?= e(asset_url('assets/event-ring.jpg')) ?>" alt="Boxing ring ready for fight night" loading="lazy" />
          <?php endif; ?>
        </figure>
      </div>
    </section>

    <section class="section section-tickets" id="tickets">
      <div class="section-inner">
        <div class="tickets-head">
          <div>
            <p class="kicker">Tickets</p>
            <h2>Choose your Fight Night experience</h2>
          </div>
          <p class="tickets-intro">Secure your place for an unforgettable night of boxing and entertainment. Prices update live from the booking system.</p>
        </div>

        <div class="ticket-layout" id="ticket-layout" data-tickets-root data-tickets-ready="1">
          <?= $ticketCardsHtml ?>
        </div>

        <aside class="ticket-help" id="contact">
          <div>
            <h3>Need help with a reservation?</h3>
            <p>Call the team directly for tables and group bookings.</p>
          </div>
          <div class="ticket-help-phones">
            <a href="tel:08164279387">0816 427 9387</a>
            <a href="tel:08036714095">0803 671 4095</a>
          </div>
        </aside>
      </div>
    </section>

    <section class="section section-experience" id="experience">
      <div class="experience-media" aria-hidden="true">
        <img src="<?= e(asset_url('assets/experience-gloves.jpg')) ?>" alt="" loading="lazy" />
        <div class="experience-wash"></div>
      </div>
      <div class="section-inner experience-panel">
        <p class="kicker">The Experience</p>
        <h2>More than a fight.<br />It’s an experience.</h2>
        <p>Fight Night with Kingdav brings together the energy of boxing, the passion of supporters and the atmosphere of a major live event. Whether you’re ringside, at a premium table, or here to support Kingdav — this is a night to be part of.</p>
      </div>
    </section>

    <section class="section section-venue" id="venue">
      <div class="venue-media" aria-hidden="true">
        <img src="<?= e(asset_url('assets/venue-palm-beach.jpg')) ?>" alt="" loading="lazy" />
        <div class="venue-wash"></div>
      </div>
      <div class="section-inner venue-panel">
        <p class="kicker">Venue</p>
        <h2>Where the action happens</h2>
        <p class="venue-name"><?= e($appName) ?></p>
        <ul class="venue-list">
          <li>December 20, 2026</li>
          <li>4:00 PM</li>
          <li>No. 2 Medallion, Mopo Palm Beach, Lagos</li>
        </ul>
        <div class="venue-actions">
          <a class="btn btn-primary" href="#tickets">Get Your Tickets Now</a>
          <a class="btn btn-ghost" href="https://www.google.com/maps/search/?api=1&query=No.+2+Medallion+Mopo+Palm+Beach+Lagos" target="_blank" rel="noopener noreferrer">Get Directions</a>
        </div>
      </div>
    </section>

    <section class="section section-finale" id="finale">
      <div class="finale-media" aria-hidden="true">
        <img src="<?= e(asset_url('assets/finale-kingdav.jpg')) ?>" alt="" loading="lazy" />
        <div class="finale-wash"></div>
      </div>
      <div class="section-inner finale-inner">
        <h2>The ring is ready.<br />Are you?</h2>
        <p>Be part of the excitement. Join Kingdav for a night of boxing, passion and unforgettable moments.</p>
        <a class="btn btn-primary btn-lg" href="#tickets">Secure Your Ticket</a>
      </div>
    </section>

    <section class="section section-sponsors" id="sponsors">
      <div class="section-inner">
        <p class="kicker">Supporters</p>
        <h2 class="sponsors-title">Sponsors &amp; Partners</h2>
        <ul class="sponsor-strip">
          <li>
            <img src="<?= e(asset_url('assets/sponsor-signature-solutions.png')) ?>" alt="Signature Solutions" width="220" height="90" loading="lazy" />
          </li>
          <li>
            <img src="<?= e(asset_url('assets/sponsor-woodland-estates.png')) ?>" alt="Woodland Estates" width="270" height="90" loading="lazy" />
          </li>
          <li>
            <img src="<?= e(asset_url('assets/sponsor-elite-branding.png')) ?>" alt="Elite Branding Limited" width="245" height="90" loading="lazy" />
          </li>
          <li>
            <img src="<?= e(asset_url('assets/sponsor-kle-group.png')) ?>" alt="KLE Group" width="190" height="90" loading="lazy" />
          </li>
          <li class="is-partner">
            <span class="sponsor-text-mark">Wiseman Boxing</span>
          </li>
        </ul>
      </div>
    </section>
  </main>

  <footer class="site-footer" id="footer">
    <div class="footer-inner">
      <div class="footer-brand">
        <strong>Fight Night with Kingdav</strong>
        <p>Powered by Wiseman Boxing.</p>
      </div>
      <div class="footer-meta">
        <p>December 20, 2026 · 4:00 PM</p>
        <p>No. 2 Medallion, Mopo Palm Beach, Lagos</p>
      </div>
      <div class="footer-contact">
        <p>Enquiries &amp; Reservations</p>
        <a href="tel:08164279387">0816 427 9387</a>
        <a href="tel:08036714095">0803 671 4095</a>
      </div>
      <div class="footer-social">
        <p>Follow Kingdav</p>
        <div class="social-links">
          <a href="https://www.instagram.com/davkingman" target="_blank" rel="noopener noreferrer" aria-label="Instagram">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M7 3h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4zm5 4.5A4.5 4.5 0 1 0 16.5 12 4.5 4.5 0 0 0 12 7.5zm0 7.2A2.7 2.7 0 1 1 14.7 12 2.7 2.7 0 0 1 12 14.7zM17.8 6.9a1.05 1.05 0 1 0 1.05 1.05A1.05 1.05 0 0 0 17.8 6.9z"/></svg>
          </a>
          <a href="https://www.facebook.com/share/19AX8mfDZw/?mibextid=wwXIfr" target="_blank" rel="noopener noreferrer" aria-label="Facebook">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M14 9h3V6h-3c-2.2 0-4 1.8-4 4v2H7v3h3v7h3v-7h3l1-3h-4v-2c0-.6.4-1 1-1z"/></svg>
          </a>
          <a href="https://www.tiktok.com/@kingdav22?_r=1&_t=ZS-9Bs9zzEjXzV" target="_blank" rel="noopener noreferrer" aria-label="TikTok">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M16.5 4c.5 1.8 1.7 3.2 3.5 3.7v2.4c-1.3-.1-2.5-.5-3.5-1.2v5.6c0 3.2-2.6 5.8-5.8 5.8S5 17.7 5 14.5 7.6 8.7 10.8 8.7c.3 0 .6 0 .9.1v2.6a3.2 3.2 0 0 0-.9-.1 3.2 3.2 0 1 0 3.2 3.2V4h2.5z"/></svg>
          </a>
          <a href="https://www.youtube.com/@kingdavsuperstar" target="_blank" rel="noopener noreferrer" aria-label="YouTube">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M21.6 7.2a2.7 2.7 0 0 0-1.9-1.9C17.9 5 12 5 12 5s-5.9 0-7.7.3A2.7 2.7 0 0 0 2.4 7.2 28.4 28.4 0 0 0 2 12a28.4 28.4 0 0 0 .4 4.8 2.7 2.7 0 0 0 1.9 1.9C6.1 19 12 19 12 19s5.9 0 7.7-.3a2.7 2.7 0 0 0 1.9-1.9A28.4 28.4 0 0 0 22 12a28.4 28.4 0 0 0-.4-4.8zM10 15.2V8.8L15.5 12 10 15.2z"/></svg>
          </a>
        </div>
      </div>
    </div>
    <p class="footer-legal">&copy; <?= date('Y') ?> Fight Night with Kingdav. All rights reserved.</p>
  </footer>

  <script src="<?= e(asset_url('script.js')) ?>" defer></script>
</body>
</html>
