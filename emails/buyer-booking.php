<?php
/** @var array $booking */
$thankYou = app_url(
    'thank-you.php?ref=' . urlencode((string)$booking['reference'])
    . '&token=' . urlencode((string)$booking['access_token'])
);
?>
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><title>Your ticket</title></head>
<body style="margin:0;padding:0;background:#050B20;font-family:Arial,Helvetica,sans-serif;color:#C9CED8;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#050B20;padding:32px 12px;">
    <tr><td align="center">
      <table width="560" cellpadding="0" cellspacing="0" style="background:#08090D;border:1px solid rgba(245,185,0,0.35);">
        <tr><td style="padding:28px 28px 12px;">
          <div style="color:#F5B900;font-size:12px;letter-spacing:3px;text-transform:uppercase;">Powered by Wiseman Boxing</div>
          <h1 style="margin:10px 0 0;font-size:28px;color:#fff;">You're booked for Fight Night with Kingdav</h1>
          <p style="margin:10px 0 0;color:rgba(201,206,216,0.85);">Payment confirmed. Keep this email and download your QR ticket.</p>
        </td></tr>
        <tr><td style="padding:8px 28px 28px;">
          <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse;font-size:14px;">
            <tr><td style="color:#E50919;">Reference</td><td style="color:#F5B900;"><?= e($booking['reference']) ?></td></tr>
            <tr><td style="color:#E50919;">Name</td><td><?= e($booking['full_name']) ?></td></tr>
            <tr><td style="color:#E50919;">Ticket</td><td><?= e($booking['ticket_title']) ?><?= $booking['price_label'] ? ' · ' . e($booking['price_label']) : '' ?></td></tr>
            <tr><td style="color:#E50919;">Amount paid</td><td style="color:#F5B900;">₦<?= e(number_format((float)$booking['amount'], 2)) ?></td></tr>
          </table>
          <p style="margin:24px 0 0;">
            <a href="<?= e($thankYou) ?>" style="display:inline-block;background:#E50919;color:#fff;text-decoration:none;padding:12px 18px;font-weight:bold;">View &amp; download QR ticket</a>
          </p>
          <p style="margin:16px 0 0;font-size:12px;color:rgba(201,206,216,0.65);">Show your QR at the gate. Staff unlock details with their PIN and admit you into the event.</p>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
