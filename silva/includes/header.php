<?php
declare(strict_types=1);

/* $base: پیشوند مسیر برای وقتی صفحه در زیرپوشه (مثل admin/) است */
$base        = $base ?? '';
$page_title  = $page_title ?? '';
$active      = $active ?? '';
$in_admin    = ($active === 'admin');
$user        = current_user();
$flashes     = take_flashes();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title !== '' ? $page_title . ' — ' . SITE_NAME : SITE_NAME . ' | ' . SITE_TAGLINE) ?></title>
<link rel="icon" type="image/svg+xml" href="<?= e($base) ?>assets/img/logo.svg">
<link rel="stylesheet" href="<?= e($base) ?>assets/css/style.css">
</head>
<body>
<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="<?= e($base) ?>index.php">
      <img src="<?= e($base) ?>assets/img/logo.svg" alt="" width="34" height="34">
      <span class="brand-name">سیلوا</span>
    </a>
    <nav class="main-nav">
      <a href="<?= e($base) ?>index.php" class="<?= $active === 'home' ? 'active' : '' ?>">خانه</a>
      <?php if ($user !== null): ?>
        <a href="<?= e($base) ?>wallet.php" class="<?= $active === 'wallet' ? 'active' : '' ?>">کیف پول</a>
        <a href="<?= e($base) ?>my-purchases.php" class="<?= $active === 'purchases' ? 'active' : '' ?>">خریدهای من</a>
        <?php if ((int)$user['is_admin'] === 1): ?>
          <a href="<?= $in_admin ? 'index.php' : 'admin/index.php' ?>" class="nav-admin <?= $active === 'admin' ? 'active' : '' ?>">🛠 داشبورد ادمین</a>
        <?php endif; ?>
      <?php endif; ?>
    </nav>
    <div class="header-side">
      <?php if ($user !== null): ?>
        <a class="leaf-pill" href="<?= e($base) ?>wallet.php" title="موجودی Leaf شما">🍃 <?= e(fa_num($user['leaf_balance'])) ?> <span>Leaf</span></a>
        <a class="user-chip" href="<?= e($base) ?>profile.php"><?= e($user['username']) ?></a>
        <a class="btn btn-ghost btn-sm" href="<?= e($base) ?>logout.php">خروج</a>
      <?php else: ?>
        <a class="btn btn-ghost btn-sm" href="<?= e($base) ?>login.php">ورود</a>
        <a class="btn btn-primary btn-sm" href="<?= e($base) ?>register.php">ثبت‌نام</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<?php if ($flashes !== []): ?>
  <div class="container flash-stack">
    <?php foreach ($flashes as $f): ?>
      <div class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<main class="container main-content">
