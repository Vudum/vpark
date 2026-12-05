<?php
// Ticket page. The customer opens this from their link; the owner gets an End button here.
require __DIR__ . '/app.php';

$p = find_parking($_GET['id'] ?? '');
if (!$p) {
    http_response_code(404);
    page_head('Ticket not found'); ?>
    <main class="wrap narrow"><div class="panel"><h2>Ticket not found</h2><p class="muted">Check the link in your message, or ask at the parking counter.</p></div></main>
    <?php page_foot();
    exit;
}

$out = $p['out_at'] !== null;
$monthly = ($p['plan'] ?? null) === 'monthly';
page_head($p['plate']); ?>
<main class="wrap narrow">
  <?php if (is_owner()): ?><a class="back" href="dashboard.php">← Dashboard</a><?php endif; ?>
  <div class="ticket">
    <div class="tk-top">
      <div class="sign">P</div>
      <div class="eyebrow"><?= $out ? 'Parking ended' : 'Parking time' ?></div>
      <div class="clock timer" data-in="<?= (int)$p['in_at'] ?>" data-out="<?= $out ? (int)$p['out_at'] : '' ?>"></div>
      <div class="clock-units"><span>DAYS</span><span>HRS : MIN : SEC</span></div>
      <span class="pill <?= $out ? 'out' : 'in' ?>"><?= $out ? 'Checked out' : 'Checked in' ?></span>
    </div>
    <div class="tear"></div>
    <div class="tk-bot">
      <div class="qr" data-qr="<?= h(ticket_url($p['id'])) ?>"></div>
      <div class="kv">
        <span>Vehicle</span><b><span class="plate"><?= h($p['plate']) ?></span></b>
        <span>Parked at</span><b><?= h(fmt_time((int)$p['in_at'])) ?></b>
        <?php if ($out): ?><span>Picked up</span><b><?= h(fmt_time((int)$p['out_at'])) ?></b><?php endif; ?>
        <?php if ($monthly): ?>
          <span>Plan</span><b>Monthly</b>
          <?php if (!$out && !empty($p['due_at'])): ?><span>Next payment due</span><b><?= h(fmt_date((int)$p['due_at'])) ?></b><?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
    <div class="code"><?= h($p['name']) ?> · <?= h($p['vtype']) ?></div>
  </div>

  <?php if ($monthly && !$out): ?>
    <p class="note">Monthly parking. Show this QR code when you collect your vehicle.</p>
  <?php elseif ($out): ?>
    <p class="note">Total time: <b><?= h(words($p['out_at'] - $p['in_at'])) ?></b>. Please pay at the counter.</p>
  <?php else: ?>
    <p class="note">Show this QR code when you pick up your vehicle.</p>
  <?php endif; ?>

  <?php if (is_owner() && $out && isset($_GET['ended'])) checkout_popup($p); ?>

  <?php if (is_owner() && !$out): ?>
    <form method="post" action="dashboard.php" onsubmit="return confirm('End parking for <?= h(addslashes($p['plate'])) ?>?')">
      <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
      <input type="hidden" name="action" value="end">
      <input type="hidden" name="id" value="<?= h($p['id']) ?>">
      <input type="hidden" name="back" value="ticket">
      <button class="btn wide" type="submit">End parking</button>
    </form>
  <?php endif; ?>
</main>
<?php if (!$out): ?><script>setTimeout(() => location.reload(), 60000);</script><?php endif; ?>
<?php page_foot();
