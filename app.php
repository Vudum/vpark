<?php
// Shared setup: config, database, session, helpers.
$config = require __DIR__ . '/config.php';
date_default_timezone_set($config['timezone']);

const VTYPES = ['2-wheeler', '3-wheeler', '4-wheeler'];

// Plan: NULL means "not set yet" (all vehicles added before monthly plans existed).
const PLANS = ['daily' => 'Daily', 'monthly' => 'Monthly'];

// Monthly payment status, in the order it normally moves.
const PAY_STATUS = [
    'upcoming'      => 'Upcoming',
    'due_sent'      => 'Due notice sent',
    'reminder_sent' => 'Reminder sent',
    'paid'          => 'Paid',
];

// Checked-out / ended vehicles are deleted permanently this many days after they leave.
// The Delete button only hides a vehicle until then (its data is kept for future reports).
const KEEP_ENDED_DAYS = 60;

// A hidden ("deleted") vehicle is marked in pay_status, so no database change is needed.
// pay_status only matters while a monthly vehicle is active; deleted vehicles have already left.
const DELETED = 'deleted';
const NOT_DELETED = "(pay_status IS NULL OR pay_status <> 'deleted')";

// Shown instead of Upcoming / Paid when the due date is close or has passed. Worked out on each page load, never saved.
const DUE_SOON_DAYS = 3;
const PAY_SHOWN = PAY_STATUS + ['due_soon' => 'Due soon', 'overdue' => 'Overdue'];

// Country code => [label, rule for the 10-digit local number]. First one is the default.
const COUNTRIES = [
    '91' => ['India +91',      '/^[6-9]\d{9}$/'],
    '1'  => ['USA/Canada +1',  '/^[2-9]\d{9}$/'],
];

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

function db(): PDO {
    static $pdo = null;
    global $config;
    if ($pdo === null && ($config['db_driver'] ?? 'mysql') === 'sqlite') {
        // Local test mode: one database file, created automatically.
        @mkdir(__DIR__ . '/data', 0700);
        $pdo = new PDO('sqlite:' . __DIR__ . '/data/vpark-test.db', null, null,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $pdo->exec('CREATE TABLE IF NOT EXISTS parkings (id TEXT PRIMARY KEY, name TEXT NOT NULL, phone TEXT NOT NULL,
            plate TEXT NOT NULL, vtype TEXT NOT NULL, in_at INTEGER NOT NULL, out_at INTEGER NULL,
            plan TEXT NULL, due_at INTEGER NULL, pay_status TEXT NULL)');
        // Older local test databases: add the monthly columns if they are missing.
        foreach (['plan TEXT NULL', 'due_at INTEGER NULL', 'pay_status TEXT NULL'] as $col) {
            try { $pdo->exec('ALTER TABLE parkings ADD COLUMN ' . $col); } catch (PDOException $e) { /* already there */ }
        }
    }
    if ($pdo === null) {
        $pdo = new PDO(
            "mysql:host={$config['db_host']};dbname={$config['db_name']};charset=utf8mb4",
            $config['db_user'], $config['db_pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
    }
    return $pdo;
}

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function is_owner(): bool { return !empty($_SESSION['owner']); }

function require_owner(): void {
    if (!is_owner()) { header('Location: login.php'); exit; }
}

function csrf(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function check_csrf(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Your session expired. Go back, reload the page and try again.');
    }
}

function valid_id($id): bool { return is_string($id) && preg_match('/^[a-f0-9]{24}$/', $id) === 1; }

function find_parking($id): ?array {
    if (!valid_id($id)) return null;
    // Deleted (hidden) vehicles count as gone everywhere.
    $st = db()->prepare('SELECT * FROM parkings WHERE id = ? AND ' . NOT_DELETED);
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function ticket_url(string $id): string {
    global $config;
    return rtrim($config['base_url'], '/') . '/t.php?id=' . $id;
}

function fmt_time(int $ts): string { return date('d M Y, h:i A', $ts); }

// Phones are saved as country code + number, e.g. 919876543210 or 15551234567.
// Older rows with only 10 digits are Indian numbers.
function split_phone(string $p): array {
    foreach (COUNTRIES as $cc => $_) {
        $cc = (string)$cc;
        if (strlen($p) === strlen($cc) + 10 && strncmp($p, $cc, strlen($cc)) === 0) return [$cc, substr($p, strlen($cc))];
    }
    return ['91', substr($p, -10)];
}

// Shown as +919876543210 or +15032904330.
function fmt_phone(string $p): string { return '+' . implode('', split_phone($p)); }

// "2 days 4 hrs"
function words(int $secs): string {
    $d = intdiv($secs, 86400);
    $hr = intdiv($secs % 86400, 3600);
    if ($d === 0 && $hr === 0) {
        $m = intdiv($secs, 60);
        return $m . ' min';
    }
    return $d . ' day' . ($d == 1 ? '' : 's') . ' ' . $hr . ' hr' . ($hr == 1 ? '' : 's');
}

// Free WhatsApp click-to-chat link with a message filled in.
function wa_url(string $phone, string $msg): string {
    return 'https://wa.me/' . implode('', split_phone($phone)) . '?text=' . rawurlencode($msg);
}

function first_name(array $p): string { return explode(' ', trim($p['name']))[0]; }

// Check-in message with the ticket link.
function whatsapp_link(array $p): string {
    global $config;
    $msg = "Hi " . first_name($p) . ", your vehicle {$p['plate']} is checked in at {$config['lot_name']} on "
         . fmt_time((int)$p['in_at']) . ".\n\nTrack your parking time and show this QR code at pickup:\n"
         . ticket_url($p['id']);
    return wa_url($p['phone'], $msg);
}

// ---- Monthly plans ----

function fmt_date(int $ts): string { return date('d M Y', $ts); }

function today_ts(): int { return (new DateTime('today'))->getTimestamp(); }

// "2027-01-05" -> timestamp at local midnight, or null if not a real date.
function date_to_ts(string $s): ?int {
    $d = DateTime::createFromFormat('!Y-m-d', $s);
    return ($d && $d->format('Y-m-d') === $s) ? $d->getTimestamp() : null;
}

// Same day next month; Jan 31 -> Feb 28 (last day when the month is shorter).
function add_month(int $ts): int {
    $d = (new DateTime())->setTimestamp($ts);
    $day = (int)$d->format('j');
    $d->modify('first day of next month');
    $d->setDate((int)$d->format('Y'), (int)$d->format('n'), min($day, (int)$d->format('t')));
    $d->setTime(0, 0);
    return $d->getTimestamp();
}

// "in 5 days", "today", "3 days overdue"
function due_text(int $due): array {
    $days = (int)round(($due - today_ts()) / 86400);
    if ($days > 1)   return ["in {$days} days", 'ok'];
    if ($days === 1) return ['tomorrow', 'soon'];
    if ($days === 0) return ['today', 'soon'];
    $n = -$days;
    return [$n . ' day' . ($n == 1 ? '' : 's') . ' overdue', 'late'];
}

// Status badge for a monthly vehicle: a saved Paid / Upcoming turns into Due soon or Overdue as the date comes.
function pay_shown(array $p): string {
    $ps = isset(PAY_STATUS[(string)$p['pay_status']]) ? $p['pay_status'] : 'upcoming';
    if (($ps === 'paid' || $ps === 'upcoming') && !empty($p['due_at'])) {
        $days = (int)round(((int)$p['due_at'] - today_ts()) / 86400);
        if ($days < 0) return 'overdue';
        if ($days <= DUE_SOON_DAYS) return 'due_soon';
    }
    return $ps;
}

// Message text for 'due', 'reminder' or 'paid'.
// Message to the customer when their parking ends.
function checkout_message(array $p): string {
    global $config;
    $hi = "Hi " . first_name($p) . ", ";
    if (($p['plan'] ?? null) === 'monthly') {
        return $hi . "your monthly parking for {$p['plate']} at {$config['lot_name']} has ended on " . fmt_date((int)$p['out_at']) . ".\n\nThank you for parking with us!";
    }
    return $hi . "your vehicle {$p['plate']} was checked out at {$config['lot_name']} on " . fmt_time((int)$p['out_at'])
         . ".\n\nTotal parking time: " . words((int)$p['out_at'] - (int)$p['in_at']) . ".\n\nThank you!";
}

// Pop-up shown to the owner right after ending a parking: the message, ready to send on WhatsApp.
function checkout_popup(array $p): void { ?>
  <dialog class="pop" data-pop aria-labelledby="pop-title">
  <form method="dialog" class="pop-x"><button class="btn sm ghost" aria-label="Close">✕</button></form>
  <section class="sent">
    <div class="eyebrow"><?= ($p['plan'] ?? null) === 'monthly' ? 'Monthly parking ended' : 'Checked out' ?> · total time <?= h(words((int)$p['out_at'] - (int)$p['in_at'])) ?></div>
    <h2 id="pop-title"><span class="plate"><?= h($p['plate']) ?></span> <?= h($p['name']) ?></h2>
    <p class="muted">Send this message to <?= h(fmt_phone($p['phone'])) ?>?</p>
    <div class="msg-preview"><?= h(checkout_message($p)) ?></div>
    <div class="row-actions">
      <a class="btn" href="<?= h(wa_url($p['phone'], checkout_message($p))) ?>" target="_blank" rel="noopener" data-close>Send on WhatsApp</a>
      <form method="dialog"><button class="btn ghost">Don't send</button></form>
    </div>
  </section>
  </dialog>
<?php }

function monthly_message(array $p, string $kind): string {
    global $config;
    $hi   = "Hi " . first_name($p) . ", ";
    $date = fmt_date((int)$p['due_at']);
    if ($kind === 'due') {
        return $hi . "this is a note that your monthly parking payment for {$p['plate']} at {$config['lot_name']} is due on {$date}.\n\nThank you.";
    }
    if ($kind === 'reminder') {
        $verb = (int)$p['due_at'] < today_ts() ? 'was due on' : 'is due on';
        return $hi . "a reminder that your monthly parking payment for {$p['plate']} at {$config['lot_name']} {$verb} {$date}. Please pay at your earliest convenience.\n\nThank you.";
    }
    return $hi . "we have received your monthly parking payment for {$p['plate']}. Thank you!\n\nYour next due date is {$date}.";
}

// Stops with a clear message if the database is missing an update.
function require_monthly_columns(): void {
    try {
        db()->query('SELECT plan, due_at, pay_status FROM parkings LIMIT 1');
    } catch (PDOException $e) {
        http_response_code(500);
        exit('The database needs a small update for monthly plans. In cPanel > phpMyAdmin, import migrations/001-monthly.sql, then reload this page.');
    }
}

// Permanently remove vehicles that left more than KEEP_ENDED_DAYS ago (deleted or not). Parked ones are never touched.
function purge_old(): void {
    db()->prepare('DELETE FROM parkings WHERE out_at IS NOT NULL AND out_at < ?')->execute([time() - KEEP_ENDED_DAYS * 86400]);
}

// Paid SMS is optional. In India it needs DLT registration and an SMS provider
// (for example MSG91, Fast2SMS or Twilio). Put the provider's API call here later.
function send_sms(array $p): bool {
    return false;
}

function page_head(string $title): void {
    global $config; ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= h($title) ?> · <?= h($config['lot_name']) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500;700&display=swap">
<link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__ . '/assets/style.css') ?>">
</head>
<body>
<?php }

function page_foot(): void { ?>
<script>window.SERVER_NOW = <?= time() ?>;</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script src="assets/app.js?v=<?= filemtime(__DIR__ . '/assets/app.js') ?>"></script>
</body>
</html>
<?php }
