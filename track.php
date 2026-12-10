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
$stepIcons = ['new' => 'receipt', 'processing' => 'box', 'shipped' => 'truck', 'delivered' => 'home'];
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div class="container" style="max-width:640px;text-align:center">
        <span class="eyebrow">خدمة العملاء</span>
        <h1>أين طلبي؟</h1>
        <p class="muted">أدخل رقم الطلب ورقم الجوال الذي استخدمته عند الطلب.</p>
    </div>
</div>

<div class="container track-card">
    <form method="get" class="form-card" style="display:grid;gap:16px;margin-bottom:24px">
        <div class="form-grid">
            <div class="form-group"><label for="t-no">رقم الطلب</label>
                <input class="field" id="t-no" type="text" name="no" value="<?= e($no) ?>" placeholder="DK-XXXXXX" dir="ltr" required></div>
            <div class="form-group"><label for="t-phone">رقم الجوال</label>
                <input class="field" id="t-phone" type="tel" name="phone" value="<?= e($phone) ?>" placeholder="05xxxxxxxx" dir="ltr" required></div>
        </div>
        <button class="btn btn-dark btn-block"><?= icon('search', 18) ?> تتبّع الطلب</button>
        <p class="muted" style="margin:0;font-size:13px;text-align:center">للتجربة: <span class="ltr">DK-D4E5F6</span> مع الرقم <span class="ltr">0569876543</span></p>
    </form>

    <?php if ($searched && !$order): ?>
        <div class="alert alert-error">لم نجد طلباً بهذه البيانات. تأكد من رقم الطلب ورقم الجوال.</div>
    <?php elseif ($order): ?>
        <div class="form-card">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
                <div><span class="muted" style="font-size:13px">رقم الطلب</span><h3 style="margin:0" class="ltr"><?= e($order['order_number']) ?></h3></div>
                <span class="status st-<?= e($order['status']) ?>"><?= e($statuses[$order['status']]['label']) ?></span>
            </div>

            <?php if ($order['status'] === 'cancelled'): ?>
                <div class="alert alert-error" style="margin-top:20px">تم إلغاء هذا الطلب. للاستفسار تواصل معنا عبر واتساب.</div>
            <?php else: $reached = array_search($order['status'], array_keys($steps), true); ?>
                <div class="timeline">
                    <?php $i = 0; foreach ($steps as $key => $label): ?>
                        <div class="tl-step <?= $i <= $reached ? 'done' : '' ?> <?= $i === $reached ? 'current' : '' ?>">
                            <span class="tl-dot"><?= icon($i < $reached ? 'check' : $stepIcons[$key], 16) ?></span><?= e($label) ?>
                        </div>
                    <?php $i++; endforeach; ?>
                </div>
            <?php endif; ?>

            <?php foreach ($items as $it): ?>
                <div class="sum-row" style="padding:6px 0"><span><?= e($it['product_name']) ?> × <?= (int)$it['quantity'] ?></span><span><?= money($it['price'] * $it['quantity']) ?></span></div>
            <?php endforeach; ?>
            <div class="sum-row total" style="margin-top:10px"><span>الإجمالي</span><span><?= money($order['total']) ?></span></div>
            <p class="muted" style="font-size:13px;margin:16px 0 0">تاريخ الطلب: <?= e(date('Y/m/d - H:i', strtotime($order['created_at']))) ?> · التوصيل إلى: <?= e($order['city']) ?></p>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
