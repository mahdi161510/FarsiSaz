<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$admin = require_admin();
$base  = '..';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    csrf_verify();

    $pid = (int)($_POST['product_id'] ?? 0);
    $stmt = db()->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$pid]);
    $product = $stmt->fetch();

    if ($product !== false) {
        $stmt = db()->prepare('SELECT COUNT(*) FROM purchases WHERE product_id = ?');
        $stmt->execute([$pid]);
        $purchaseCount = (int)$stmt->fetchColumn();

        if ($purchaseCount > 0) {
            db()->prepare('UPDATE products SET is_active = 0 WHERE id = ?')->execute([$pid]);
            flash('info', '«' . $product['title'] . '» ' . fa_num($purchaseCount) . ' خرید داشته؛ حذف نکردم و فقط غیرفعالش کردم تا دانلود خریدارها نشکند.');
        } else {
            if (!empty($product['file_path']) && is_file(PRODUCT_FILES_DIR . '/' . basename($product['file_path']))) {
                @unlink(PRODUCT_FILES_DIR . '/' . basename($product['file_path']));
            }
            if (!empty($product['cover_path']) && is_file(COVERS_DIR . '/' . basename($product['cover_path']))) {
                @unlink(COVERS_DIR . '/' . basename($product['cover_path']));
            }
            db()->prepare('DELETE FROM products WHERE id = ?')->execute([$pid]);
            flash('success', 'فارسی‌ساز «' . $product['title'] . '» حذف شد.');
        }
    }

    redirect('products.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle'])) {
    csrf_verify();
    $pid = (int)($_POST['product_id'] ?? 0);
    db()->prepare('UPDATE products SET is_active = 1 - is_active WHERE id = ?')->execute([$pid]);
    flash('success', 'وضعیت نمایش محصول عوض شد.');
    redirect('products.php');
}

$products = db()->query(
    'SELECT pr.*, (SELECT COUNT(*) FROM purchases p WHERE p.product_id = pr.id) AS purchase_count
     FROM products pr ORDER BY pr.created_at DESC'
)->fetchAll();

$page_title = 'مدیریت فارسی‌سازها';
$active     = 'admin';
require __DIR__ . '/../includes/header.php';
?>

<h1>📦 مدیریت فارسی‌سازها</h1>

<div class="admin-tabs">
  <a href="index.php">📊 نمای کلی</a>
  <a href="products.php" class="active">📦 فارسی‌سازها</a>
  <a href="users.php">👥 کاربران</a>
  <a href="transactions.php">💰 تراکنش‌ها</a>
</div>

<div class="admin-toolbar">
  <span class="meta-line"><?= e(fa_num(count($products))) ?> محصول در جنگل سیلوا</span>
  <a class="btn btn-primary" href="product-edit.php">➕ افزودن فارسی‌ساز</a>
</div>

<div class="card">
  <?php if ($products === []): ?>
    <div class="empty-state"><span class="icon">🌱</span>هنوز محصولی ندارید — اولین نهال را بکارید!</div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data">
        <thead>
          <tr>
            <th>عنوان</th>
            <th>بازی</th>
            <th class="num">قیمت (Leaf)</th>
            <th class="num">فروش</th>
            <th>فایل</th>
            <th>وضعیت</th>
            <th>عملیات</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $p): ?>
            <tr>
              <td><a href="../product.php?id=<?= (int)$p['id'] ?>"><?= e($p['title']) ?></a></td>
              <td><?= e((string)$p['game_name']) ?></td>
              <td class="num"><?= e(fa_num((int)$p['price_leaf'])) ?></td>
              <td class="num"><?= e(fa_num((int)$p['purchase_count'])) ?></td>
              <td><?= !empty($p['file_path']) ? '✅' : '❌' ?></td>
              <td><?= (int)$p['is_active'] === 1 ? '<span class="badge badge-green">فعال</span>' : '<span class="badge badge-red">غیرفعال</span>' ?></td>
              <td>
                <div class="form-actions">
                  <a class="btn btn-ghost btn-sm" href="product-edit.php?id=<?= (int)$p['id'] ?>">ویرایش</a>
                  <form method="post" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="toggle" value="1">
                    <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                    <button class="btn btn-ghost btn-sm" type="submit"><?= (int)$p['is_active'] === 1 ? 'غیرفعال' : 'فعال' ?></button>
                  </form>
                  <form method="post" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="delete" value="1">
                    <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                    <button class="btn btn-danger btn-sm" type="submit" onclick="return confirm('مطمئنید؟')">حذف</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
