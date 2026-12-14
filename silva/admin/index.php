<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$admin = require_admin();
$base  = '..';

$stats = [
    'users'       => (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'products'    => (int)db()->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'purchases'   => (int)db()->query('SELECT COUNT(*) FROM purchases')->fetchColumn(),
    'leaf_spent'  => (int)db()->query('SELECT COALESCE(SUM(price_leaf), 0) FROM purchases')->fetchColumn(),
];

$recent = db()->query(
    'SELECT p.created_at, p.price_leaf, u.username, pr.title
     FROM purchases p
     JOIN users u ON u.id = p.user_id
     JOIN products pr ON pr.id = p.product_id
     ORDER BY p.created_at DESC, p.id DESC
     LIMIT 8'
)->fetchAll();

$page_title = 'داشبورد ادمین';
$active     = 'admin';
require __DIR__ . '/../includes/header.php';
?>

<h1>🛠 داشبورد ادمین سیلوا</h1>
<p class="meta-line" style="margin-bottom:22px;">سلام <?= e($admin['username']) ?>! از اینجا جنگل سیلوا را مدیریت کنید.</p>

<div class="admin-tabs">
  <a href="index.php" class="active">📊 نمای کلی</a>
  <a href="products.php">📦 فارسی‌سازها</a>
  <a href="users.php">👥 کاربران</a>
  <a href="transactions.php">💰 تراکنش‌ها</a>
</div>

<div class="stat-grid">
  <div class="stat-card"><div class="stat-value"><?= e(fa_num($stats['users'])) ?></div><div class="stat-label">👥 کاربر ثبت‌نام‌شده</div></div>
  <div class="stat-card"><div class="stat-value"><?= e(fa_num($stats['products'])) ?></div><div class="stat-label">📦 فارسی‌ساز</div></div>
  <div class="stat-card"><div class="stat-value"><?= e(fa_num($stats['purchases'])) ?></div><div class="stat-label">🛒 خرید موفق</div></div>
  <div class="stat-card"><div class="stat-value">🍃 <?= e(fa_num($stats['leaf_spent'])) ?></div><div class="stat-label">مجموع Leaf خرج‌شده</div></div>
</div>

<div class="card" style="margin-top:24px;">
  <h2>🌱 آخرین خریدها</h2>
  <?php if ($recent === []): ?>
    <div class="empty-state"><span class="icon">🍃</span>هنوز خریدی ثبت نشده است.</div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data">
        <thead>
          <tr><th>کاربر</th><th>فارسی‌ساز</th><th class="num">قیمت</th><th>تاریخ</th></tr>
        </thead>
        <tbody>
          <?php foreach ($recent as $r): ?>
            <tr>
              <td><?= e($r['username']) ?></td>
              <td><?= e($r['title']) ?></td>
              <td class="num"><?= (int)$r['price_leaf'] === 0 ? 'رایگان' : '🍃 ' . e(fa_num((int)$r['price_leaf'])) ?></td>
              <td><?= e(fa_date($r['created_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
