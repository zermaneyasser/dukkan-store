<?php
/** HTML fragment for the quick-view modal (loaded with fetch). */
require __DIR__ . '/includes/bootstrap.php';
header('Content-Type: text/html; charset=utf-8');

$stmt = db()->prepare(product_select() . " AND p.id = ?");
$stmt->execute([(int)($_GET['id'] ?? 0)]);
$p = $stmt->fetch();
if (!$p) {
    http_response_code(404);
    echo '<div class="qv-loading">المنتج غير متوفر.</div>';
    exit;
}
$off = discount_percent($p['price'], $p['old_price']);
$stock = (int)$p['stock'];
$href = url('product.php?slug=' . urlencode($p['slug']));
?>
<div class="qv">
    <div class="qv-media"><img src="<?= e(product_image($p['image'], 900)) ?>" alt="<?= e($p['name']) ?>"></div>
    <div class="qv-info">
        <span class="product-cat"><?= e($p['category_name']) ?></span>
        <h3><?= e($p['name']) ?></h3>
        <?php if ($p['rating']): ?>
            <span class="rating"><?= stars((float)$p['rating'], 14) ?> <?= e(number_format((float)$p['rating'], 1)) ?> · <?= (int)$p['reviews_count'] ?> تقييم</span>
        <?php endif; ?>
        <div class="pdp-price" style="margin:0">
            <span class="price-now"><?= money($p['price']) ?></span>
            <?php if ($off): ?><del class="price-old"><?= money($p['old_price']) ?></del><span class="save-pill">وفّر <?= $off ?>٪</span><?php endif; ?>
        </div>
        <p class="pdp-lead"><?= e(mb_strimwidth($p['description'], 0, 220, '…')) ?></p>
        <?php if ($stock > 0): ?>
            <form action="<?= url('cart-action.php') ?>" method="post" class="add-to-cart-form buy-row">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                <div class="qty" data-qty>
                    <button type="button" data-step="1" aria-label="زيادة"><?= icon('plus', 16) ?></button>
                    <input type="number" name="qty" value="1" min="1" max="<?= $stock ?>" aria-label="الكمية">
                    <button type="button" data-step="-1" aria-label="إنقاص"><?= icon('minus', 16) ?></button>
                </div>
                <button type="submit" class="btn btn-dark">أضف إلى السلة</button>
            </form>
        <?php else: ?>
            <button class="btn btn-block" disabled>نفدت الكمية</button>
        <?php endif; ?>
        <a href="<?= $href ?>" class="link-arrow">كل التفاصيل والمواصفات <?= icon('arrow', 16) ?></a>
    </div>
</div>
