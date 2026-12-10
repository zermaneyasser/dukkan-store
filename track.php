<?php
require __DIR__ . '/includes/bootstrap.php';

$no    = strtoupper(trim((string)($_GET['no'] ?? '')));
$phone = preg_replace('/[\s\-]/', '', (string)($_GET['phone'] ?? ''));
$order = null;
$items = [];
$searched = $no !== '' || $phone !== '';

if ($no !== '' && $phone !== '') {
    $stmt = db()->prepare("SELECT * FROM orders WHERE order_number = ? AND phone = ?");
    $stmt->execute([$no, $phone]);
    $order = $stmt->fetch();
    if ($order) {
        $s = db()->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $s->execute([$order['id']]);
        $items = $s->fetchAll();
    }
}

$steps = ['new' => 'تم استلام الطلب', 'processing' => 'قيد التجهيز', 'shipped' => 'تم الشحن', 'delivered' => 'تم التسليم'];
$statuses = order_statuses();

$pageTitle = 'تتبع طلبك';
$activeNav = 'track';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div class="container">
        <nav class="breadcrumbs"><a href="<?= url() ?>">الرئيسية</a> / <span>تتبع طلبك</span></nav>
        <h1>تتبع طلبك</h1>
        <p class="muted">أدخل رقم الطلب ورقم الهاتف الذي استخدمته عند الطلب.</p>
    </div>
</div>

<div class="container narrow">
    <form method="get" class="card form track-form">
        <div class="form-row">
            <label class="field"><span>رقم الطلب</span>
                <input type="text" name="no" value="<?= e($no) ?>" placeholder="DK-XXXXXX" dir="ltr" required></label>
            <label class="field"><span>رقم الهاتف</span>
                <input type="tel" name="phone" value="<?= e($phone) ?>" placeholder="05xxxxxxxx" dir="ltr" required></label>
        </div>
        <button class="btn btn-primary btn-block">تتبع</button>
        <p class="muted small center">للتجربة: <span dir="ltr">DK-D4E5F6</span> مع الرقم <span dir="ltr">0569876543</span></p>
    </form>

    <?php if ($searched && !$order): ?>
        <div class="alert alert-error">لم نجد طلباً بهذه البيانات. تأكد من رقم الطلب ورقم الهاتف.</div>
    <?php elseif ($order): ?>
        <div class="card">
            <div class="track-head">
                <div><span class="muted">رقم الطلب</span><h3 dir="ltr"><?= e($order['order_number']) ?></h3></div>
                <span class="badge <?= $statuses[$order['status']]['class'] ?>"><?= $statuses[$order['status']]['label'] ?></span>
            </div>

            <?php if ($order['status'] === 'cancelled'): ?>
                <div class="alert alert-error">تم إلغاء هذا الطلب. للاستفسار تواصل معنا.</div>
            <?php else:
                $reached = array_search($order['status'], array_keys($steps), true); ?>
                <ol class="timeline">
                    <?php $i = 0; foreach ($steps as $key => $label): ?>
                        <li class="<?= $i <= $reached ? 'done' : '' ?> <?= $i === $reached ? 'current' : '' ?>"><span></span><?= $label ?></li>
                    <?php $i++; endforeach; ?>
                </ol>
            <?php endif; ?>

            <table class="table order-table">
                <thead><tr><th>المنتج</th><th>الكمية</th><th>المجموع</th></tr></thead>
                <tbody>
                <?php foreach ($items as $it): ?>
                    <tr><td><?= e($it['product_name']) ?></td><td><?= (int)$it['quantity'] ?></td><td><?= money($it['price'] * $it['quantity']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot><tr class="summary-total"><td colspan="2">الإجمالي</td><td><?= money($order['total']) ?></td></tr></tfoot>
            </table>
            <p class="muted small">تاريخ الطلب: <?= e(date('Y/m/d - H:i', strtotime($order['created_at']))) ?> · التوصيل إلى: <?= e($order['city']) ?></p>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
