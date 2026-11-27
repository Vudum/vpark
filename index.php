<?php
// Owner dashboard: check in, list, search, end.
require __DIR__ . '/app.php';
require_owner();

$err = '';
$form = ['name' => '', 'cc' => (string)array_key_first(COUNTRIES), 'phone' => '', 'plate' => '', 'vtype' => '4-wheeler'];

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
        } else {
            $id = bin2hex(random_bytes(12));
            db()->prepare('INSERT INTO parkings (id, name, phone, plate, vtype, in_at) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$id, $form['name'], $cc . $phone, $form['plate'], $form['vtype'], time()]);
            $p = find_parking($id);
            if ($p) send_sms($p);
            header('Location: index.php?new=' . $id);
            exit;
        }
    }

    if ($action === 'end') {
        $id = $_POST['id'] ?? '';
        if (valid_id($id)) {
            db()->prepare('UPDATE parkings SET out_at = ? WHERE id = ? AND out_at IS NULL')->execute([time(), $id]);
        }
        $back = ($_POST['back'] ?? '') === 'ticket' ? 't.php?id=' . urlencode($id) : 'index.php?ended=' . urlencode($id);
        header('Location: ' . $back);
        exit;
    }
}

// A barcode scanner types the QR link into the search box: open that ticket directly.
$q = trim($_GET['q'] ?? '');
if (preg_match('/id=([a-f0-9]{24})/', $q, $m)) { header('Location: t.php?id=' . $m[1]); exit; }

$f = $_GET['f'] ?? 'in';
if (!in_array($f, ['in', 'out', 'all'], true)) $f = 'in';

$where = [];
$args  = [];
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
$sql = 'SELECT * FROM parkings' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY in_at DESC LIMIT 300';
$st = db()->prepare($sql);
$st->execute($args);
$rows = $st->fetchAll();

$parkedNow = (int)db()->query('SELECT COUNT(*) FROM parkings WHERE out_at IS NULL')->fetchColumn();
$new   = isset($_GET['new'])   ? find_parking($_GET['new'])   : null;
$ended = isset($_GET['ended']) ? find_parking($_GET['ended']) : null;

function filter_link($key, $label, $f, $q) {
    $url = 'index.php?f=' . $key . ($q !== '' ? '&q=' . urlencode($q) : '');
    return '<a class="chip" href="' . h($url) . '" aria-pressed="' . ($f === $key ? 'true' : 'false') . '">' . $label . '</a>';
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
  <section class="panel sent">
    <div class="sent-grid">
      <div class="qr" data-qr="<?= h(ticket_url($new['id'])) ?>"></div>
      <div class="sent-info">
        <div class="eyebrow">Checked in</div>
        <h2><span class="plate"><?= h($new['plate']) ?></span> <?= h($new['name']) ?></h2>
        <p class="muted">Send the ticket link to <?= h(fmt_phone($new['phone'])) ?></p>
        <div class="row-actions">
          <a class="btn" href="<?= h(whatsapp_link($new)) ?>" target="_blank" rel="noopener">Send on WhatsApp</a>
          <button class="btn ghost" type="button" data-copy="<?= h(ticket_url($new['id'])) ?>">Copy link</button>
          <a class="btn ghost" href="t.php?id=<?= h($new['id']) ?>">Open ticket</a>
        </div>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($ended && $ended['out_at']): ?>
  <div class="alert ok"><b><?= h($ended['plate']) ?></b> checked out · total time <b><?= h(words($ended['out_at'] - $ended['in_at'])) ?></b></div>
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
      <div class="span2"><button class="btn" type="submit">Check in</button></div>
    </form>
  </section>

  <section class="panel">
    <div class="ph">
      <h2>Vehicles</h2>
      <div class="filters">
        <?= filter_link('in', 'Checked in', $f, $q) ?>
        <?= filter_link('out', 'Checked out', $f, $q) ?>
        <?= filter_link('all', 'All', $f, $q) ?>
      </div>
    </div>
    <form class="search" method="get">
      <input type="hidden" name="f" value="<?= h($f) ?>">
      <input name="q" value="<?= h($q) ?>" placeholder="Search vehicle number, name or mobile">
      <button class="btn ghost" type="submit">Search</button>
    </form>
    <p class="hint">To check out by QR: scan the customer's code with your phone camera while logged in, then press End on the ticket.</p>

    <div class="list">
      <?php if (!$rows): ?>
        <div class="empty"><?= $q !== '' ? 'No vehicles match this search.' : 'No vehicles here yet. Check one in above.' ?></div>
      <?php endif; ?>
      <?php foreach ($rows as $r): $out = $r['out_at'] !== null; ?>
      <div class="row">
        <span class="plate"><?= h($r['plate']) ?></span>
        <a class="who" href="t.php?id=<?= h($r['id']) ?>"><b><?= h($r['name']) ?></b>
          <span><?= h($r['vtype']) ?> · <?= h(fmt_phone($r['phone'])) ?> · in <?= h(fmt_time((int)$r['in_at'])) ?></span></a>
        <div class="t"><span class="timer" data-in="<?= (int)$r['in_at'] ?>" data-out="<?= $out ? (int)$r['out_at'] : '' ?>"></span>
          <small><?= $out ? 'Total time' : 'Parked for' ?></small></div>
        <div class="act">
          <?php if ($out): ?>
            <span class="pill out">Checked out</span>
          <?php else: ?>
            <span class="pill in">Checked in</span>
            <form method="post" onsubmit="return confirm('End parking for <?= h(addslashes($r['plate'])) ?>?')">
              <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
              <input type="hidden" name="action" value="end">
              <input type="hidden" name="id" value="<?= h($r['id']) ?>">
              <button class="btn sm end" type="submit">End</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </section>
</main>
<?php page_foot();
