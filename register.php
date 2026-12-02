<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
start_session();
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $id = (new Customers(db()))->register((string) ($_POST['name'] ?? ''), (string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''));
        session_regenerate_id(true);
        $_SESSION['cid'] = $id;
        flash('Welcome! Enter your first code below.');
        redirect('dashboard.php');
    } catch (UserError $e) { $err = $e->getMessage(); }
}
page_start('Sign up', '', ['login.php' => 'Log in']);
?>
<form class="card" method="post">
  <h1>Create account</h1>
  <?php if ($err): ?><p class="flash err"><?= e($err) ?></p><?php endif; ?>
  <?= csrf_field() ?>
  <label>Name <input name="name" required maxlength="100" value="<?= e($_POST['name'] ?? '') ?>"></label>
  <label>Email <input name="email" type="email" required maxlength="190" value="<?= e($_POST['email'] ?? '') ?>"></label>
  <label>Password <small>(min 8 characters)</small> <input name="password" type="password" required minlength="8" autocomplete="new-password"></label>
  <button>Sign up</button>
</form>
<?php page_end();
