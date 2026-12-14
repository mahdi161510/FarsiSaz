<?php
declare(strict_types=1);

/* ============================================================
 * سیلوا — تنظیمات سایت
 * این فایل را با اطلاعات XAMPP خودتان ویرایش کنید.
 * ============================================================ */

define('SITE_NAME', 'سیلوا');
define('SITE_TAGLINE', 'بازار فارسی‌سازهای بازی');

/* --- اتصال دیتابیس (پیش‌فرض XAMPP) --- */
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'silva');
define('DB_USER', 'root');
define('DB_PASS', '');

/* --- هدیه‌ی ثبت‌نام (به ازای هر کاربر تازه) --- */
define('SIGNUP_BONUS_LEAF', 50);

/* --- مسیرهای آپلود --- */
define('UPLOAD_DIR', __DIR__ . '/uploads');
define('PRODUCT_FILES_DIR', UPLOAD_DIR . '/products');
define('COVERS_DIR', UPLOAD_DIR . '/covers');

/* --- سایر تنظیمات --- */
date_default_timezone_set('Asia/Tehran');
