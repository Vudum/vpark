<?php
// Owner dashboard: check in, Daily / Monthly / Not set tabs, search, end, monthly payments.
require __DIR__ . '/app.php';
require_owner();
require_monthly_columns();

purge_old();

$err = '';
$form = ['name' => '', 'cc' => (string)array_key_first(COUNTRIES), 'phone' => '', 'plate' => '', 'vtype' => '4-wheeler',
         'plan' => '', 'due' => date('Y-m-d', add_month(today_ts()))];

// Which tab a vehicle belongs on.
function tab_of(?array $p): string {
    $plan = $p['plan'] ?? null;
    return isset(PLANS[(string)$plan]) ? $plan : 'unset';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'checkin') {
        $form['name']  = trim($_POST['name'] ?? '');
        $cc            = (string)($_POST['cc'] ?? '');
        $form['cc']    = $cc;
        $phone         = preg_replace('/\D/', '', $_POST['phone'] ?? '');
        if ($cc !== '' && strlen($phone) === strlen($cc) + 10 && strncmp($phone, $cc, strlen($cc)) === 0) $phone = substr($phone, strlen($cc));
        if (strlen($phone) === 11 && $phone[0] === '0') $phone = substr($phone, 1);
        $form['phone'] = $phone;
        $form['plate'] = strtoupper(preg_replace('/\s+/', ' ', trim($_POST['plate'] ?? '')));
        $form['vtype'] = $_POST['vtype'] ?? '';
        $form['plan']  = $_POST['plan'] ?? '';
        $form['due']   = $_POST['due'] ?? $form['due'];
        $due_at        = $form['plan'] === 'monthly' ? date_to_ts($form['due']) : null;

        if ($form['name'] === '' || mb_strlen($form['name']) > 100) {
            $err = 'Enter the customer name.';
        } elseif ($cc === '' || !array_key_exists($cc, COUNTRIES)) {
            $err = 'Choose the country code.';
        } elseif (!preg_match(COUNTRIES[$cc][1], $phone)) {
            $err = 'Enter a 10-digit mobile number for ' . COUNTRIES[$cc][0] . '.';
        } elseif ($form['plate'] === '' || strlen($form['plate']) > 20) {
            $err = 'Enter the vehicle number, like TS 09 AB 1234.';
        } elseif (!in_array($form['vtype'], VTYPES, true)) {
            $err = 'Choose the vehicle type.';
        } elseif ($form['plan'] !== '' && !isset(PLANS[$form['plan']])) {
            $err = 'Choose Daily, Monthly, or leave the plan for later.';
        } elseif ($form['plan'] === 'monthly' && $due_at === null) {
            $err = 'Enter the first due date for the monthly plan.';
        } else {
            $id = bin2hex(random_bytes(12));
            db()->prepare('INSERT INTO parkings (id, name, phone, plate, vtype, in_at, plan, due_at, pay_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$id, $form['name'], $cc . $phone, $form['plate'], $form['vtype'], time(),
                           $form['plan'] === '' ? null : $form['plan'],
                           $due_at, $form['plan'] === 'monthly' ? 'upcoming' : null]);
            $p = find_parking($id);
            if ($p) send_sms($p);
            header('Location: index.php?tab=' . tab_of($p) . '&new=' . $id);
            exit;
        }
    } else {
        // Every other action works on one existing vehicle.
        $id = $_POST['id'] ?? '';
        $p  = find_parking($id);
        if (!$p) { header('Location: index.php'); exit; }

        if ($action === 'end') {
            db()->prepare('UPDATE parkings SET out_at = ? WHERE id = ? AND out_at IS NULL')->execute([time(), $id]);
            $back = ($_POST['back'] ?? '') === 'ticket' ? 't.php?id=' . $id : 'index.php?tab=' . tab_of($p) . '&ended=' . $id;
            header('Location: ' . $back);
            exit;
        }

        if ($action === 'delete') {
            // Delete hides it from every list now; purge_old() removes it for good KEEP_ENDED_DAYS after it left.
            if ($p['out_at'] !== null) db()->prepare('UPDATE parkings SET pay_status = ? WHERE id = ? AND out_at IS NOT NULL')->execute([DELETED, $id]);
            header('Location: index.php?' . http_build_query(['tab' => tab_of($p), 'f' => $_POST['f'] ?? 'out', 'deleted' => $p['plate']]));
            exit;
        }

        if ($action === 'plan') {
            $plan = $_POST['plan'] ?? '';
            if ($plan !== '' && !isset(PLANS[$plan])) $plan = '';
            if ($plan === 'monthly' && empty($p['due_at'])) {
                // First time on monthly: due one month from today, status Upcoming. The owner can change the date.
                db()->prepare('UPDATE parkings SET plan = ?, due_at = ?, pay_status = ? WHERE id = ?')
                    ->execute(['monthly', add_month(today_ts()), 'upcoming', $id]);
            } else {
                db()->prepare('UPDATE parkings SET plan = ? WHERE id = ?')->execute([$plan === '' ? null : $plan, $id]);
            }
            header('Location: index.php?tab=' . ($plan === '' ? 'unset' : $plan) . '&moved=' . $id);
            exit;
        }

        if ($p['plan'] === 'monthly') {
            if ($action === 'notify') {
                $kind = ($_POST['kind'] ?? '') === 'reminder' ? 'reminder' : 'due';
                db()->prepare('UPDATE parkings SET pay_status = ? WHERE id = ?')
                    ->execute([$kind === 'due' ? 'due_sent' : 'reminder_sent', $id]);
                header('Location: index.php?tab=monthly&msg=' . $kind . '&id=' . $id);
                exit;
            }
            if ($action === 'paid') {
                $next = add_month((int)($p['due_at'] ?: today_ts()));
                db()->prepare('UPDATE parkings SET pay_status = ?, due_at = ? WHERE id = ?')->execute(['paid', $next, $id]);
                header('Location: index.php?tab=monthly&msg=paid&id=' . $id);
                exit;
            }
            if ($action === 'due') {
                $ts = date_to_ts($_POST['due'] ?? '');
                if ($ts !== null) db()->prepare('UPDATE parkings SET due_at = ? WHERE id = ?')->execute([$ts, $id]);
                header('Location: index.php?tab=monthly');
                exit;
            }
        }
        header('Location: index.php?tab=' . tab_of($p));
        exit;
    }
}

// A barcode scanner types the QR link into the search box: open that ticket directly.
$q = trim($_GET['q'] ?? '');
if (preg_match('/id=([a-f0-9]{24})/', $q, $m)) { header('Location: t.php?id=' . $m[1]); exit; }

$tab = $_GET['tab'] ?? 'daily';
if (!in_array($tab, ['daily', 'monthly', 'unset'], true)) $tab = 'daily';
$f = $_GET['f'] ?? 'in';
if (!in_array($f, ['in', 'out', 'all'], true)) $f = 'in';

$where = [NOT_DELETED];
$args  = [];
if ($tab === 'unset') { $where[] = "(plan IS NULL OR plan = '')"; }
else                  { $where[] = 'plan = ?'; $args[] = $tab; }
if ($f === 'in')  $where[] = 'out_at IS NULL';
if ($f === 'out') $where[] = 'out_at IS NOT NULL';
if ($q !== '') {
    $or = ["REPLACE(plate, ' ', '') LIKE ?", 'name LIKE ?'];
    $args[] = '%' . addcslashes(str_replace(' ', '', strtoupper($q)), '%_\\') . '%';
    $args[] = '%' . addcslashes($q, '%_\\') . '%';
    $digits = preg_replace('/\D/', '', $q);
    if (strlen($digits) >= 4) { $or[] = 'phone LIKE ?'; $args[] = '%' . $digits . '%'; }
    $where[] = '(' . implode(' OR ', $or) . ')';
}
$order = ($tab === 'monthly' && $f === 'in') ? 'due_at ASC, in_at DESC' : 'in_at DESC';
$st = db()->prepare('SELECT * FROM parkings WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $order . ' LIMIT 300');
$st->execute($args);
$rows = $st->fetchAll();

// Counts of vehicles parked now, per tab.
$counts = ['daily' => 0, 'monthly' => 0, 'unset' => 0];
foreach (db()->query('SELECT plan, COUNT(*) AS n FROM parkings WHERE out_at IS NULL AND ' . NOT_DELETED . ' GROUP BY plan') as $c) {
    $counts[isset(PLANS[(string)$c['plan']]) ? $c['plan'] : 'unset'] += (int)$c['n'];
}
$anyUnset  = (int)db()->query("SELECT COUNT(*) FROM parkings WHERE " . NOT_DELETED . " AND (plan IS NULL OR plan = '')")->fetchColumn();
$parkedNow = array_sum($counts);

$new   = isset($_GET['new'])   ? find_parking($_GET['new'])   : null;
$ended = isset($_GET['ended']) ? find_parking($_GET['ended']) : null;
$moved = isset($_GET['moved']) ? find_parking($_GET['moved']) : null;
$deleted = isset($_GET['deleted']) ? (string)$_GET['deleted'] : '';
$msgP  = isset($_GET['msg'])   ? find_parking($_GET['id'] ?? '') : null;
$msgKind = in_array($_GET['msg'] ?? '', ['due', 'reminder', 'paid'], true) ? $_GET['msg'] : null;

function url_with(array $set): string {
    global $tab, $f, $q;
    $p = array_merge(['tab' => $tab, 'f' => $f, 'q' => $q], $set);
    if ($p['q'] === '') unset($p['q']);
    return 'index.php?' . http_build_query($p);
}
function filter_link($key, $label) {
    global $f;
    return '<a class="chip" href="' . h(url_with(['f' => $key])) . '" aria-pressed="' . ($f === $key ? 'true' : 'false') . '">' . $label . '</a>';
}
function tab_link($key, $label, $n) {
    global $tab;
    return '<a class="tab" href="' . h(url_with(['tab' => $key, 'f' => 'in'])) . '"' . ($tab === $key ? ' aria-current="page"' : '') . '>'
         . $label . '<span class="n">' . $n . '</span></a>';
}
// Small dropdown to move a vehicle between Daily / Monthly / Not set.
function plan_form(array $r): string {
    $o = '<option value=""' . (empty($r['plan']) ? ' selected' : '') . '>Plan: not set</option>';
    foreach (PLANS as $k => $label) $o .= '<option value="' . $k . '"' . ($r['plan'] === $k ? ' selected' : '') . '>Plan: ' . $label . '</option>';
    return '<form method="post" class="plan-form"><input type="hidden" name="csrf" value="' . h(csrf()) . '">'
         . '<input type="hidden" name="action" value="plan"><input type="hidden" name="id" value="' . h($r['id']) . '">'
         . '<select name="plan" class="mini" data-autosubmit aria-label="Plan for ' . h($r['plate']) . '">' . $o . '</select>'
         . '<noscript><button class="btn sm ghost">Save</button></noscript></form>';
}
function delete_form(array $r): string {
    global $f;
    return action_form($r, 'delete', 'Delete', 'del', ['f' => $f], 'Delete ' . $r['plate'] . ' from the list? Its record is kept until it is removed for good ' . KEEP_ENDED_DAYS . ' days after it left.');
}
function action_form(array $r, string $action, string $label, string $cls = 'ghost', array $extra = [], string $confirm = ''): string {
    $x = '';
    foreach ($extra as $k => $v) $x .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
    return '<form method="post"' . ($confirm ? ' onsubmit="return confirm(\'' . h(addslashes($confirm)) . '\')"' : '') . '>'
         . '<input type="hidden" name="csrf" value="' . h(csrf()) . '"><input type="hidden" name="action" value="' . h($action) . '">'
         . '<input type="hidden" name="id" value="' . h($r['id']) . '">' . $x
         . '<button class="btn sm ' . $cls . '" type="submit">' . $label . '</button></form>';
}

page_head('Dashboard'); ?>
<main class="wrap">
  <header class="top">
    <div class="brand"><div class="sign">P</div><div><h1><?= h($config['lot_name']) ?></h1><p>Owner dashboard</p></div></div>
    <div class="top-right">
      <div class="stat"><b><?= $parkedNow ?></b><span>Parked now</span></div>
      <a class="btn ghost sm" href="logout.php">Log out</a>
    </div>
  </header>

  <?php if ($new): ?>
  <dialog class="pop" data-pop aria-labelledby="pop-title">
  <form method="dialog" class="pop-x"><button class="btn sm ghost" aria-label="Close">✕</button></form>
  <section class="sent">
    <div class="sent-grid">
      <div class="qr" data-qr="<?= h(ticket_url($new['id'])) ?>"></div>
      <div class="sent-info">
        <div class="eyebrow">Checked in<?= $new['plan'] ? ' · ' . h(PLANS[$new['plan']]) : '' ?></div>
        <h2 id="pop-title"><span class="plate"><?= h($new['plate']) ?></span> <?= h($new['name']) ?></h2>
        <p class="muted">Send the ticket link to <?= h(fmt_phone($new['phone'])) ?></p>
        <div class="row-actions">
          <a class="btn" href="<?= h(whatsapp_link($new)) ?>" target="_blank" rel="noopener" data-close>Send on WhatsApp</a>
          <button class="btn ghost" type="button" data-copy="<?= h(ticket_url($new['id'])) ?>">Copy link</button>
          <a class="btn ghost" href="t.php?id=<?= h($new['id']) ?>">Open ticket</a>
          <form method="dialog"><button class="btn ghost">Close</button></form>
        </div>
      </div>
    </div>
  </section>
  </dialog>
  <?php endif; ?>

  <?php if ($msgP && $msgKind && $msgP['plan'] === 'monthly'):
      $titles = ['due' => 'Status: Due notice sent', 'reminder' => 'Status: Reminder sent', 'paid' => 'Payment saved · next due ' . fmt_date((int)$msgP['due_at'])];
      $text = monthly_message($msgP, $msgKind); ?>
  <dialog class="pop" data-pop aria-labelledby="pop-title">
  <form method="dialog" class="pop-x"><button class="btn sm ghost" aria-label="Close">✕</button></form>
  <section class="sent">
    <div class="eyebrow"><span class="plate"><?= h($msgP['plate']) ?></span> <?= h($msgP['name']) ?></div>
    <h2 id="pop-title"><?= h($titles[$msgKind]) ?></h2>
    <p class="muted">Send this message to <?= h(fmt_phone($msgP['phone'])) ?>? The status is already updated, so you can skip it.</p>
    <div class="msg-preview"><?= h($text) ?></div>
    <div class="row-actions">
      <a class="btn" href="<?= h(wa_url($msgP['phone'], $text)) ?>" target="_blank" rel="noopener" data-close>Send on WhatsApp</a>
      <form method="dialog"><button class="btn ghost">Don't send</button></form>
    </div>
  </section>
  </dialog>
  <?php endif; ?>

  <?php if ($ended && $ended['out_at']): ?>
  <div class="toast" role="status"><b><?= h($ended['plate']) ?></b> checked out · total time <b><?= h(words($ended['out_at'] - $ended['in_at'])) ?></b></div>
  <?php endif; ?>
  <?php if ($moved): ?>
  <div class="toast" role="status"><b><?= h($moved['plate']) ?></b> moved to <b><?= $moved['plan'] ? h(PLANS[$moved['plan']]) : 'Not set' ?></b><?= $moved['plan'] === 'monthly' ? ' · due ' . h(fmt_date((int)$moved['due_at'])) . '. Change it under More.' : '' ?></div>
  <?php endif; ?>
  <?php if ($deleted !== ''): ?>
  <div class="toast" role="status"><b><?= h($deleted) ?></b> deleted</div>
  <?php endif; ?>

  <section class="panel">
    <h2>Check in a vehicle</h2>
    <?php if ($err): ?><div class="alert"><?= h($err) ?></div><?php endif; ?>
    <form method="post" class="add" autocomplete="off">
      <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
      <input type="hidden" name="action" value="checkin">
      <div class="field"><label for="name">Customer name</label>
        <input id="name" name="name" required maxlength="100" placeholder="e.g. Ravi Kumar" value="<?= h($form['name']) ?>"></div>
      <div class="field"><label for="phone">Mobile number</label>
        <div class="prefix"><select name="cc" aria-label="Country code">
          <?php foreach (COUNTRIES as $code => [$label]): ?>
            <option value="<?= h($code) ?>" <?= $form['cc'] === (string)$code ? 'selected' : '' ?>><?= h($label) ?></option>
          <?php endforeach; ?>
        </select><input id="phone" name="phone" required inputmode="numeric" placeholder="98765 43210" value="<?= h($form['phone']) ?>"></div></div>
      <div class="field"><label for="plate">Vehicle number</label>
        <input id="plate" name="plate" required maxlength="20" placeholder="e.g. TS 09 AB 1234" class="upper" value="<?= h($form['plate']) ?>"></div>
      <div class="field"><span class="label">Vehicle type</span>
        <div class="types">
          <?php foreach (VTYPES as $i => $t): ?>
            <input type="radio" name="vtype" id="vt<?= $i ?>" value="<?= $t ?>" <?= $form['vtype'] === $t ? 'checked' : '' ?>>
            <label for="vt<?= $i ?>"><?= $t ?></label>
          <?php endforeach; ?>
        </div></div>
      <div class="field"><label for="plan">Plan</label>
        <select id="plan" name="plan">
          <option value="" <?= $form['plan'] === '' ? 'selected' : '' ?>>Choose later</option>
          <?php foreach (PLANS as $k => $label): ?>
            <option value="<?= $k ?>" <?= $form['plan'] === $k ? 'selected' : '' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select></div>
      <div class="field" id="due-field"><label for="due">First due date (monthly)</label>
        <input id="due" name="due" type="date" value="<?= h($form['due']) ?>"></div>
      <div class="span2"><button class="btn" type="submit">Check in</button></div>
    </form>
  </section>

  <section class="panel">
    <nav class="tabs" aria-label="Plan">
      <?= tab_link('daily', 'Daily', $counts['daily']) ?>
      <?= tab_link('monthly', 'Monthly', $counts['monthly']) ?>
      <?php if ($anyUnset > 0 || $tab === 'unset'): ?><?= tab_link('unset', 'Not set', $counts['unset']) ?><?php endif; ?>
    </nav>

    <?php if ($tab !== 'unset' && $counts['unset'] > 0): ?>
      <p class="hint warn"><?= $counts['unset'] ?> parked vehicle<?= $counts['unset'] == 1 ? ' has' : 's have' ?> no plan yet. <a href="<?= h(url_with(['tab' => 'unset', 'f' => 'in'])) ?>">Open Not set</a> to choose Daily or Monthly.</p>
    <?php elseif ($tab === 'unset'): ?>
      <p class="hint">Pick Daily or Monthly for each vehicle. It moves to that tab straight away.</p>
    <?php endif; ?>

    <div class="ph">
      <div class="filters">
        <?= filter_link('in', $tab === 'monthly' ? 'Active' : 'Checked in') ?>
        <?= filter_link('out', $tab === 'monthly' ? 'Ended' : 'Checked out') ?>
        <?= filter_link('all', 'All') ?>
      </div>
    </div>
    <form class="search" method="get">
      <input type="hidden" name="tab" value="<?= h($tab) ?>">
      <input type="hidden" name="f" value="<?= h($f) ?>">
      <input name="q" value="<?= h($q) ?>" placeholder="Search plate, name or mobile">
      <button class="btn ghost" type="submit">Search</button>
    </form>
    <?php if ($f !== 'in'): ?>
    <p class="hint"><?= $tab === 'monthly' ? 'Ended' : 'Checked-out' ?> vehicles are removed for good <?= KEEP_ENDED_DAYS ?> days after they leave. Delete takes one off this list now.</p>
    <?php endif; ?>
    <?php if ($tab !== 'monthly'): ?>
    <p class="hint">To check out by QR: scan the customer's code with your phone camera while logged in, then press End on the ticket.</p>
    <?php endif; ?>

    <div class="list">
      <?php if (!$rows): ?>
        <div class="empty"><?= $q !== '' ? 'No vehicles match this search.' : ($tab === 'monthly' ? 'No monthly vehicles here. Choose Monthly when you check one in, or change the plan on an existing vehicle.' : 'No vehicles here.') ?></div>
      <?php endif; ?>

      <?php foreach ($rows as $r): $out = $r['out_at'] !== null; ?>
        <?php if ($tab === 'monthly'):
            $ps = pay_shown($r);
            [$dueWords, $dueCls] = $r['due_at'] ? due_text((int)$r['due_at']) : ['', 'ok']; ?>
        <div class="row monthly">
          <span class="plate"><?= h($r['plate']) ?></span>
          <a class="who" href="t.php?id=<?= h($r['id']) ?>"><b><?= h($r['name']) ?></b>
            <span><?= h($r['vtype']) ?> · <?= h(fmt_phone($r['phone'])) ?> · since <?= h(fmt_date((int)$r['in_at'])) ?></span></a>
          <div class="due">
            <?php if ($out): ?>
              <b>Ended</b><small><?= h(fmt_date((int)$r['out_at'])) ?></small>
            <?php elseif ($r['due_at']): ?>
              <b><?= h(fmt_date((int)$r['due_at'])) ?></b><small class="<?= $ps === 'paid' ? 'ok' : $dueCls ?>">Due <?= h($dueWords) ?></small>
            <?php endif; ?>
          </div>
          <div class="act">
            <?php if ($out): ?>
              <span class="pill out">Ended</span>
              <?= delete_form($r) ?>
            <?php else: ?>
              <span class="pill pay-<?= $ps ?>"><span><?= h(PAY_SHOWN[$ps]) ?></span></span>
              <?php if (in_array($ps, ['upcoming', 'paid', 'due_soon'], true)): ?>
                <?= action_form($r, 'notify', 'Send due notice', 'ghost', ['kind' => 'due']) ?>
              <?php else: ?>
                <?= action_form($r, 'notify', 'Send reminder', 'ghost', ['kind' => 'reminder']) ?>
              <?php endif; ?>
              <?= action_form($r, 'paid', 'Mark paid', 'ghost', [], 'Mark ' . $r['plate'] . ' as paid? The next due date becomes ' . fmt_date(add_month((int)($r['due_at'] ?: today_ts()))) . '.') ?>
            <?php endif; ?>
            <details class="more">
              <summary>More</summary>
              <div class="more-body">
                <?php if (!$out): ?>
                <form method="post" class="inline">
                  <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                  <input type="hidden" name="action" value="due">
                  <input type="hidden" name="id" value="<?= h($r['id']) ?>">
                  <label for="due-<?= h($r['id']) ?>">Due date</label>
                  <input id="due-<?= h($r['id']) ?>" name="due" type="date" class="mini" value="<?= $r['due_at'] ? date('Y-m-d', (int)$r['due_at']) : '' ?>">
                  <button class="btn sm ghost" type="submit">Save</button>
                </form>
                <?php endif; ?>
                <?= plan_form($r) ?>
                <?php if (!$out): ?><?= action_form($r, 'end', 'End parking', 'end', [], 'End parking for ' . $r['plate'] . '?') ?><?php endif; ?>
              </div>
            </details>
          </div>
        </div>

        <?php else: ?>
        <div class="row">
          <span class="plate"><?= h($r['plate']) ?></span>
          <a class="who" href="t.php?id=<?= h($r['id']) ?>"><b><?= h($r['name']) ?></b>
            <span><?= h($r['vtype']) ?> · <?= h(fmt_phone($r['phone'])) ?> · in <?= h(fmt_time((int)$r['in_at'])) ?></span></a>
          <div class="t"><span class="timer" data-in="<?= (int)$r['in_at'] ?>" data-out="<?= $out ? (int)$r['out_at'] : '' ?>"></span>
            <small><?= $out ? 'Total time' : 'Parked for' ?></small></div>
          <div class="act">
            <?= plan_form($r) ?>
            <?php if ($out): ?>
              <span class="pill out">Checked out</span>
              <?= delete_form($r) ?>
            <?php else: ?>
              <span class="pill in">Checked in</span>
              <?= action_form($r, 'end', 'End', 'end', [], 'End parking for ' . $r['plate'] . '?') ?>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </section>
</main>
<?php page_foot();
