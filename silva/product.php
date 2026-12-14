<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = db()->prepare('SELECT * FROM products WHERE id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();

if ($product === false || ((int)$product['is_active'] !== 1 && (current_user()['is_admin'] ?? 0) !== 1)) {
    http_response_code(404);
    exit('این فارسی‌ساز پیدا نشد.');
}

$user     = current_user();
$owned    = false;
$purchase = null;

if ($user !== null) {
    $stmt = db()->prepare('SELECT * FROM purchases WHERE user_id = ? AND product_id = ?');
    $stmt->execute([(int)$user['id'], $id]);
    $purchase = $stmt->fetch();
    $owned    = $purchase !== false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buy'])) {
    csrf_verify();
    $user = require_login();

    if ($owned) {
        flash('info', 'این فارسی‌ساز را قبلاً خریده‌اید — از «خریدهای من» قابل دانلود است.');
        redirect('my-purchases.php');
    }

    $price = (int)$product['price_leaf'];
    $pdo   = db();

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT leaf_balance FROM users WHERE id = ? FOR UPDATE');
        $stmt->execute([(int)$user['id']]);
        $balance = (int)$stmt->fetchColumn();

        if ($balance < $price) {
            $pdo->rollBack();
            flash('error', 'Leaf کافی ندارید! موجودی شما ' . fa_num($balance) . ' Leaf است و این فارسی‌ساز ' . fa_num($price) . ' Leaf می‌خواهد.');
            redirect('product.php?id=' . $id);
        }

        $stmt = $pdo->prepare('UPDATE users SET leaf_balance = leaf_balance - ? WHERE id = ?');
        $stmt->execute([$price, (int)$user['id']]);

        $stmt = $pdo->prepare('INSERT INTO purchases (user_id, product_id, price_leaf) VALUES (?, ?, ?)');
        $stmt->execute([(int)$user['id'], $id, $price]);

        record_transaction(
            (int)$user['id'],
            -$price,
            'purchase',
            'خرید فارسی‌ساز: ' . $product['title']
        );

        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(500);
        exit('خطا در ثبت خرید. دوباره تلاش کنید.');
    }

    flash('success', 'خرید انجام شد! 🌿 «' . $product['title'] . '» حالا در خریدهای شماست.');
    redirect('my-purchases.php');
}

$page_title = $product['title'];
$active     = 'home';
require __DIR__ . '/includes/header.php';
?>

<div class="product-page">
  <div class="card">
    <div class="product-cover">
      <?php if (!empty($product['cover_path'])): ?>
        <img src="uploads/covers/<?= e($product['cover_path']) ?>" alt="<?= e($product['title']) ?>">
      <?php else: ?>🌳<?php endif; ?>
    </div>
    <h1 style="margin:18px 0 4px;"><?= e($product['title']) ?></h1>
    <?php if (!empty($product['game_name'])): ?>
      <p class="product-game">🎮 بازی: <?= e($product['game_name']) ?></p>
    <?php endif; ?>
    <div style="margin-top:16px; white-space:pre-wrap;"><?= e((string)$product['description']) ?></div>
    <p class="meta-line" style="margin-top:20px;">📅 افزوده‌شده در <?= e(fa_date($product['created_at'])) ?></p>
  </div>

  <div class="card buy-box">
    <?php if ((int)$product['price_leaf'] === 0): ?>
      <div class="price-line price-free">رایگان</div>
    <?php else: ?>
      <div class="price-line">🍃 <?= e(fa_num((int)$product['price_leaf'])) ?> <span style="font-size:1rem; color:var(--muted);">Leaf</span></div>
    <?php endif; ?>

    <?php if ($user === null): ?>
      <p class="meta-line">برای خرید اول وارد حساب خود شوید.</p>
      <a class="btn btn-primary btn-lg" style="width:100%;" href="login.php">ورود / ثبت‌نام</a>
    <?php elseif ($owned): ?>
      <div class="owned-note">✓ این فارسی‌ساز را خریده‌اید</div>
      <a class="btn btn-primary btn-lg" style="width:100%;" href="download.php?purchase=<?= (int)$purchase['id'] ?>">⬇ دانلود فایل</a>
    <?php else: ?>
      <?php if ((int)$user['leaf_balance'] < (int)$product['price_leaf']): ?>
        <p class="meta-line" style="color:var(--red);">موجودی شما کافی نیست — کیف پول شما: 🍃 <?= e(fa_num((int)$user['leaf_balance'])) ?></p>
        <div class="form-actions" style="margin-bottom:12px;">
          <a class="btn btn-ghost btn-sm" href="buy-leaves.php">خرید Leaf (به‌زودی)</a>
          <a class="btn btn-ghost btn-sm" href="earn-leaves.php">دریافت Leaf با تبلیغ (به‌زودی)</a>
        </div>
      <?php endif; ?>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="buy" value="1">
        <button class="btn btn-primary btn-lg" style="width:100%;" type="submit" <?= (int)$product['is_active'] !== 1 ? 'disabled' : '' ?>>
          🛒 خرید با Leaf
        </button>
      </form>
      <p class="meta-line" style="margin-top:12px;">موجودی شما: 🍃 <?= e(fa_num((int)$user['leaf_balance'])) ?></p>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
