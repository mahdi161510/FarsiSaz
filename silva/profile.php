<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$user   = require_login();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    csrf_verify();

    $current = (string)($_POST['current_password'] ?? '');
    $new     = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['new_password_confirm'] ?? '');

    if (!password_verify($current, $user['password_hash'])) {
        $errors[] = 'رمز عبور فعلی اشتباه است.';
    }
    if (mb_strlen($new) < 8) {
        $errors[] = 'رمز عبور جدید باید حداقل ۸ نویسه باشد.';
    }
    if ($new !== $confirm) {
        $errors[] = 'تکرار رمز جدید همخوانی ندارد.';
    }

    if ($errors === []) {
        $stmt = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([password_hash($new, PASSWORD_DEFAULT), (int)$user['id']]);
        flash('success', 'رمز عبور با موفقیت عوض شد. 🌿');
        redirect('profile.php');
    }
}

$page_title = 'حساب من';
$active     = '';
require __DIR__ . '/includes/header.php';
?>

<div class="auth-card" style="max-width:520px;">
  <?php foreach ($errors as $err): ?>
    <div class="flash flash-error"><?= e($err) ?></div>
  <?php endforeach; ?>

  <div class="card">
    <h2>👤 حساب من</h2>
    <table class="data">
      <tr><td>نام کاربری</td><td><strong><?= e($user['username']) ?></strong></td></tr>
      <tr><td>ایمیل</td><td><?= e($user['email']) ?></td></tr>
      <tr><td>موجودی Leaf</td><td>🍃 <?= e(fa_num((int)$user['leaf_balance'])) ?></td></tr>
      <tr><td>عضویت از</td><td><?= e(fa_date($user['created_at'])) ?></td></tr>
      <tr><td>نقش</td><td><?= (int)$user['is_admin'] === 1 ? '🛠 ادمین' : 'کاربر' ?></td></tr>
    </table>
  </div>

  <div class="card">
    <h2>🔒 تغییر رمز عبور</h2>
    <form method="post" class="form-grid">
      <?= csrf_field() ?>
      <input type="hidden" name="change_password" value="1">
      <div class="form-row">
        <label for="current_password">رمز عبور فعلی</label>
        <input type="password" id="current_password" name="current_password" required>
      </div>
      <div class="form-row">
        <label for="new_password">رمز عبور جدید</label>
        <input type="password" id="new_password" name="new_password" required>
      </div>
      <div class="form-row">
        <label for="new_password_confirm">تکرار رمز جدید</label>
        <input type="password" id="new_password_confirm" name="new_password_confirm" required>
      </div>
      <button class="btn btn-primary" type="submit">ثبت تغییر رمز</button>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
