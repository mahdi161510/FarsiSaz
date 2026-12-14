<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

if (current_user() !== null) {
    redirect('index.php');
}

$errors = [];
$login  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $login    = trim((string)($_POST['login'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($login === '' || $password === '') {
        $errors[] = 'نام کاربری و رمز عبور را وارد کنید.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();

        if ($user === false || !password_verify($password, $user['password_hash'])) {
            $errors[] = 'نام کاربری یا رمز عبور اشتباه است.';
        } else {
            login_user($user);
            flash('success', 'خوش آمدید، ' . $user['username'] . '! 🌳');
            redirect('index.php');
        }
    }
}

$page_title = 'ورود';
$active     = '';
require __DIR__ . '/includes/header.php';
?>

<div class="auth-card">
  <div class="card">
    <h2>🔑 ورود به سیلوا</h2>
    <?php foreach ($errors as $err): ?>
      <div class="flash flash-error"><?= e($err) ?></div>
    <?php endforeach; ?>
    <form method="post" class="form-grid">
      <?= csrf_field() ?>
      <div class="form-row">
        <label for="login">نام کاربری یا ایمیل</label>
        <input type="text" id="login" name="login" required value="<?= e($login) ?>" autofocus>
      </div>
      <div class="form-row">
        <label for="password">رمز عبور</label>
        <input type="password" id="password" name="password" required>
      </div>
      <button class="btn btn-primary" type="submit">ورود</button>
    </form>
  </div>
  <p class="auth-switch">حساب ندارید؟ <a href="register.php">ثبت‌نام کنید</a></p>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
