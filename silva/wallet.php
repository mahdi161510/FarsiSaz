<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$user = require_login();

$stmt = db()->prepare('SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 100');
$stmt->execute([(int)$user['id']]);
$transactions = $stmt->fetchAll();

$page_title = 'کیف پول';
$active     = 'wallet';
require __DIR__ . '/includes/header.php';
?>

<div class="wallet-hero">
  <div>
    <div class="wallet-label">موجودی Leaf شما</div>
    <div class="wallet-balance">🍃 <?= e(fa_num((int)$user['leaf_balance'])) ?> <span class="unit">Leaf</span></div>
  </div>
  <div class="wallet-actions">
    <a class="btn btn-primary" href="buy-leaves.php">💳 خرید Leaf</a>
    <a class="btn btn-ghost" href="earn-leaves.php">📺 دریافت Leaf با تبلیغ</a>
  </div>
</div>

<div class="card">
  <h2>📜 تراکنش‌های اخیر</h2>
  <?php if ($transactions === []): ?>
    <div class="empty-state"><span class="icon">🍃</span>هنوز تراکنشی ثبت نشده است.</div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data">
        <thead>
          <tr>
            <th>نوع</th>
            <th class="num">تغییر موجودی</th>
            <th>توضیح</th>
            <th>تاریخ</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($transactions as $t): ?>
            <tr>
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

<?php require __DIR__ . '/includes/footer.php'; ?>
