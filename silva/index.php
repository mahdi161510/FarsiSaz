<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$user = current_user();

$products = db()->query(
    'SELECT id, title, game_name, description, price_leaf, cover_path, is_active
     FROM products WHERE is_active = 1 ORDER BY created_at DESC'
)->fetchAll();

$ownedIds = [];
if ($user !== null) {
    $stmt = db()->prepare('SELECT product_id FROM purchases WHERE user_id = ?');
    $stmt->execute([(int)$user['id']]);
    $ownedIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

$page_title = 'خانه';
$active     = 'home';
require __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="hero-leaf">🌳</div>
  <h1>به <span class="accent">سیلوا</span> خوش آمدید</h1>
  <p>
    جنگلِ فارسی‌سازهای بازی — اینجا ترجمه‌های فارسی بازی‌های مورد علاقه‌تان را با
    <strong>Leaf 🍃</strong>خریداری می‌کنید؛ ارز درختی سیلوا.
  </p>
  <?php if ($user === null): ?>
    <a class="btn btn-primary btn-lg" href="register.php">🌱 ساخت حساب رایگان</a>
  <?php else: ?>
    <a class="btn btn-primary btn-lg" href="#products">دیدن فارسی‌سازها</a>
  <?php endif; ?>
</section>

<h2 class="section-title">🌲 فارسی‌سازها <span class="line"></span></h2>

<?php if ($products === []): ?>
  <div class="card empty-state">
    <span class="icon">🌱</span>
    هنوز هیچ فارسی‌سازی رونده نشده — به‌زودی اولین نهال‌ها کاشته می‌شوند!
  </div>
<?php else: ?>
  <div class="product-grid">
    <?php foreach ($products as $p): ?>
      <?php $owned = in_array((string)$p['id'], $ownedIds, true); ?>
      <article class="product-card">
        <div class="product-cover">
          <?php if (!empty($p['cover_path'])): ?>
            <img src="uploads/covers/<?= e($p['cover_path']) ?>" alt="<?= e($p['title']) ?>">
          <?php else: ?>🌳<?php endif; ?>
        </div>
        <div class="product-body">
          <?php if (!empty($p['game_name'])): ?>
            <span class="product-game">🎮 <?= e($p['game_name']) ?></span>
          <?php endif; ?>
          <h3 class="product-title"><a href="product.php?id=<?= (int)$p['id'] ?>"><?= e($p['title']) ?></a></h3>
          <p class="product-desc"><?= e(mb_substr(strip_tags((string)$p['description']), 0, 90)) ?></p>
          <div class="product-foot">
            <?php if ($owned): ?>
              <span class="badge badge-green">✓ خریداری‌شده</span>
            <?php elseif ((int)$p['price_leaf'] === 0): ?>
              <span class="price-tag price-free">رایگان</span>
            <?php else: ?>
              <span class="price-tag">🍃 <?= e(fa_num((int)$p['price_leaf'])) ?></span>
            <?php endif; ?>
            <a class="btn btn-ghost btn-sm" href="product.php?id=<?= (int)$p['id'] ?>">مشاهده</a>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
