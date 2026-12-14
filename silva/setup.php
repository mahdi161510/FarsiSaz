<?php
declare(strict_types=1);

/* ============================================================
 * سیلوا — نصب‌کننده (فقط بار اول!)
 * این فایل را در مرورگر باز کنید: http://localhost/silva/setup.php
 * بعد از نصب موفق، این فایل را حذف کنید.
 * ============================================================ */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

header('Content-Type: text/html; charset=utf-8');

function out(string $html): void
{
    echo $html . "<br>\n";
}

$pdo = db();

/* --- ساخت جداول --- */
$pdo->exec("CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(50) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  leaf_balance INT NOT NULL DEFAULT 0,
  is_admin TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title VARCHAR(190) NOT NULL,
  game_name VARCHAR(190) NULL,
  description TEXT NULL,
  price_leaf INT UNSIGNED NOT NULL DEFAULT 0,
  file_path VARCHAR(255) NULL,
  file_name VARCHAR(255) NULL,
  cover_path VARCHAR(255) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS purchases (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  price_leaf INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_purchase_once (user_id, product_id),
  CONSTRAINT fk_purchases_user FOREIGN KEY (user_id) REFERENCES users (id),
  CONSTRAINT fk_purchases_product FOREIGN KEY (product_id) REFERENCES products (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS transactions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  amount INT NOT NULL,
  type VARCHAR(30) NOT NULL,
  description VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tx_user (user_id),
  CONSTRAINT fk_tx_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

/* --- ساخت پوشه‌های آپلود --- */
foreach ([PRODUCT_FILES_DIR, COVERS_DIR] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}

out('<html lang="fa" dir="rtl"><head><meta charset="utf-8"><title>نصب سیلوا</title></head><body style="font-family:Tahoma; background:#0c1710; color:#e8f3ea; padding:30px; line-height:2;">');
out('<h1>🌳 نصب سیلوا</h1>');
out('<p>✅ جداول دیتابیس ساخته/بررسی شدند.</p>');

/* --- حساب ادمین --- */
$hasAdmin = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE is_admin = 1")->fetchColumn();

if ($hasAdmin > 0) {
    out('<p>✅ حساب ادمین از قبل وجود دارد. نصب کامل است!</p>');
    out('<p>⚠ حالا این فایل (setup.php) را از هاست حذف کنید.</p>');
    out('<p><a style="color:#7ddf64;" href="index.php">رفتن به سایت ←</a></p>');
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $email    = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $email === '' || mb_strlen($password) < 8) {
        out('<p style="color:#f0b3a9;">❌ همه فیلدها را درست پر کنید (رمز حداقل ۸ نویسه).</p>');
    } else {
        $stmt = $pdo->prepare('INSERT INTO users (username, email, password_hash, is_admin) VALUES (?, ?, ?, 1)');
        $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT)]);
        out('<p>✅ حساب ادمین ساخته شد: <strong>' . htmlspecialchars($username, ENT_QUOTES, 'UTF-8') . '</strong></p>');
        out('<p>⚠ حالا این فایل (setup.php) را از هاست حذف کنید.</p>');
        out('<p><a style="color:#7ddf64;" href="login.php">ورود ادمین ←</a></p>');
    }
} else {
    out('<form method="post" style="background:#14291b; padding:20px; border-radius:12px; max-width:420px;">');
    out('<p>حساب ادمین بسازید:</p>');
    out('<p><input name="username" placeholder="نام کاربری ادمین" style="width:100%; padding:8px;" required></p>');
    out('<p><input name="email" type="email" placeholder="ایمیل" style="width:100%; padding:8px;" required></p>');
    out('<p><input name="password" type="password" placeholder="رمز عبور (حداقل ۸ نویسه)" style="width:100%; padding:8px;" required></p>');
    out('<p><button style="padding:10px 20px; cursor:pointer;">ساخت ادمین</button></p>');
    out('</form>');
}

out('</body></html>');
