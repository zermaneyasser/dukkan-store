<?php
require __DIR__ . '/includes/bootstrap.php';

$cart = cart_summary();
$freeTarget = (float)config('app.free_shipping');

$pageTitle = 'سلة المشتريات';
$activeNav = 'cart';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div class="container">
        <nav class="breadcrumbs"><a href="<?= url() ?>">الرئيسية</a> / <span>السلة</span></nav>
        <h1>سلة المشتريات</h1>
    </div>
</div>

<div class="container">
<?php if (!$cart['items']): ?>
    <div class="empty-state">
        <div class="empty-icon">🛒</div>
        <h3>سلتك فارغة</h3>
        <p>لم تضف أي منتج بعد، تصفح منتجاتنا وأضف ما يعجبك.</p>
        <a href="<?= url('products.php') ?>" class="btn btn-primary btn-lg">ابدأ التسوق</a>
    </div>
<?php else: ?>
    <div class="cart-layout" data-cart>
        <div class="cart-items">
            <?php foreach ($cart['items'] as $item): ?>
                <div class="cart-item" data-item="<?= (int)$item['id'] ?>">
                    <a href="<?= url('product.php?slug=' . urlencode($item['slug'])) ?>" class="cart-thumb">
                        <img src="<?= e(product_image($item['image'])) ?>" alt="<?= e($item['name']) ?>" width="96" height="96">
                    </a>
                    <div class="cart-info">
                        <a href="<?= url('product.php?slug=' . urlencode($item['slug'])) ?>" class="cart-name"><?= e($item['name']) ?></a>
                        <span class="muted small">سعر القطعة: <?= money($item['price']) ?></span>
                        <?php if ($item['stock'] <= 5): ?><span class="stock-low small">متبقي <?= (int)$item['stock'] ?> فقط</span><?php endif; ?>
                    </div>
                    <form action="<?= url('cart-action.php') ?>" method="post" class="cart-qty-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                        <div class="qty-control" data-qty>
                            <button type="button" data-step="1" aria-label="زيادة">+</button>
                            <input type="number" name="qty" value="<?= (int)$item['qty'] ?>" min="1" max="<?= (int)$item['stock'] ?>" aria-label="الكمية">
                            <button type="button" data-step="-1" aria-label="إنقاص">−</button>
                        </div>
                        <noscript><button class="btn btn-sm">تحديث</button></noscript>
                    </form>
                    <strong class="cart-line" data-line><?= money($item['line_total']) ?></strong>
                    <form action="<?= url('cart-action.php') ?>" method="post" class="cart-remove-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                        <button type="submit" class="icon-btn" aria-label="حذف <?= e($item['name']) ?>" title="حذف">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg>
                        </button>
                    </form>
                </div>
            <?php endforeach; ?>
            <a href="<?= url('products.php') ?>" class="link-more">→ متابعة التسوق</a>
        </div>

        <aside class="summary-card">
            <h3>ملخص الطلب</h3>
            <?php if ($freeTarget > 0): ?>
                <div class="free-ship" data-free-ship>
                    <p data-free-text><?= $cart['free_shipping_left'] > 0
                        ? 'أضف <strong>' . money($cart['free_shipping_left']) . '</strong> للحصول على شحن مجاني'
                        : '🎉 طلبك مؤهل للشحن المجاني' ?></p>
                    <div class="progress"><span data-free-bar style="width: <?= min(100, round($cart['subtotal'] / $freeTarget * 100)) ?>%"></span></div>
                </div>
            <?php endif; ?>
            <dl class="summary-rows">
                <div><dt>المجموع الفرعي</dt><dd data-subtotal><?= money($cart['subtotal']) ?></dd></div>
                <div><dt>الشحن</dt><dd data-shipping><?= $cart['shipping'] > 0 ? money($cart['shipping']) : 'مجاني' ?></dd></div>
                <div class="summary-total"><dt>الإجمالي</dt><dd data-total><?= money($cart['total']) ?></dd></div>
            </dl>
            <a href="<?= url('checkout.php') ?>" class="btn btn-primary btn-lg btn-block">إتمام الطلب</a>
            <p class="muted small center">💵 الدفع نقداً عند الاستلام</p>
        </aside>
    </div>
<?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
