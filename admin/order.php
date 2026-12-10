<?php
require __DIR__ . '/partials/auth.php';

$statuses = order_statuses();
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $new = (string)($_POST['status'] ?? '');
    if (isset($statuses[$new])) {
        $pdo = db();
        $pdo->beginTransaction();
        $s = $pdo->prepare("SELECT status FROM orders WHERE id = ? FOR UPDATE");
        $s->execute([$id]);
        $old = $s->fetchColumn();

        if ($old && $old !== $new) {
            $items = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ? AND product_id IS NOT NULL");
            $items->execute([$id]);
            $items = $items->fetchAll();

            if ($new === 'cancelled') {
                // Return the items to stock
                $u = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
                foreach ($items as $it) $u->execute([$it['quantity'], $it['product_id']]);
            } elseif ($old === 'cancelled') {
                // Re-activating a cancelled order: take the stock again if available
                $chk = $pdo->prepare("SELECT stock FROM products WHERE id = ? FOR UPDATE");
                foreach ($items as $it) {
                    $chk->execute([$it['product_id']]);
                    if ((int)$chk->fetchColumn() < $it['quantity']) {
                        $pdo->rollBack();
                        flash('error', 'لا يمكن إعادة تفعيل الطلب: المخزون غير كافٍ.');
                        redirect('admin/order.php?id=' . $id);
                    }
                }
                $u = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                foreach ($items as $it) $u->execute([$it['quantity'], $it['product_id']]);
            }
            $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$new, $id]);
            flash('success', 'تم تغيير حالة الطلب إلى «' . $statuses[$new]['label'] . '».');
        }
        $pdo->commit();
    }
    redirect('admin/order.php?id=' . $id);
}

$s = db()->prepare("SELECT * FROM orders WHERE id = ?");
$s->execute([$id]);
$order = $s->fetch();
if (!$order) {
    flash('error', 'الطلب غير موجود.');
    redirect('admin/orders.php');
}
$items = db()->prepare("SELECT oi.*, p.image, p.slug FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?");
$items->execute([$id]);
$items = $items->fetchAll();

$itemsCount = array_sum(array_column($items, 'quantity'));
$history = db()->prepare("SELECT COUNT(*) c, COALESCE(SUM(total), 0) t FROM orders WHERE phone = ? AND status <> 'cancelled'");
$history->execute([$order['phone']]);
$history = $history->fetch();
$waMsg = 'مرحباً ' . $order['customer_name'] . '، معك ' . config('app.name') . ' بخصوص طلبك رقم ' . $order['order_number'] . '.';

$pageTitle = 'تفاصيل الطلب';
$crumb = '<a href="' . url('admin/orders.php') . '">الطلبات</a> / ' . e($order['order_number']);
$active = 'orders';
require __DIR__ . '/partials/header.php';
?>
<div class="order-head">
    <div>
        <h2 class="ltr"><?= e($order['order_number']) ?></h2>
        <div class="meta">
            <span class="status st-<?= e($order['status']) ?>"><?= e($statuses[$order['status']]['label']) ?></span>
            <span><?= icon('clock', 15) ?> <?= e(date('Y/m/d - H:i', strtotime($order['created_at']))) ?></span>
            <span><?= $itemsCount ?> قطع</span>
            <span>الدفع عند الاستلام</span>
        </div>
    </div>
    <div class="btns">
        <a class="btn" href="<?= url('admin/invoice.php?id=' . $order['id']) ?>" target="_blank"><?= icon('print', 16) ?> طباعة الفاتورة</a>
        <a class="btn btn-wa" href="https://wa.me/<?= e(preg_replace('/\D/', '', $order['phone'])) ?>?text=<?= rawurlencode($waMsg) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 16) ?> واتساب العميل</a>
    </div>
</div>

<div class="grid-2-rev">
    <section class="card flush">
        <div class="card-head"><h3>المنتجات</h3></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>المنتج</th><th>السعر</th><th>الكمية</th><th>المجموع</th></tr></thead>
                <tbody>
                <?php foreach ($items as $it): ?>
                    <tr>
                        <td><div class="prod-cell"><img src="<?= e(product_image($it['image'], 120)) ?>" alt=""><div><b><?= e($it['product_name']) ?></b><?php if ($it['slug']): ?><small><a href="<?= url('product.php?slug=' . urlencode($it['slug'])) ?>" target="_blank">عرض في المتجر</a></small><?php endif; ?></div></div></td>
                        <td class="num"><?= money($it['price']) ?></td>
                        <td class="num">× <?= (int)$it['quantity'] ?></td>
                        <td class="num"><b><?= money($it['price'] * $it['quantity']) ?></b></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="totals">
            <div><span>المجموع الفرعي</span><span class="num"><?= money($order['subtotal']) ?></span></div>
            <div><span>الشحن</span><span class="num"><?= $order['shipping'] > 0 ? money($order['shipping']) : 'مجاني' ?></span></div>
            <div class="grand"><span>المستحق عند الاستلام</span><span class="num"><?= money($order['total']) ?></span></div>
        </div>
    </section>

    <div class="stack">
        <form method="post" class="card form-stack">
            <div class="card-head" style="margin:0"><h3>تحديث الحالة</h3></div>
            <?= csrf_field() ?>
            <div class="status-steps">
                <?php foreach ($statuses as $key => $st): ?>
                    <label><input type="radio" name="status" value="<?= e($key) ?>" <?= $order['status'] === $key ? 'checked' : '' ?>>
                        <span class="status st-<?= e($key) ?>"><?= e($st['label']) ?></span></label>
                <?php endforeach; ?>
            </div>
            <button class="btn btn-dark btn-block">حفظ الحالة</button>
            <p class="muted small" style="margin:0">عند الإلغاء تُعاد الكميات إلى المخزون تلقائياً.</p>
        </form>

        <section class="card">
            <div class="card-head" style="margin-bottom:14px"><h3>العميل</h3><span class="pill"><?= (int)$history['c'] ?> طلبات · <?= money($history['t']) ?></span></div>
            <ul class="info-list">
                <li><?= icon('user', 18) ?><div><small>الاسم</small><?= e($order['customer_name']) ?></div></li>
                <li><?= icon('phone', 18) ?><div><small>الجوال</small><a class="ltr" href="tel:<?= e($order['phone']) ?>"><?= e($order['phone']) ?></a></div></li>
                <li><?= icon('pin', 18) ?><div><small>العنوان</small><?= e($order['city']) ?>، <?= e($order['address']) ?></div></li>
                <?php if ($order['notes']): ?><li><?= icon('mail', 18) ?><div><small>ملاحظات</small><?= nl2br(e($order['notes'])) ?></div></li><?php endif; ?>
            </ul>
        </section>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
