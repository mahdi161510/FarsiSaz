<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

if (current_user() !== null) {
    redirect('index.php');
}

$errors = [];
$username = '';
$email    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $username = trim((string)($_POST['username'] ?? ''));
    $email    = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['password_confirm'] ?? '');

    if (!preg_match('/^[A-Za-z0-9_\x{0600}-\x{06FF}]{3,30}$/u', $username)) {
        $errors[] = 'نام کاربری باید ۳ تا ۳۰ نویسه باشد (حروف، عدد و زیرخط).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'ایمیل معتبر نیست.';
    }
    if (mb_strlen($password) < 8) {
        $errors[] = 'رمز عبور باید حداقل ۸ نویسه باشد.';
    }
    if ($password !== $confirm) {
        $errors[] = 'تکرار رمز عبور با خودش همخوانی ندارد.';
    }

    if ($errors === []) {
        $stmt = db()->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$username, $email]);
        if ($stmt->fetch() !== false) {
            $errors[] = 'این نام کاربری یا ایمیل قبلاً ثبت شده است.';
        }
    }

    if ($errors === []) {
        $pdo = db();
        $stmt = $pdo->prepare('INSERT INTO users (username, email, password_hash, leaf_balance) VALUES (?, ?, ?, ?)');
        $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), SIGNUP_BONUS_LEAF]);

        $userId = (int)$pdo->lastInsertId();
        if (SIGNUP_BONUS_LEAF > 0) {
            record_transaction($userId, SIGNUP_BONUS_LEAF, 'signup_bonus', 'هدیه‌ی خوش‌آمدگویی به سیلوا');
        }

        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        login_user($stmt->fetch() ?: []);

        flash('success', 'حساب شما ساخته شد! 🌱 ' . fa_num(SIGNUP_BONUS_LEAF) . ' Leaf هدیه به کیف پولتان اضافه شد.');
        redirect('index.php');
    }
}

$page_title = 'ثبت‌نام';
$active     = '';
require __DIR__ . '/includes/header.php';
?>

<div class="auth-card">
  <div class="card">
    <h2>🌱 ساخت حساب در سیلوا</h2>
    <?php foreach ($errors as $err): ?>
      <div class="flash flash-error"><?= e($err) ?></div>
    <?php endforeach; ?>
    <form method="post" class="form-grid">
      <?= csrf_field() ?>
      <div class="form-row">
        <label for="username">نام کاربری</label>
        <input type="text" id="username" name="username" required value="<?= e($username) ?>">
      </div>
      <div class="form-row">
        <label for="email">ایمیل</label>
        <input type="email" id="email" name="email" required value="<?= e($email) ?>">
      </div>
      <div class="form-row">
        <label for="password">رمز عبور</label>
        <input type="password" id="password" name="password" required>
        <span class="form-hint">حداقل ۸ نویسه</span>
      </div>
      <div class="form-row">
        <label for="password_confirm">تکرار رمز عبور</label>
        <input type="password" id="password_confirm" name="password_confirm" required>
      </div>
      <button class="btn btn-primary" type="submit">ساخت حساب</button>
    </form>
  </div>
  <p class="auth-switch">حساب دارید؟ <a href="login.php">وارد شوید</a></p>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
