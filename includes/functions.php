<?php
/* ---------- Config ---------- */
function config(?string $key = null)
{
    static $cfg = null;
    if ($cfg === null) {
        $file = __DIR__ . '/../config/config.php';
        if (!is_file($file)) {
            exit('Missing config/config.php — copy config/config.example.php and edit it.');
        }
        $cfg = require $file;
    }
    if ($key === null) return $cfg;
    $value = $cfg;
    foreach (explode('.', $key) as $part) {
        $value = $value[$part] ?? null;
    }
    return $value;
}

/* ---------- Output helpers ---------- */

/** Escape for HTML output (XSS protection). Use on every user/DB value printed. */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build a URL relative to the site root. */
function url(string $path = ''): string
{
    return rtrim(config('app.base_url'), '/') . '/' . ltrim($path, '/');
}

/** Public URL of a product image (falls back to a placeholder). */
function product_image(?string $file): string
{
    if ($file && is_file(__DIR__ . '/../uploads/' . basename($file))) {
        return url('uploads/' . rawurlencode(basename($file)));
    }
    return url('assets/img/placeholder.svg');
}

/** Format a price, e.g. "1,899 ر.س". */
function money($amount): string
{
    $amount = (float)$amount;
    $decimals = floor($amount) == $amount ? 0 : 2;
    return number_format($amount, $decimals) . ' ' . config('app.currency');
}

function redirect(string $path): void
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
    exit;
}

/* ---------- Flash messages (shown once after a redirect) ---------- */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- CSRF protection ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Stop the request if the CSRF token is missing or wrong. */
function verify_csrf(): void
{
    $sent = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('انتهت صلاحية الصفحة، يرجى تحديثها والمحاولة مرة أخرى.');
    }
}

/* ---------- Misc ---------- */

/** Order status labels in Arabic + a CSS class for the badge colour. */
function order_statuses(): array
{
    return [
        'new'        => ['label' => 'جديد',          'class' => 'badge-blue'],
        'processing' => ['label' => 'قيد التجهيز',   'class' => 'badge-amber'],
        'shipped'    => ['label' => 'تم الشحن',      'class' => 'badge-purple'],
        'delivered'  => ['label' => 'تم التسليم',    'class' => 'badge-green'],
        'cancelled'  => ['label' => 'ملغي',          'class' => 'badge-red'],
    ];
}

/** Turn any text (Arabic or Latin) into a URL-safe slug. */
function slugify(string $text): string
{
    $text = trim(mb_strtolower($text, 'UTF-8'));
    $text = preg_replace('/[^\p{Arabic}\p{L}\p{N}]+/u', '-', $text);
    return trim($text, '-') ?: bin2hex(random_bytes(4));
}

function discount_percent($price, $old): int
{
    return ($old && $old > $price) ? (int)round(($old - $price) / $old * 100) : 0;
}
