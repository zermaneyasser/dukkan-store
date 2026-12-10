<?php
/**
 * Cart actions: add / update / remove.
 * Works with normal form posts (redirects back) and with fetch() requests (returns JSON).
 */
require __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('cart.php');
}
verify_csrf();

$isAjax    = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
$action    = (string)($_POST['action'] ?? '');
$productId = (int)($_POST['product_id'] ?? 0);
$qty       = max(1, (int)($_POST['qty'] ?? 1));

$stmt = db()->prepare("SELECT id, name, stock FROM products WHERE id = ? AND is_active = 1");
$stmt->execute([$productId]);
$product = $stmt->fetch();

$ok = true;
$message = '';

if (!$product && $action !== 'remove') {
    $ok = false;
    $message = 'المنتج غير متوفر.';
} else {
    switch ($action) {
        case 'add':
            $current = cart_raw()[$productId] ?? 0;
            if ($current + $qty > $product['stock']) {
                $qty = max(0, $product['stock'] - $current);
            }
            if ($qty === 0) {
                $ok = false;
                $message = 'لا توجد كمية إضافية متاحة من هذا المنتج.';
            } else {
                cart_add($productId, $qty);
                $message = 'تمت إضافة «' . $product['name'] . '» إلى السلة';
            }
            break;
        case 'update':
            cart_set($productId, min((int)($_POST['qty'] ?? 0), (int)$product['stock']));
            $message = 'تم تحديث السلة';
            break;
        case 'remove':
            cart_set($productId, 0);
            $message = 'تم حذف المنتج من السلة';
            break;
        default:
            $ok = false;
            $message = 'طلب غير صالح.';
    }
}

if ($isAjax) {
    $s = cart_summary();
    $line = 0;
    foreach ($s['items'] as $item) {
        if ((int)$item['id'] === $productId) $line = $item['line_total'];
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok'        => $ok,
        'message'   => $message,
        'count'     => $s['count'],
        'qty'       => cart_raw()[$productId] ?? 0,
        'line'      => money($line),
        'subtotal'  => money($s['subtotal']),
        'shipping'  => $s['shipping'] > 0 ? money($s['shipping']) : 'مجاني',
        'total'     => money($s['total']),
        'free_left' => $s['free_shipping_left'] > 0 ? money($s['free_shipping_left']) : null,
        'free_progress' => config('app.free_shipping') > 0 ? min(100, round($s['subtotal'] / config('app.free_shipping') * 100)) : 100,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

flash($ok ? 'success' : 'error', $message);
if (!empty($_POST['buy_now']) && $ok) {
    redirect('checkout.php');
}
$back = $_SERVER['HTTP_REFERER'] ?? '';
redirect($back && parse_url($back, PHP_URL_HOST) === ($_SERVER['HTTP_HOST'] ?? '') ? $back : 'cart.php');
