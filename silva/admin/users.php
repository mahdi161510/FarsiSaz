<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$admin = require_admin();
$base  = '..';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grant'])) {
    csrf_verify();

    $uid    = (int)($_POST['user_id'] ?? 0);
    $amount = (int)($_POST['amount'] ?? 0);
    $note   = trim((string)($_POST['note'] ?? ''));

    if ($uid <= 0 || $amount === 0) {
        flash('error', 'کاربر و مبلغ ( غیر از صفر ) را مشخص کنید.');
    } else {
        $stmt = db()->prepare('UPDATE users SET leaf_balance = leaf_balance + ? WHERE id = ?');
        $stmt->execute([$amount, $uid]);

        if ($stmt->rowCount() === 0) {
            flash('error', 'کاربر پیدا نشد.');
        } else {
            record_transaction($uid, $amount, 'admin_grant', $note !== '' ? $note : 'تنظیم دستی موجودی توسط ادمین');
            flash('success', 'موجودی کاربر ' . ($amount > 0 ? 'به میزان ' : 'کم شد به میزان ') . fa_num(abs($amount)) . ' Leaf تغییر کرد.');
        }
    }

    redirect('users.php' . (isset($_POST['q']) && $_POST['q'] !== '' ? '?q=' . urlencode((string)$_POST['q']) : ''));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_admin'])) {
    csrf_verify();

    $uid = (int)($_POST['user_id'] ?? 0);
    if ($uid === (int)$admin['id']) {
        flash('error', 'نمی‌توانید ادمین بودن خودتان را عوض کنید.');
    } else {
        db()->prepare('UPDATE users SET is_admin = 1 - is_admin WHERE id = ?')->execute([$uid]);
        flash('success', 'وضعیت ادمین کاربر عوض شد.');
    }
    redirect('users.php');
}

$q = trim((string)($_GET['q'] ?? ''));

if ($q !== '') {
    $stmt = db()->prepare('SELECT * FROM users WHERE username LIKE ? OR email LIKE ? ORDER BY created_at DESC LIMIT 200');
    $stmt->execute(['%' . $q . '%', '%' . $q . '%']);
    $users = $stmt->fetchAll();
} else {
    $users = db()->query('SELECT * FROM users ORDER BY created_at DESC LIMIT 200')->fetchAll();
}

$page_title = 'مدیریت کاربران';
$active     = 'admin';
require __DIR__ . '/../includes/header.php';
?>

<h1>👥 مدیریت کاربران</h1>

<div class="admin-tabs">
  <a href="index.php">📊 نمای کلی</a>
  <a href="products.php">📦 فارسی‌سازها</a>
  <a href="users.php" class="active">👥 کاربران</a>
  <a href="transactions.php">💰 تراکنش‌ها</a>
</div>

<div class="admin-toolbar">
  <form method="get">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="جستجوی نام کاربری یا ایمیل…">
    <button class="btn btn-ghost btn-sm" type="submit">جستجو</button>
  </form>
  <span class="meta-line"><?= e(fa_num(count($users))) ?> کاربر</span>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="data">
      <thead>
        <tr>
          <th>نام کاربری</th>
          <th>ایمیل</th>
          <th class="num">موجودی Leaf</th>
          <th>نقش</th>
          <th>عضویت</th>
          <th>افزودن/کم‌کردن Leaf</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td><?= e($u['username']) ?> <?= (int)$u['id'] === (int)$admin['id'] ? '(شما)' : '' ?></td>
            <td><?= e($u['email']) ?></td>
            <td class="num">🍃 <?= e(fa_num((int)$u['leaf_balance'])) ?></td>
            <td>
              <?= (int)$u['is_admin'] === 1 ? '<span class="badge badge-gold">ادمین</span>' : '<span class="badge badge-green">کاربر</span>' ?>
              <?php if ((int)$u['id'] !== (int)$admin['id']): ?>
                <form method="post" style="display:inline; margin-inline-start:6px;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="toggle_admin" value="1">
                  <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                  <button class="btn btn-ghost btn-sm" type="submit" onclick="return confirm('نقش این کاربر عوض شود؟')">تغییر نقش</button>
                </form>
              <?php endif; ?>
            </td>
            <td><?= e(fa_date($u['created_at'])) ?></td>
            <td>
              <form method="post" class="form-actions" style="gap:6px;">
                <?= csrf_field() ?>
                <input type="hidden" name="grant" value="1">
                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                <input type="hidden" name="q" value="<?= e($q) ?>">
                <input type="number" name="amount" placeholder="مثلاً 100 یا -50" style="width:130px; padding:6px 10px;" required>
                <input type="text" name="note" placeholder="دلیل (اختیاری)" style="width:150px; padding:6px 10px;">
                <button class="btn btn-primary btn-sm" type="submit">ثبت</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
