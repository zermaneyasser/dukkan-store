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
$waText = 'مرحباً، بخصوص طلبي رقم ' . $order['order_number'];
$hideNewsletter = true;
require __DIR__ . '/includes/header.php';
?>
<div class="container" style="padding-top:48px">
    <div class="success-card">
        <div class="success-icon"><?= icon('check', 36) ?></div>
        <h1 style="font-size:clamp(26px,3vw,38px);letter-spacing:-.02em">شكراً لك، <?= e($order['customer_name']) ?>!</h1>
        <p class="muted">استلمنا طلبك وسنتصل بك على <span class="ltr"><?= e($order['phone']) ?></span> لتأكيده قبل الشحن.</p>
        <div class="order-code">
            رقم الطلب: <span class="ltr"><?= e($order['order_number']) ?></span>
            <button type="button" data-copy="<?= e($order['order_number']) ?>" aria-label="نسخ رقم الطلب"><?= icon('copy', 16) ?></button>
        </div>

        <div class="timeline">
            <div class="tl-step done current"><span class="tl-dot"><?= icon('check', 16) ?></span>تم الاستلام</div>
            <div class="tl-step"><span class="tl-dot"><?= icon('box', 16) ?></span>قيد التجهيز</div>
            <div class="tl-step"><span class="tl-dot"><?= icon('truck', 16) ?></span>تم الشحن</div>
            <div class="tl-step"><span class="tl-dot"><?= icon('home', 16) ?></span>تم التسليم</div>
        </div>

        <div class="summary" style="position:static;text-align:start;margin-bottom:28px">
            <?php foreach ($items as $it): ?>
                <div class="sum-row"><span><?= e($it['product_name']) ?> × <?= (int)$it['quantity'] ?></span><span><?= money($it['price'] * $it['quantity']) ?></span></div>
            <?php endforeach; ?>
            <div class="sum-row"><span>الشحن</span><span><?= $order['shipping'] > 0 ? money($order['shipping']) : 'مجاني' ?></span></div>
            <div class="sum-row total"><span>الإجمالي عند الاستلام</span><span><?= money($order['total']) ?></span></div>
        </div>

        <div class="hero-cta" style="justify-content:center;margin:0">
            <a href="<?= url('track.php?no=' . urlencode($order['order_number']) . '&phone=' . urlencode($order['phone'])) ?>" class="btn btn-dark">تتبع الطلب</a>
            <a href="https://wa.me/<?= e(store_whatsapp()) ?>?text=<?= rawurlencode($waText) ?>" class="btn btn-whatsapp" style="width:auto" target="_blank" rel="noopener"><?= icon('whatsapp', 18) ?> تواصل عبر واتساب</a>
            <a href="<?= url('products.php') ?>" class="btn btn-ghost">متابعة التسوق</a>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
