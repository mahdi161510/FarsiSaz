<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$user = require_login();

$stmt = db()->prepare(
    'SELECT p.id AS purchase_id, p.created_at AS purchased_at, p.price_leaf,
            pr.id AS product_id, pr.title, pr.game_name, pr.file_path
     FROM purchases p JOIN products pr ON pr.id = p.product_id
     WHERE p.user_id = ? ORDER BY p.created_at DESC'
);
$stmt->execute([(int)$user['id']]);
$purchases = $stmt->fetchAll();

$page_title = 'خریدهای من';
$active     = 'purchases';
require __DIR__ . '/includes/header.php';
?>

<div class="card">
  <h2>🌲 خریدهای من</h2>
  <?php if ($purchases === []): ?>
    <div class="empty-state">
      <span class="icon">🍂</span>
      هنوز چیزی نخریده‌اید — <a href="index.php">دیدن فارسی‌سازها</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data">
        <thead>
          <tr>
            <th>فارسی‌ساز</th>
            <th>بازی</th>
            <th class="num">قیمت</th>
            <th>تاریخ خرید</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($purchases as $row): ?>
            <tr>
              <td><a href="product.php?id=<?= (int)$row['product_id'] ?>"><?= e($row['title']) ?></a></td>
              <td><?= e((string)$row['game_name']) ?></td>
              <td class="num"><?= (int)$row['price_leaf'] === 0 ? 'رایگان' : '🍃 ' . e(fa_num((int)$row['price_leaf'])) ?></td>
              <td><?= e(fa_date($row['purchased_at'])) ?></td>
              <td>
                <?php if (!empty($row['file_path'])): ?>
                  <a class="btn btn-primary btn-sm" href="download.php?purchase=<?= (int)$row['purchase_id'] ?>">⬇ دانلود</a>
                <?php else: ?>
                  <span class="badge badge-gold">فایل موجود نیست</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
