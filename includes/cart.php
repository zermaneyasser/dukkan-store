<?php
/**
 * Shopping cart stored in the session as [product_id => quantity].
 * Prices and stock always come from the database, never from the browser.
 */

function cart_raw(): array
{
    return $_SESSION['cart'] ?? [];
}

function cart_count(): int
{
    return array_sum(cart_raw());
}

function cart_set(int $productId, int $qty): void
{
    if ($qty <= 0) {
        unset($_SESSION['cart'][$productId]);
    } else {
        $_SESSION['cart'][$productId] = min($qty, 99);
    }
}

function cart_add(int $productId, int $qty = 1): void
{
    cart_set($productId, (cart_raw()[$productId] ?? 0) + $qty);
}

function cart_clear(): void
{
    unset($_SESSION['cart']);
}

/**
 * Loads cart products from the DB and calculates totals.
 * Removes products that were deleted/hidden and clamps quantities to stock.
 */
function cart_summary(): array
{
    $items = [];
    $subtotal = 0.0;
    $raw = cart_raw();

    if ($raw) {
        $ids = array_map('intval', array_keys($raw));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = db()->prepare("SELECT id, name, slug, price, stock, image FROM products
                               WHERE is_active = 1 AND id IN ($placeholders)");
        $stmt->execute($ids);
        $found = [];
        foreach ($stmt as $p) {
            $found[$p['id']] = $p;
        }

        foreach ($raw as $id => $qty) {
            $p = $found[$id] ?? null;
            if (!$p || $p['stock'] < 1) {          // gone or sold out
                unset($_SESSION['cart'][$id]);
                continue;
            }
            $qty = min($qty, (int)$p['stock']);
            $_SESSION['cart'][$id] = $qty;
            $line = $qty * (float)$p['price'];
            $subtotal += $line;
            $items[] = $p + ['qty' => $qty, 'line_total' => $line];
        }
    }

    $shipping = shipping_for($subtotal);
    return [
        'items'    => $items,
        'count'    => array_sum(array_column($items, 'qty')),
        'subtotal' => $subtotal,
        'shipping' => $shipping,
        'total'    => $subtotal + $shipping,
        'free_shipping_left' => free_shipping_left($subtotal),
    ];
}

function shipping_for(float $subtotal): float
{
    if ($subtotal <= 0) return 0;
    $free = (float)config('app.free_shipping');
    if ($free > 0 && $subtotal >= $free) return 0;
    return (float)config('app.shipping_fee');
}

/** How much more the customer must add to get free shipping (0 = already free / disabled). */
function free_shipping_left(float $subtotal): float
{
    $free = (float)config('app.free_shipping');
    return ($free > 0 && $subtotal < $free) ? $free - $subtotal : 0;
}
