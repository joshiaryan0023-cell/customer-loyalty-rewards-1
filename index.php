<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if (current_customer()) { redirect('dashboard.php'); }
page_start('Welcome', '', ['login.php' => 'Log in', 'register.php' => 'Sign up']);
?>
<section class="hero">
  <h1>Buy. Scan. Earn.</h1>
  <p>Every box has a secret reward code inside. Sign up, enter the code and collect points for free rewards.</p>
  <p><a class="btn" href="register.php">Create free account</a> <a class="btn ghost" href="login.php">Log in</a></p>
</section>
<?php page_end();
