<?php
require __DIR__ . '/includes/bootstrap.php';

$no = (string)($_GET['no'] ?? '');
// Only the customer who just placed the order can see this page
if ($no === '' || ($_SESSION['last_order'] ?? '') !== $no) {
    redirect('track.php');
}

$stmt = db()->prepare("SELECT * FROM orders WHERE order_number = ?");
$stmt->execute([$no]);
$order = $stmt->fetch();
if (!$order) redirect('');

$items = db()->prepare("SELECT * FROM order_items WHERE order_id = ?");
$items->execute([$order['id']]);
$items = $items->fetchAll();

$pageTitle = 'تم استلام طلبك';
require __DIR__ . '/includes/header.php';
?>
<div class="container narrow">
    <div class="card success-card">
        <div class="success-icon">✓</div>
        <h1>شكراً لك، <?= e($order['customer_name']) ?>!</h1>
        <p>تم استلام طلبك بنجاح وسنتواصل معك على الرقم <strong dir="ltr"><?= e($order['phone']) ?></strong> لتأكيد التوصيل.</p>
        <div class="order-number">
            <span>رقم الطلب</span>
            <strong dir="ltr"><?= e($order['order_number']) ?></strong>
            <button type="button" class="btn btn-sm" data-copy="<?= e($order['order_number']) ?>">نسخ</button>
        </div>
        <p class="muted small">احتفظ برقم الطلب لتتبعه في أي وقت.</p>

        <table class="table order-table">
            <thead><tr><th>المنتج</th><th>الكمية</th><th>المجموع</th></tr></thead>
            <tbody>
            <?php foreach ($items as $it): ?>
                <tr><td><?= e($it['product_name']) ?></td><td><?= (int)$it['quantity'] ?></td><td><?= money($it['price'] * $it['quantity']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><td colspan="2">الشحن</td><td><?= $order['shipping'] > 0 ? money($order['shipping']) : 'مجاني' ?></td></tr>
                <tr class="summary-total"><td colspan="2">الإجمالي (عند الاستلام)</td><td><?= money($order['total']) ?></td></tr>
            </tfoot>
        </table>

        <div class="hero-cta center">
            <a href="<?= url('track.php?no=' . urlencode($order['order_number']) . '&phone=' . urlencode($order['phone'])) ?>" class="btn btn-primary">تتبع الطلب</a>
            <a href="<?= url('products.php') ?>" class="btn btn-ghost">متابعة التسوق</a>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
