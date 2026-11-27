<?php
// Shared setup: config, database, session, helpers.
$config = require __DIR__ . '/config.php';
date_default_timezone_set($config['timezone']);

const VTYPES = ['2-wheeler', '3-wheeler', '4-wheeler'];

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
            plate TEXT NOT NULL, vtype TEXT NOT NULL, in_at INTEGER NOT NULL, out_at INTEGER NULL)');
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
    $st = db()->prepare('SELECT * FROM parkings WHERE id = ?');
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

function fmt_phone(string $p): string {
    [$cc, $n] = split_phone($p);
    if ($cc === '1') return '+1 (' . substr($n, 0, 3) . ') ' . substr($n, 3, 3) . '-' . substr($n, 6);
    return '+' . $cc . ' ' . substr($n, 0, 5) . ' ' . substr($n, 5);
}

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

// Free WhatsApp click-to-chat link with the ticket message filled in.
function whatsapp_link(array $p): string {
    global $config;
    $first = explode(' ', trim($p['name']))[0];
    $msg = "Hi {$first}, your vehicle {$p['plate']} is checked in at {$config['lot_name']} on "
         . fmt_time((int)$p['in_at']) . ".\n\nTrack your parking time and show this QR code at pickup:\n"
         . ticket_url($p['id']);
    return 'https://wa.me/' . implode('', split_phone($p['phone'])) . '?text=' . rawurlencode($msg);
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
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php }

function page_foot(): void { ?>
<script>window.SERVER_NOW = <?= time() ?>;</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script src="assets/app.js"></script>
</body>
</html>
<?php }
