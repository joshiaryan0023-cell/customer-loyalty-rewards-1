<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
start_session();
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $c = (new Customers(db()))->authenticate((string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''), client_ip());
        session_regenerate_id(true);
        $_SESSION['cid'] = $c['id'];
        redirect('dashboard.php');
    } catch (UserError $e) { $err = $e->getMessage(); }
}
page_start('Log in', '', ['register.php' => 'Sign up']);
?>
<form class="card" method="post">
  <h1>Log in</h1>
  <?php if ($err): ?><p class="flash err"><?= e($err) ?></p><?php endif; ?>
  <?= csrf_field() ?>
  <label>Email <input name="email" type="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
  <label>Password <input name="password" type="password" required autocomplete="current-password"></label>
  <button>Log in</button>
</form>
<?php page_end();
