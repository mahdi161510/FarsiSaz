<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$user     = require_login();
$purchase = null;

if (isset($_GET['product'])) {
    $stmt = db()->prepare('SELECT p.*, pr.file_path, pr.file_name, pr.title FROM purchases p JOIN products pr ON pr.id = p.product_id WHERE p.user_id = ? AND p.product_id = ?');
    $stmt->execute([(int)$user['id'], (int)$_GET['product']]);
    $purchase = $stmt->fetch();
} else {
    $pid = (int)($_GET['purchase'] ?? 0);
    $stmt = db()->prepare('SELECT p.*, pr.file_path, pr.file_name, pr.title FROM purchases p JOIN products pr ON pr.id = p.product_id WHERE p.id = ? AND p.user_id = ?');
    $stmt->execute([$pid, (int)$user['id']]);
    $purchase = $stmt->fetch();
}

if ($purchase === false) {
    http_response_code(404);
    exit('چنین خریدی برای حساب شما ثبت نشده است.');
}

if ($purchase['file_path'] === null || $purchase['file_path'] === '') {
    http_response_code(404);
    exit('فایلی برای این محصول بارگذاری نشده است. با ادمین سایت تماس بگیرید.');
}

$path = PRODUCT_FILES_DIR . '/' . basename($purchase['file_path']);
if (!is_file($path) || !is_readable($path)) {
    http_response_code(404);
    exit('فایل روی سرور پیدا نشد.');
}

$downloadName = $purchase['file_name'] !== null && $purchase['file_name'] !== ''
    ? $purchase['file_name']
    : (safe_filename($purchase['title']) . '.zip');

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . rawurlencode($downloadName) . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName));
header('Content-Length: ' . (string)filesize($path));
header('Cache-Control: no-store');
header_remove('X-Powered-By');

readfile($path);
exit;
