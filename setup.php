<?php
// One-time helper: turns your chosen password into a hash for config.php.
// DELETE THIS FILE from the server after you have copied the hash.
$hash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && strlen($_POST['pass'] ?? '') >= 8) {
    $hash = password_hash($_POST['pass'], PASSWORD_DEFAULT);
}
?>
<!doctype html>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sri Venkata Chaitanya Parking setup</title>
<style>body{font:15px system-ui;max-width:560px;margin:40px auto;padding:0 16px}input,button{font:inherit;padding:8px}code{display:block;word-break:break-all;background:#eee;padding:10px;margin:10px 0}</style>
<h1>Sri Venkata Chaitanya Parking password setup</h1>
<form method="post">
  <p>Choose an owner password (at least 8 characters):</p>
  <input name="pass" type="password" minlength="8" required> <button>Make hash</button>
</form>
<?php if ($hash): ?>
  <p>Paste this into <b>config.php</b> as <b>owner_pass_hash</b>:</p>
  <code><?= htmlspecialchars($hash) ?></code>
  <p><b>Now delete setup.php from the server.</b></p>
<?php endif; ?>
