<?php
/** HTML fragment for the slide-out cart drawer (loaded with fetch). */
require __DIR__ . '/includes/bootstrap.php';
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');

$s = cart_summary();
$freeAt = (float)config('app.free_shipping');
$progress = $freeAt > 0 ? min(100, round($s['subtotal'] / $freeAt * 100)) : 100;
?>
<div class="drawer-body" data-count="<?= (int)$s['count'] ?>">
<?php if (!$s['items']): ?>
    <div class="empty-state" style="border:0;padding:80px 10px">
        <?= icon('bag', 44) ?>
        <h3>سلتك فارغة</h3>
        <p class="muted">ابدأ بإضافة ما يعجبك، وسنحتفظ به هنا.</p>
        <a href="<?= url('products.php') ?>" class="btn btn-dark">تصفح المنتجات</a>
    </div>
<?php else: ?>
    <?php foreach ($s['items'] as $it): ?>
        <div class="line-item" data-line-id="<?= (int)$it['id'] ?>">
            <img src="<?= e(product_image($it['image'], 200)) ?>" alt="">
            <div>
                <h4><a href="<?= url('product.php?slug=' . urlencode($it['slug'])) ?>"><?= e($it['name']) ?></a></h4>
                <span class="unit"><?= money($it['price']) ?></span>
                <div class="line-actions">
                    <form action="<?= url('cart-action.php') ?>" method="post" class="qty qty-sm" data-qty data-drawer-qty>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="product_id" value="<?= (int)$it['id'] ?>">
                        <button type="button" data-step="1" aria-label="زيادة"><?= icon('plus', 14) ?></button>
                        <input type="number" name="qty" value="<?= (int)$it['qty'] ?>" min="1" max="<?= (int)$it['stock'] ?>" aria-label="الكمية">
                        <button type="button" data-step="-1" aria-label="إنقاص"><?= icon('minus', 14) ?></button>
                    </form>
                    <form action="<?= url('cart-action.php') ?>" method="post" data-drawer-remove>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="product_id" value="<?= (int)$it['id'] ?>">
                        <button class="remove-btn" type="submit" aria-label="حذف"><?= icon('trash', 18) ?></button>
                    </form>
                </div>
            </div>
            <span class="line-total"><?= money($it['line_total']) ?></span>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
</div>
<?php if ($s['items']): ?>
<div class="drawer-foot">
    <?php if ($freeAt > 0): ?>
    <div class="free-ship <?= $s['free_shipping_left'] <= 0 ? 'done' : '' ?>">
        <?= $s['free_shipping_left'] > 0
            ? 'أضف <strong>' . money($s['free_shipping_left']) . '</strong> واحصل على شحن مجاني'
            : 'رائع! طلبك مؤهل للشحن المجاني' ?>
        <div class="track"><span style="width:<?= $progress ?>%"></span></div>
    </div>
    <?php endif; ?>
    <div class="sum-row"><span>المجموع الفرعي</span><span><?= money($s['subtotal']) ?></span></div>
    <div class="sum-row"><span>الشحن</span><span><?= $s['shipping'] > 0 ? money($s['shipping']) : 'مجاني' ?></span></div>
    <div class="drawer-total"><span>الإجمالي</span><span><?= money($s['total']) ?></span></div>
    <a href="<?= url('checkout.php') ?>" class="btn btn-dark btn-block">إتمام الطلب <?= icon('arrow', 18, 'icon-arrow') ?></a>
    <a href="<?= url('cart.php') ?>" class="btn btn-block">عرض السلة</a>
</div>
<?php endif; ?>
