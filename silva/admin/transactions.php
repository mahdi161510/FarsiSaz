<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$admin = require_admin();
$base  = '..';

$type = (string)($_GET['type'] ?? '');
$allowedTypes = ['purchase', 'admin_grant', 'signup_bonus', 'ad_reward', 'buy_leaves'];

if ($type !== '' && in_array($type, $allowedTypes, true)) {
    $stmt = db()->prepare(
        'SELECT t.*, u.username FROM transactions t JOIN users u ON u.id = t.user_id
         WHERE t.type = ? ORDER BY t.created_at DESC, t.id DESC LIMIT 300'
    );
    $stmt->execute([$type]);
    $transactions = $stmt->fetchAll();
} else {
    $type = '';
    $transactions = db()->query(
        'SELECT t.*, u.username FROM transactions t JOIN users u ON u.id = t.user_id
         ORDER BY t.created_at DESC, t.id DESC LIMIT 300'
    )->fetchAll();
}

$page_title = 'تراکنش‌های Leaf';
$active     = 'admin';
require __DIR__ . '/../includes/header.php';
?>

<h1>💰 تراکنش‌های Leaf</h1>

<div class="admin-tabs">
  <a href="index.php">📊 نمای کلی</a>
  <a href="products.php">📦 فارسی‌سازها</a>
  <a href="users.php">👥 کاربران</a>
  <a href="transactions.php" class="active">💰 تراکنش‌ها</a>
</div>

<div class="admin-toolbar">
  <form method="get">
    <select name="type" onchange="this.form.submit()">
      <option value="">همه‌ی تراکنش‌ها</option>
      <?php foreach ($allowedTypes as $t): ?>
        <option value="<?= e($t) ?>" <?= $type === $t ? 'selected' : '' ?>><?= e(transaction_type_label($t)) ?></option>
      <?php endforeach; ?>
    </select>
  </form>
  <span class="meta-line">۳۰۰ تراکنش آخر</span>
</div>

<div class="card">
  <?php if ($transactions === []): ?>
    <div class="empty-state"><span class="icon">🍃</span>تراکنشی ثبت نشده است.</div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data">
        <thead>
          <tr>
            <th>کاربر</th>
            <th>نوع</th>
            <th class="num">تغییر موجودی</th>
            <th>توضیح</th>
            <th>تاریخ</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($transactions as $t): ?>
            <tr>
              <td><?= e($t['username']) ?></td>
              <td><?= e(transaction_type_label($t['type'])) ?></td>
              <td class="num <?= (int)$t['amount'] >= 0 ? 'amount-pos' : 'amount-neg' ?>">
                <?= (int)$t['amount'] >= 0 ? '+' : '' ?><?= e(fa_num((int)$t['amount'])) ?>
              </td>
              <td><?= e((string)$t['description']) ?></td>
              <td><?= e(fa_date($t['created_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
