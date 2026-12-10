<?php
require __DIR__ . '/includes/bootstrap.php';

$cart = cart_summary();
$freeTarget = (float)config('app.free_shipping');
$progress = $freeTarget > 0 ? min(100, round($cart['subtotal'] / $freeTarget * 100)) : 100;

$pageTitle = 'سلة المشتريات';
$activeNav = 'cart';
$bodyPage = 'cart';
$hideNewsletter = true;
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div class="container">
        <nav class="crumbs" aria-label="مسار التنقل"><a href="<?= url() ?>">الرئيسية</a> <?= icon('chev-l', 14) ?> <span>السلة</span></nav>
        <h1>سلة المشتريات</h1>
    </div>
</div>

<div class="container">
<?php if (!$cart['items']): ?>
    <div class="empty-state" style="margin-bottom:96px">
        <?= icon('bag', 44) ?>
        <h3>سلتك فارغة</h3>
        <p class="muted">لم تضف أي منتج بعد. تصفّح التشكيلة وأضف ما يعجبك.</p>
        <a href="<?= url('products.php') ?>" class="btn btn-dark">ابدأ التسوق <?= icon('arrow', 18, 'icon-arrow') ?></a>
    </div>
<?php else: ?>
    <div class="cart-layout" data-cart-page>
        <div class="cart-table">
            <?php foreach ($cart['items'] as $item): $href = url('product.php?slug=' . urlencode($item['slug'])); ?>
                <div class="line-item" data-line-row>
                    <a href="<?= $href ?>" tabindex="-1"><img src="<?= e(product_image($item['image'], 300)) ?>" alt=""></a>
                    <div>
                        <h4><a href="<?= $href ?>"><?= e($item['name']) ?></a></h4>
                        <span class="unit">سعر القطعة: <?= money($item['price']) ?><?= $item['stock'] <= 5 ? ' · <span style="color:var(--accent-dark)">بقي ' . (int)$item['stock'] . ' فقط</span>' : '' ?></span>
                        <div class="line-actions">
                            <form action="<?= url('cart-action.php') ?>" method="post" class="qty qty-sm" data-qty data-cart-qty>
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                                <button type="button" data-step="1" aria-label="زيادة"><?= icon('plus', 14) ?></button>
                                <input type="number" name="qty" value="<?= (int)$item['qty'] ?>" min="1" max="<?= (int)$item['stock'] ?>" aria-label="الكمية">
                                <button type="button" data-step="-1" aria-label="إنقاص"><?= icon('minus', 14) ?></button>
                                <noscript><button class="btn btn-sm">تحديث</button></noscript>
                            </form>
                            <form action="<?= url('cart-action.php') ?>" method="post" data-cart-remove>
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                                <button class="remove-btn" type="submit" aria-label="حذف <?= e($item['name']) ?>"><?= icon('trash', 18) ?> <span style="font-size:13px">حذف</span></button>
                            </form>
                        </div>
                    </div>
                    <span class="line-total" data-line><?= money($item['line_total']) ?></span>
                </div>
            <?php endforeach; ?>
            <p style="margin-top:24px"><a href="<?= url('products.php') ?>" class="link-arrow"><?= icon('arrow-r', 16) ?> متابعة التسوق</a></p>
        </div>

        <aside class="summary" aria-label="ملخص الطلب">
            <h3>ملخص الطلب</h3>
            <?php if ($freeTarget > 0): ?>
                <div class="free-ship <?= $cart['free_shipping_left'] <= 0 ? 'done' : '' ?>" data-free>
                    <span data-free-text><?= $cart['free_shipping_left'] > 0
                        ? 'أضف <strong>' . money($cart['free_shipping_left']) . '</strong> واحصل على شحن مجاني'
                        : 'رائع! طلبك مؤهل للشحن المجاني' ?></span>
                    <div class="track"><span data-free-bar style="width:<?= $progress ?>%"></span></div>
                </div>
            <?php endif; ?>
            <div class="sum-row"><span>المجموع الفرعي</span><span data-subtotal><?= money($cart['subtotal']) ?></span></div>
            <div class="sum-row"><span>الشحن</span><span data-shipping><?= $cart['shipping'] > 0 ? money($cart['shipping']) : 'مجاني' ?></span></div>
            <div class="sum-row total"><span>الإجمالي</span><span data-total><?= money($cart['total']) ?></span></div>
            <a href="<?= url('checkout.php') ?>" class="btn btn-dark btn-block">إتمام الطلب <?= icon('arrow', 18, 'icon-arrow') ?></a>
            <span class="note"><?= icon('cash', 16) ?> الدفع نقداً عند الاستلام، بدون بطاقة</span>
            <span class="note"><?= icon('shield', 16) ?> منتجات أصلية بضمان الوكيل</span>
        </aside>
    </div>
<?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
