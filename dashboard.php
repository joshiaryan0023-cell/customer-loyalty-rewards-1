<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$me = require_customer();
$db = db();
$codes = new Codes($db);
$rewards = new Rewards($db);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        if (($_POST['action'] ?? '') === 'redeem') {
            $r = $codes->redeem($me['id'], (string) ($_POST['code'] ?? ''), client_ip());
            flash("Success! +{$r['points']} points for {$r['product']}. New balance: {$r['balance']}.");
        } elseif (($_POST['action'] ?? '') === 'claim') {
            $rewards->claim($me['id'], (int) ($_POST['reward_id'] ?? 0));
            flash('Reward claimed! The store will contact you about delivery.');
        }
    } catch (UserError $e) {
        flash($e->getMessage(), 'err');
    }
    redirect('dashboard.php');
}

$me = (new Customers($db))->find($me['id']);
$hist = $db->prepare('SELECT delta, reason, note, created_at FROM point_ledger WHERE customer_id = ? ORDER BY id DESC LIMIT 15');
$hist->execute([$me['id']]);
$claims = $db->prepare('SELECT c.status, c.points_spent, c.created_at, r.name FROM claims c JOIN rewards r ON r.id = c.reward_id WHERE c.customer_id = ? ORDER BY c.id DESC LIMIT 10');
$claims->execute([$me['id']]);
page_start('My points', '', ['dashboard.php' => 'My points']);
?>
<section class="grid2">
  <div class="card">
    <p class="muted">Hi <?= e($me['name']) ?></p>
    <p class="big"><?= (int) $me['points_balance'] ?> <small>points</small></p>
    <?php if ($me['status'] === 'blocked'): ?><p class="flash err">Your account is blocked. Please contact the store.</p><?php endif; ?>
    <form method="post" autocomplete="off">
      <?= csrf_field() ?><input type="hidden" name="action" value="redeem">
      <label>Enter the code from inside your box
        <input name="code" required maxlength="24" placeholder="XXXX-XXXX-XXXX-XX" style="text-transform:uppercase" value="<?= e($_GET['code'] ?? '') ?>"></label>
      <button>Redeem code</button>
    </form>
  </div>
  <div class="card">
    <h2>Recent activity</h2>
    <table><?php foreach ($hist->fetchAll() as $h): ?>
      <tr><td><?= e(date('d M', strtotime($h['created_at']))) ?></td><td><?= e($h['note'] ?: $h['reason']) ?></td>
          <td class="<?= $h['delta'] > 0 ? 'pos' : 'neg' ?>"><?= $h['delta'] > 0 ? '+' : '' ?><?= (int) $h['delta'] ?></td></tr>
    <?php endforeach; ?></table>
  </div>
</section>
<h2>Rewards</h2>
<section class="cards">
<?php foreach ($rewards->active() as $r): $can = $me['points_balance'] >= $r['points_cost'] && $r['stock'] > 0 && $me['status'] === 'active'; ?>
  <form class="card" method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="claim"><input type="hidden" name="reward_id" value="<?= (int) $r['id'] ?>">
    <h3><?= e($r['name']) ?></h3><p class="muted"><?= e($r['description']) ?></p>
    <p><strong><?= (int) $r['points_cost'] ?> points</strong> · <?= $r['stock'] > 0 ? (int) $r['stock'] . ' left' : 'out of stock' ?></p>
    <button <?= $can ? '' : 'disabled' ?>>Claim</button>
  </form>
<?php endforeach; ?>
</section>
<h2>My claims</h2>
<table><tr><th>Date</th><th>Reward</th><th>Points</th><th>Status</th></tr>
<?php foreach ($claims->fetchAll() as $c): ?>
  <tr><td><?= e(date('d M Y', strtotime($c['created_at']))) ?></td><td><?= e($c['name']) ?></td><td><?= (int) $c['points_spent'] ?></td><td><span class="pill <?= e($c['status']) ?>"><?= e($c['status']) ?></span></td></tr>
<?php endforeach; ?></table>
<form method="post" action="logout.php"><?= csrf_field() ?><button class="ghost">Log out</button></form>
<?php page_end();
