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

/**
 * Public URL of an image stored either as a file in /uploads or as a full URL.
 * Unsplash URLs get resized on their CDN so pages stay fast.
 */
function product_image(?string $src, int $width = 800): string
{
    $src = trim((string)$src);
    if (preg_match('#^https?://#i', $src)) {
        if (str_contains($src, 'images.unsplash.com') && !str_contains($src, '?')) {
            return $src . '?auto=format&fit=crop&w=' . $width . '&q=75';
        }
        return $src;
    }
    if ($src !== '' && is_file(__DIR__ . '/../uploads/' . basename($src))) {
        return url('uploads/' . rawurlencode(basename($src)));
    }
    return url('assets/img/placeholder.svg');
}

/** All images of a product: main image first, then the gallery lines. */
function product_images(array $p): array
{
    $list = [$p['image'] ?? ''];
    foreach (preg_split('/\R/', (string)($p['gallery'] ?? '')) as $line) {
        if (trim($line) !== '') $list[] = trim($line);
    }
    return array_values(array_filter($list));
}

/** "Label: value" lines -> [[label, value], ...] */
function product_specs(?string $specs): array
{
    $out = [];
    foreach (preg_split('/\R/', (string)$specs) as $line) {
        if (str_contains($line, ':')) {
            [$k, $v] = array_map('trim', explode(':', $line, 2));
            if ($k !== '' && $v !== '') $out[] = [$k, $v];
        }
    }
    return $out;
}

/** Star rating as inline SVG (supports halves visually by rounding). */
function stars(float $rating, int $size = 14): string
{
    $html = '<span class="stars" aria-label="' . number_format($rating, 1) . ' من 5">';
    for ($i = 1; $i <= 5; $i++) {
        $fill = $rating >= $i - 0.25 ? 'currentColor' : 'none';
        $html .= '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="' . $fill . '" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><path d="M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8L3.5 9.7l5.9-.9z"/></svg>';
    }
    return $html . '</span>';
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

/** Base product query with category name and approved review stats. */
function product_select(): string
{
    return "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                   (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS rating,
                   (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.is_approved = 1) AS reviews_count
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            WHERE p.is_active = 1";
}

/** Store WhatsApp number (international format, digits only). */
function store_whatsapp(): string
{
    return preg_replace('/\D/', '', (string)(config('app.whatsapp') ?? '966500000000'));
}
