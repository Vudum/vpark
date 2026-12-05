<?php
require __DIR__ . '/app.php';

if (is_owner()) { header('Location: dashboard.php'); exit; }

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $u = $_POST['user'] ?? '';
    $p = $_POST['pass'] ?? '';
    if ($config['owner_pass_hash'] !== ''
        && hash_equals($config['owner_user'], $u)
        && password_verify($p, $config['owner_pass_hash'])) {
        session_regenerate_id(true);
        $_SESSION['owner'] = true;
        header('Location: dashboard.php');
        exit;
    }
    sleep(1); // slows down password guessing
    $err = $config['owner_pass_hash'] === ''
        ? 'No password is set yet. Open setup.php to create one.'
        : 'Wrong username or password.';
}

page_head('Owner login'); ?>
<main class="wrap narrow">
  <a class="back" href="index.php">← Home</a>
  <div class="brand"><div class="sign">P</div><div><h1><?= h($config['lot_name']) ?></h1><p>Owner login</p></div></div>
  <form method="post" class="panel">
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
    <?php if ($err): ?><div class="alert"><?= h($err) ?></div><?php endif; ?>
    <div class="field"><label for="user">Username</label><input id="user" name="user" required autocomplete="username"></div>
    <div class="field"><label for="pass">Password</label><input id="pass" name="pass" type="password" required autocomplete="current-password"></div>
    <button class="btn" type="submit">Log in</button>
  </form>
</main>
<?php page_foot();
