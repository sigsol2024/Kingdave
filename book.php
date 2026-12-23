<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/bootstrap.php';

$ticketId = (int) ($_GET['ticket_id'] ?? $_POST['ticket_id'] ?? 0);
$ticket = $ticketId ? ticket_find($ticketId, true) : null;
$error = null;
$cancelled = isset($_GET['cancelled']);
$minAge = (int) config('min_age', 18);

if (!$ticket) {
    $error = 'That ticket is unavailable. Please choose another from the event page.';
}

if ($ticket && request_method() === 'POST') {
    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        $error = 'Invalid session. Please try again.';
    } else {
        try {
            $fullName = post_string('full_name');
            $email = post_string('email');
            $phone = post_string('phone');
            $gender = strtolower(post_string('gender'));
            $ageConfirmed = isset($_POST['age_confirmed']);
            $priceId = (int) ($_POST['price_id'] ?? 0) ?: null;

            // Spam trap: real visitors never see or fill this hidden field.
            if (post_string('website') !== '') {
                throw new InvalidArgumentException('Could not submit your booking. Please try again.');
            }

            if ($fullName === '' || $email === '' || $phone === '') {
                throw new InvalidArgumentException('Please complete all required fields.');
            }
            // Names are emailed back to the buyer — block links/markup used by spam bots.
            if (
                mb_strlen($fullName) > 100
                || preg_match('~[<>@/\\\\]|https?:|www\.|\w\.(com|net|org|cc|ru|xyz|io|info|biz)\b~i', $fullName)
            ) {
                throw new InvalidArgumentException('Enter your real full name (no links or email addresses).');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Enter a valid email address.');
            }
            if (!in_array($gender, ['male', 'female'], true)) {
                throw new InvalidArgumentException('Select your gender.');
            }
            if (!$ageConfirmed) {
                throw new InvalidArgumentException('Confirm that you are ' . $minAge . ' or older to continue.');
            }

            $phoneNormalized = normalize_phone_e164($phone);
            $phoneDigits = preg_replace('/\D+/', '', $phoneNormalized) ?? '';
            if (strlen($phoneDigits) < 10 || strlen($phoneDigits) > 15) {
                throw new InvalidArgumentException('Enter a valid phone number (e.g. 08012345678).');
            }

            // Limit how many bookings one IP can start per hour (generous for shared networks).
            $throttle = admin_gate_throttle_check('booking_start', 8, 3600);
            if (!$throttle['allowed']) {
                throw new InvalidArgumentException('Too many booking attempts. Please wait a while and try again.');
            }
            admin_gate_throttle_hit('booking_start', 3600);

            $priceId = resolve_price_id_for_gender($ticket, $gender, $priceId);
            $resolved = resolve_ticket_amount($ticket, $priceId);
            $guestPayload = [
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phoneNormalized,
                'date_of_birth' => null,
                'gender' => $gender,
                'age_confirmed' => 1,
                'price_id' => $resolved['price_id'],
                'price_label' => $resolved['price_label'],
                'amount' => $resolved['amount'],
                'currency' => (string) config('currency', 'NGN'),
            ];

            // Resume an unfinished booking for the same email + ticket instead of stacking duplicates.
            $open = booking_find_open_for_email_ticket($email, (int) $ticket['id']);
            if ($open) {
                $open = booking_expire_if_stale($open);
            }

            if ($open && in_array(($open['status'] ?? ''), ['pending', 'processing'], true)) {
                booking_update_guest_details((int) $open['id'], $guestPayload);
                $booking = booking_find_by_id((int) $open['id']);
                if (!$booking) {
                    throw new RuntimeException('Could not resume your previous booking.');
                }

                $amountChanged = !amounts_match((string) $open['amount'], (string) $resolved['amount']);
                $needsFreshCheckout = $amountChanged || !booking_is_checkout_open($booking);

                try {
                    if ($needsFreshCheckout) {
                        $booking = booking_start_or_refresh_checkout($booking, true);
                    }
                } catch (Throwable $e) {
                    booking_set_status((int) $booking['id'], 'failed');
                    throw $e;
                }

                if (empty($booking['incomplete_notified_at'])) {
                    send_incomplete_booking_email($booking, 'initial');
                }
                $checkoutUrl = (string) ($booking['bachs_checkout_url'] ?? '');
                if ($checkoutUrl === '') {
                    $booking = booking_start_or_refresh_checkout($booking, true);
                    $checkoutUrl = (string) ($booking['bachs_checkout_url'] ?? '');
                }
                redirect($checkoutUrl);
            }

            $booking = booking_create([
                'ticket_id' => (int) $ticket['id'],
                'ticket_title' => $ticket['title'],
                'price_id' => $resolved['price_id'],
                'price_label' => $resolved['price_label'],
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phoneNormalized,
                'date_of_birth' => null,
                'gender' => $gender,
                'age_confirmed' => 1,
                'amount' => $resolved['amount'],
                'currency' => (string) config('currency', 'NGN'),
            ]);

            try {
                $booking = booking_start_or_refresh_checkout($booking, false);
            } catch (Throwable $e) {
                booking_set_status((int) $booking['id'], 'failed');
                throw $e;
            }

            // Immediate “finish payment” email so leaving checkout is recoverable.
            send_incomplete_booking_email($booking, 'initial');
            redirect((string) $booking['bachs_checkout_url']);
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

$isTiered = $ticket && ($ticket['pricing_mode'] ?? '') === 'tiered';
$singleAmount = $ticket ? format_ngn($ticket['prices'][0]['amount'] ?? 0) : '';

ob_start();
?>
<section class="app-shell">
  <div class="app-card">
    <p class="eyebrow">Fight Night booking</p>
    <h1><?= $ticket ? e($ticket['title']) : 'Ticket unavailable' ?></h1>
    <?php if ($ticket): ?>
      <p><?= e((string) $ticket['description']) ?></p>
      <div class="booking-note" role="note">
        <strong>Before you pay</strong>
        <p>Your ticket is issued after successful payment. Double-check your details — they are verified at the gate. Tickets are non-transferable and non-refundable.</p>
      </div>
    <?php endif; ?>

    <?php if ($cancelled): ?>
      <div class="alert info">Checkout was cancelled. You can try again below.</div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($ticket): ?>
      <div class="booking-timeline" id="booking-timeline" data-step="1" aria-label="Booking progress">
        <div class="booking-timeline-line" aria-hidden="true">
          <span class="booking-timeline-progress" id="booking-timeline-progress"></span>
        </div>
        <div class="booking-timeline-steps">
          <div class="booking-timeline-step is-active" data-step-indicator="1">
            <span class="booking-timeline-dot" aria-hidden="true">1</span>
            <strong>Details</strong>
            <small>Your info</small>
          </div>
          <div class="booking-timeline-step" data-step-indicator="2">
            <span class="booking-timeline-dot" aria-hidden="true">2</span>
            <strong>Review</strong>
            <small>Confirm</small>
          </div>
          <div class="booking-timeline-step" data-step-indicator="3">
            <span class="booking-timeline-dot" aria-hidden="true">3</span>
            <strong>Pay</strong>
            <small>Checkout</small>
          </div>
        </div>
      </div>

      <form method="post" class="form-grid" id="booking-form" style="margin-top:1.15rem;">
        <?= csrf_field() ?>
        <input type="hidden" name="ticket_id" value="<?= (int) $ticket['id'] ?>" />
        <div aria-hidden="true" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;">
          <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off" value="" /></label>
        </div>

        <div class="booking-panel is-active" data-booking-step="1">
          <div class="form-grid two">
            <label>Full name
              <input type="text" name="full_name" id="full_name" required autocomplete="name" value="<?= e(post_string('full_name')) ?>" />
            </label>
            <label>Email
              <input type="email" name="email" id="email" required autocomplete="email" value="<?= e(post_string('email')) ?>" />
            </label>
          </div>

          <div class="form-grid two">
            <label>Phone
              <input type="tel" name="phone" id="phone" required autocomplete="tel" inputmode="tel" placeholder="08012345678" value="<?= e(post_string('phone')) ?>" />
            </label>
            <label>Gender
              <select name="gender" id="gender" required>
                <option value="">Select</option>
                <option value="male" <?= post_string('gender') === 'male' ? 'selected' : '' ?>>Male</option>
                <option value="female" <?= post_string('gender') === 'female' ? 'selected' : '' ?>>Female</option>
              </select>
            </label>
          </div>

          <div class="form-grid two">
            <?php if ($isTiered): ?>
              <label>Ticket option
                <select name="price_id" id="price_id" required>
                  <option value="">Select</option>
                  <?php foreach ($ticket['prices'] as $price): ?>
                    <option
                      value="<?= (int) $price['id'] ?>"
                      data-label="<?= e(strtolower((string) $price['label'])) ?>"
                      data-amount="<?= e(format_ngn($price['amount'])) ?>"
                      <?= (string) ($_POST['price_id'] ?? '') === (string) $price['id'] ? 'selected' : '' ?>
                    >
                      <?= e($price['label']) ?> — <?= e(format_ngn($price['amount'])) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <span class="field-hint">Male selects Guys · Female selects Girls automatically.</span>
              </label>
            <?php else: ?>
              <div>
                <div class="amount-label">Amount</div>
                <div class="price-preview" id="single-amount"><?= e($singleAmount) ?></div>
              </div>
            <?php endif; ?>
          </div>

          <label class="age-confirm">
            <input type="checkbox" name="age_confirmed" id="age_confirmed" value="1" required <?= isset($_POST['age_confirmed']) ? 'checked' : '' ?> />
            <span>I am <?= (int) $minAge ?> or older</span>
          </label>

          <div class="form-actions">
            <button class="btn btn-primary" type="button" id="review-booking-btn">Next: Review</button>
            <a class="btn btn-ghost" href="<?= e(app_url('index.php#tickets')) ?>">Back to tickets</a>
          </div>
        </div>

        <div class="booking-panel" data-booking-step="2" hidden>
          <div class="booking-review">
            <div class="booking-total-card">
              <div class="booking-total-card-copy">
                <span>Total due</span>
                <p>Payable now via Bachs checkout</p>
              </div>
              <strong id="preview-amount"><?= e($singleAmount ?: '—') ?></strong>
            </div>

            <div class="booking-review-columns">
              <article class="booking-card">
                <header class="booking-card-head">
                  <span class="booking-card-icon" aria-hidden="true">G</span>
                  <div>
                    <p class="booking-card-label">Guest</p>
                    <h3 id="preview-name">—</h3>
                  </div>
                </header>
                <div class="booking-card-body booking-card-body-2">
                  <div>
                    <span>Gender</span>
                    <strong id="preview-gender">—</strong>
                  </div>
                  <div>
                    <span>Age</span>
                    <strong id="preview-age">—</strong>
                  </div>
                </div>
              </article>

              <article class="booking-card booking-card-ticket">
                <header class="booking-card-head">
                  <span class="booking-card-icon" aria-hidden="true">T</span>
                  <div>
                    <p class="booking-card-label">Ticket</p>
                    <h3 id="preview-ticket-title"><?= e($ticket['title']) ?></h3>
                  </div>
                </header>
                <div class="booking-card-body">
                  <div>
                    <span>Option</span>
                    <strong id="preview-tier">Standard</strong>
                  </div>
                </div>
              </article>

              <article class="booking-card">
                <header class="booking-card-head">
                  <span class="booking-card-icon" aria-hidden="true">E</span>
                  <div>
                    <p class="booking-card-label">Email</p>
                    <h3 id="preview-email">—</h3>
                  </div>
                </header>
              </article>

              <article class="booking-card">
                <header class="booking-card-head">
                  <span class="booking-card-icon" aria-hidden="true">P</span>
                  <div>
                    <p class="booking-card-label">Phone</p>
                    <h3 id="preview-phone">—</h3>
                  </div>
                </header>
              </article>
            </div>

            <div class="form-actions booking-review-actions">
              <button class="btn btn-primary" type="submit" id="confirm-pay-btn">Confirm &amp; pay</button>
              <button class="btn btn-ghost" type="button" id="preview-edit-btn">Back to details</button>
            </div>
          </div>
        </div>
      </form>
    <?php else: ?>
      <div class="form-actions">
        <a class="btn btn-primary" href="<?= e(app_url('index.php#tickets')) ?>">View tickets</a>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php if ($ticket): ?>
<script>
(function () {
  var form = document.getElementById('booking-form');
  var gender = document.getElementById('gender');
  var priceSelect = document.getElementById('price_id');
  var ageConfirmed = document.getElementById('age_confirmed');
  var reviewBtn = document.getElementById('review-booking-btn');
  var editBtn = document.getElementById('preview-edit-btn');
  var step1 = document.querySelector('[data-booking-step="1"]');
  var step2 = document.querySelector('[data-booking-step="2"]');
  var timeline = document.getElementById('booking-timeline');
  var progress = document.getElementById('booking-timeline-progress');
  var indicators = document.querySelectorAll('[data-step-indicator]');
  var ticketTitle = <?= json_encode((string) $ticket['title'], JSON_UNESCAPED_UNICODE) ?>;
  var isTiered = <?= $isTiered ? 'true' : 'false' ?>;
  var singleAmount = <?= json_encode($singleAmount, JSON_UNESCAPED_UNICODE) ?>;
  var minAge = <?= (int) $minAge ?>;

  function syncTierFromGender() {
    if (!priceSelect || !gender) return;
    var g = gender.value;
    var want = g === 'male' ? 'guys' : (g === 'female' ? 'girls' : '');
    if (!want) return;
    var options = Array.prototype.slice.call(priceSelect.options);
    var match = options.find(function (opt) {
      var label = (opt.getAttribute('data-label') || opt.textContent || '').toLowerCase();
      return label === want || label.indexOf(want) !== -1;
    });
    if (match) priceSelect.value = match.value;
  }

  if (gender) {
    gender.addEventListener('change', syncTierFromGender);
    if (gender.value) syncTierFromGender();
  }

  function selectedTier() {
    if (!isTiered || !priceSelect || !priceSelect.selectedOptions.length) return 'Single ticket';
    var opt = priceSelect.selectedOptions[0];
    if (!opt || !opt.value) return 'Select an option';
    return opt.textContent.replace(/\s+—.*$/, '').trim() || 'Ticket option';
  }

  function selectedAmount() {
    if (isTiered && priceSelect && priceSelect.selectedOptions.length) {
      var opt = priceSelect.selectedOptions[0];
      return opt && opt.value ? (opt.getAttribute('data-amount') || '—') : '—';
    }
    return singleAmount || '—';
  }

  function fillPreview() {
    var name = document.getElementById('full_name').value.trim() || 'Guest';
    document.getElementById('preview-name').textContent = name;
    document.getElementById('preview-email').textContent = document.getElementById('email').value.trim() || '—';
    document.getElementById('preview-phone').textContent = document.getElementById('phone').value.trim() || '—';
    document.getElementById('preview-age').textContent = ageConfirmed && ageConfirmed.checked
      ? (minAge + '+ confirmed')
      : 'Not confirmed';
    document.getElementById('preview-gender').textContent = gender.value ? gender.options[gender.selectedIndex].text : '—';
    document.getElementById('preview-ticket-title').textContent = ticketTitle;
    document.getElementById('preview-tier').textContent = selectedTier();
    document.getElementById('preview-amount').textContent = selectedAmount();
  }

  function markTimeline(step) {
    if (timeline) timeline.setAttribute('data-step', String(step));
    indicators.forEach(function (el) {
      var n = Number(el.getAttribute('data-step-indicator'));
      el.classList.toggle('is-active', n === step);
      el.classList.toggle('is-done', n < step);
    });
    if (progress) {
      var pct = step <= 1 ? 0 : (step === 2 ? 50 : 100);
      progress.style.width = pct + '%';
    }
  }

  markTimeline(1);

  function goToStep(step) {
    var isReview = step >= 2;
    step1.hidden = isReview;
    step2.hidden = !isReview;
    step1.classList.toggle('is-active', !isReview);
    step2.classList.toggle('is-active', isReview);
    markTimeline(step);
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  if (reviewBtn) {
    reviewBtn.addEventListener('click', function () {
      syncTierFromGender();
      if (!form.reportValidity()) return;
      fillPreview();
      goToStep(2);
    });
  }

  if (editBtn) {
    editBtn.addEventListener('click', function () {
      goToStep(1);
    });
  }

  form.addEventListener('submit', function () {
    syncTierFromGender();
    markTimeline(3);
  });
})();
</script>
<?php endif; ?>
<?php
$content = ob_get_clean();
render_layout('Book your spot', $content, ['body_class' => 'page-booking']);
