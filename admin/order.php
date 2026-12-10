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

$pageTitle = 'الطلب ' . $order['order_number'];
$active = 'orders';
require __DIR__ . '/partials/header.php';
?>
<a href="<?= url('admin/orders.php') ?>" class="link-more">→ رجوع للطلبات</a>

<div class="admin-grid admin-grid-rev">
    <div>
        <div class="card">
            <div class="card-head">
                <h3>المنتجات</h3>
                <span class="badge <?= $statuses[$order['status']]['class'] ?>"><?= $statuses[$order['status']]['label'] ?></span>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>المنتج</th><th>السعر</th><th>الكمية</th><th>المجموع</th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td><div class="prod-cell"><img src="<?= e(product_image($it['image'])) ?>" alt="" width="44" height="44"><?= e($it['product_name']) ?></div></td>
                            <td><?= money($it['price']) ?></td>
                            <td>× <?= (int)$it['quantity'] ?></td>
                            <td><strong><?= money($it['price'] * $it['quantity']) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <dl class="summary-rows order-totals">
                <div><dt>المجموع الفرعي</dt><dd><?= money($order['subtotal']) ?></dd></div>
                <div><dt>الشحن</dt><dd><?= $order['shipping'] > 0 ? money($order['shipping']) : 'مجاني' ?></dd></div>
                <div class="summary-total"><dt>الإجمالي (الدفع عند الاستلام)</dt><dd><?= money($order['total']) ?></dd></div>
            </dl>
        </div>
    </div>

    <div>
        <form method="post" class="card form">
            <h3>حالة الطلب</h3>
            <?= csrf_field() ?>
            <div class="status-options">
                <?php foreach ($statuses as $key => $st): ?>
                    <label class="status-opt"><input type="radio" name="status" value="<?= $key ?>" <?= $order['status'] === $key ? 'checked' : '' ?>>
                        <span class="badge <?= $st['class'] ?>"><?= $st['label'] ?></span></label>
                <?php endforeach; ?>
            </div>
            <button class="btn btn-primary btn-block">تحديث الحالة</button>
            <p class="muted small">عند الإلغاء تُعاد الكميات إلى المخزون تلقائياً.</p>
        </form>

        <div class="card">
            <h3>بيانات العميل</h3>
            <ul class="info-list">
                <li><span>الاسم</span><strong><?= e($order['customer_name']) ?></strong></li>
                <li><span>الهاتف</span><a href="tel:<?= e($order['phone']) ?>" dir="ltr"><strong><?= e($order['phone']) ?></strong></a></li>
                <li><span>المدينة</span><strong><?= e($order['city']) ?></strong></li>
                <li><span>العنوان</span><strong><?= e($order['address']) ?></strong></li>
                <?php if ($order['notes']): ?><li><span>ملاحظات</span><strong><?= nl2br(e($order['notes'])) ?></strong></li><?php endif; ?>
                <li><span>تاريخ الطلب</span><strong><?= e(date('Y/m/d - H:i', strtotime($order['created_at']))) ?></strong></li>
            </ul>
            <a class="btn btn-block wa-btn" target="_blank" rel="noopener"
               href="https://wa.me/<?= e(preg_replace('/\D/', '', $order['phone'])) ?>?text=<?= rawurlencode('مرحباً ' . $order['customer_name'] . '، بخصوص طلبك رقم ' . $order['order_number'] . ' من ' . config('app.name')) ?>">💬 تواصل عبر واتساب</a>
        </div>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
