<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$admin = require_admin();
$base  = '..';

foreach ([PRODUCT_FILES_DIR, COVERS_DIR] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}

$id      = (int)($_GET['id'] ?? 0);
$editing = $id > 0;
$product = null;
$errors  = [];

$title = $gameName = $description = '';
$price = 0;
$isActive = 1;

if ($editing) {
    $stmt = db()->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if ($product === false) {
        http_response_code(404);
        exit('محصول پیدا نشد.');
    }
    $title       = (string)$product['title'];
    $gameName    = (string)$product['game_name'];
    $description = (string)$product['description'];
    $price       = (int)$product['price_leaf'];
    $isActive    = (int)$product['is_active'];
}

$dangerousFile = static function (string $name): bool {
    return (bool)preg_match('/\.(php\d*|phtml|phar|cgi|pl|py|sh|htaccess|htpasswd|ini|exe\.php)$/i', $name);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $title       = trim((string)($_POST['title'] ?? ''));
    $gameName    = trim((string)($_POST['game_name'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $price       = (int)($_POST['price_leaf'] ?? 0);
    $isActive    = isset($_POST['is_active']) ? 1 : 0;

    if ($title === '') {
        $errors[] = 'عنوان محصول را وارد کنید.';
    }
    if ($price < 0 || $price > 1000000000) {
        $errors[] = 'قیمت باید عددی بین ۰ تا یک میلیارد Leaf باشد.';
    }

    $productFile = $_FILES['product_file'] ?? null;
    $coverFile   = $_FILES['cover'] ?? null;

    if (!$editing && ($productFile === null || ($productFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE)) {
        $errors[] = 'فایل فارسی‌ساز را بارگذاری کنید (بعداً هم می‌توانید از بخش ویرایش عوضش کنید).';
    }

    $newProductFile = null;
    if ($productFile !== null && ($productFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if ($productFile['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'آپلود فایل محصول خطا داد (کد ' . (int)$productFile['error'] . ') — احتمالاً حجم فایل بیشتر از حد مجاز سرور است.';
        } elseif ($dangerousFile($productFile['name'])) {
            $errors[] = 'این نوع فایل مجاز نیست.';
        } else {
            $newProductFile = [
                'tmp'  => $productFile['tmp_name'],
                'orig' => $productFile['name'],
                'dest' => uniqid('p_', true) . '__' . safe_filename($productFile['name']),
            ];
        }
    }

    $newCover = null;
    if ($coverFile !== null && ($coverFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if ($coverFile['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'آپلود کاور خطا داد (کد ' . (int)$coverFile['error'] . ').';
        } else {
            $info = @getimagesize($coverFile['tmp_name']);
            if ($info === false) {
                $errors[] = 'کاور باید یک تصویر واقعی باشد (JPG/PNG/WebP).';
            } else {
                $ext = image_type_to_extension($info[2], false);
                if (!in_array($ext, ['jpeg', 'png', 'webp', 'gif'], true)) {
                    $errors[] = 'فرمت کاور باید JPG، PNG، WebP یا GIF باشد.';
                } else {
                    $newCover = ['tmp' => $coverFile['tmp_name'], 'dest' => uniqid('c_', true) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext)];
                }
            }
        }
    }

    if ($errors === []) {
        $pdo = db();

        try {
            $pdo->beginTransaction();

            if ($editing) {
                $stmt = $pdo->prepare(
                    'UPDATE products SET title = ?, game_name = ?, description = ?, price_leaf = ?, is_active = ? WHERE id = ?'
                );
                $stmt->execute([$title, $gameName, $description, $price, $isActive, $id]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO products (title, game_name, description, price_leaf, is_active) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$title, $gameName, $description, $price, $isActive]);
                $id = (int)$pdo->lastInsertId();
            }

            if ($newProductFile !== null) {
                if (!move_uploaded_file($newProductFile['tmp'], PRODUCT_FILES_DIR . '/' . $newProductFile['dest'])) {
                    throw new RuntimeException('move product file failed');
                }
                if (!empty($product['file_path']) && is_file(PRODUCT_FILES_DIR . '/' . basename($product['file_path']))) {
                    @unlink(PRODUCT_FILES_DIR . '/' . basename($product['file_path']));
                }
                $pdo->prepare('UPDATE products SET file_path = ?, file_name = ? WHERE id = ?')
                    ->execute([$newProductFile['dest'], $newProductFile['orig'], $id]);
            }

            if ($newCover !== null) {
                if (!move_uploaded_file($newCover['tmp'], COVERS_DIR . '/' . $newCover['dest'])) {
                    throw new RuntimeException('move cover failed');
                }
                if (!empty($product['cover_path']) && is_file(COVERS_DIR . '/' . basename($product['cover_path']))) {
                    @unlink(COVERS_DIR . '/' . basename($product['cover_path']));
                }
                $pdo->prepare('UPDATE products SET cover_path = ? WHERE id = ?')
                    ->execute([$newCover['dest'], $id]);
            }

            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($newProductFile !== null && is_file(PRODUCT_FILES_DIR . '/' . $newProductFile['dest'])) {
                @unlink(PRODUCT_FILES_DIR . '/' . $newProductFile['dest']);
            }
            if ($newCover !== null && is_file(COVERS_DIR . '/' . $newCover['dest'])) {
                @unlink(COVERS_DIR . '/' . $newCover['dest']);
            }
            $errors[] = 'ذخیره‌سازی ناموفق بود. دسترسی نوشتن پوشه uploads را بررسی کنید.';
        }

        if ($errors === []) {
            flash('success', $editing ? 'تغییرات ذخیره شد. 🌿' : 'فارسی‌ساز جدید به جنگل سیلوا اضافه شد! 🌳');
            redirect('products.php');
        }
    }
}

$page_title = $editing ? 'ویرایش فارسی‌ساز' : 'افزودن فارسی‌ساز';
$active     = 'admin';
require __DIR__ . '/../includes/header.php';
?>

<h1><?= $editing ? '✏️ ویرایش فارسی‌ساز' : '➕ افزودن فارسی‌ساز' ?></h1>

<div class="admin-tabs">
  <a href="index.php">📊 نمای کلی</a>
  <a href="products.php" class="active">📦 فارسی‌سازها</a>
  <a href="users.php">👥 کاربران</a>
  <a href="transactions.php">💰 تراکنش‌ها</a>
</div>

<div class="card" style="max-width:720px;">
  <?php foreach ($errors as $err): ?>
    <div class="flash flash-error"><?= e($err) ?></div>
  <?php endforeach; ?>

  <form method="post" enctype="multipart/form-data" class="form-grid">
    <?= csrf_field() ?>
    <div class="form-row">
      <label for="title">عنوان فارسی‌ساز *</label>
      <input type="text" id="title" name="title" required value="<?= e($title) ?>" placeholder="مثلاً: فارسی‌ساز کامل Mafia III">
    </div>
    <div class="form-row">
      <label for="game_name">نام بازی</label>
      <input type="text" id="game_name" name="game_name" value="<?= e($gameName) ?>" placeholder="مثلاً: Mafia III: Definitive Edition">
    </div>
    <div class="form-row">
      <label for="description">توضیحات</label>
      <textarea id="description" name="description" placeholder="چی را پوشش می‌دهد؟ چند درصد ترجمه شده؟ نصبش چطور است؟"><?= e($description) ?></textarea>
    </div>
    <div class="form-row">
      <label for="price_leaf">قیمت (Leaf)</label>
      <input type="number" id="price_leaf" name="price_leaf" min="0" max="1000000000" step="1" value="<?= (int)$price ?>">
      <span class="form-hint">۰ = رایگان</span>
    </div>
    <div class="form-row">
      <label for="product_file">فایل فارسی‌ساز <?= $editing ? '(برای تعویض انتخاب کنید)' : '*' ?></label>
      <input type="file" id="product_file" name="product_file">
      <?php if ($editing && !empty($product['file_name'])): ?>
        <span class="form-hint">فایل فعلی: <?= e($product['file_name']) ?></span>
      <?php endif; ?>
    </div>
    <div class="form-row">
      <label for="cover">تصویر کاور (اختیاری — JPG/PNG/WebP)</label>
      <input type="file" id="cover" name="cover" accept="image/*">
    </div>
    <div class="checkbox-row">
      <input type="checkbox" id="is_active" name="is_active" value="1" <?= $isActive === 1 ? 'checked' : '' ?>>
      <label for="is_active" style="margin:0;">نمایش در فروشگاه</label>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?= $editing ? 'ذخیره تغییرات' : 'افزودن محصول' ?></button>
      <a class="btn btn-ghost" href="products.php">انصراف</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
