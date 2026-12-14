<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

/* ---------- خروجی امن ---------- */

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/* ---------- اعداد فارسی ---------- */

function fa_num(int|float|string $n): string
{
    return strtr(number_format((float)$n), [
        '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
        '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
        ',' => '٬', '-' => '−',
    ]);
}

function fa_date(?string $sqlDate): string
{
    if ($sqlDate === null || $sqlDate === '') {
        return '—';
    }
    $ts = strtotime($sqlDate);
    if ($ts === false) {
        return '—';
    }
    $en = date('Y/m/d H:i', $ts);
    return strtr($en, [
        '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
        '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
        '/' => '/', ':' => ':',
    ]);
}

/* ---------- ریدایرکت و پیام‌ها ---------- */

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $token = $_POST['csrf'] ?? '';
    $known = $_SESSION['csrf'] ?? '';
    if (!is_string($token) || $token === '' || $known === '' || !hash_equals($known, $token)) {
        http_response_code(400);
        exit('درخواست نامعتبر است (توکن امنیتی همخوانی ندارد). صفحه را رفرش کنید و دوباره تلاش کنید.');
    }
}

/* ---------- کاربر جاری و دسترسی ---------- */

function current_user(): ?array
{
    static $user = false;

    if ($user === false) {
        $uid = $_SESSION['user_id'] ?? null;
        if (!is_int($uid)) {
            $user = null;
        } else {
            $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
            $stmt->execute([$uid]);
            $user = $stmt->fetch() ?: null;
            if ($user === null) {
                unset($_SESSION['user_id']);
            }
        }
    }

    return $user;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash('error', 'برای این کار اول وارد حساب خود شوید.');
        redirect('login.php');
    }
    return $user;
}

function require_admin(): array
{
    $user = current_user();
    if ($user === null) {
        flash('error', 'برای این کار اول وارد حساب خود شوید.');
        redirect('../login.php');
    }
    if ((int)$user['is_admin'] !== 1) {
        http_response_code(403);
        exit('شما اجازه‌ی دسترسی به این بخش را ندارید.');
    }
    return $user;
}

/* ---------- تراکنش Leaf ---------- */

function record_transaction(int $userId, int $amount, string $type, string $description): void
{
    $stmt = db()->prepare('INSERT INTO transactions (user_id, amount, type, description) VALUES (?, ?, ?, ?)');
    $stmt->execute([$userId, $amount, $type, $description]);
}

function transaction_type_label(string $type): string
{
    return match ($type) {
        'purchase'    => 'خرید فارسی‌ساز',
        'admin_grant' => 'تنظیم توسط ادمین',
        'signup_bonus'=> 'هدیه‌ی ثبت‌نام',
        'ad_reward'   => 'جایزه‌ی تبلیغ',
        'buy_leaves'  => 'خرید Leaf',
        default       => $type,
    };
}

/* ---------- آپلود ---------- */

function safe_filename(string $name): string
{
    $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name) ?? 'file';
    $name = trim($name, '._');
    return $name === '' ? 'file' : $name;
}
