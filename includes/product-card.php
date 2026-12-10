<?php
/** @var array $p  (row from product_select()) */
$off    = discount_percent($p['price'], $p['old_price']);
$imgs   = product_images($p);
$href   = url('product.php?slug=' . urlencode($p['slug']));
$stock  = (int)$p['stock'];
$rating = (float)($p['rating'] ?? 0);
?>
<article class="product-card reveal">
    <div class="product-media">
        <a href="<?= $href ?>" tabindex="-1" aria-hidden="true">
            <img src="<?= e(product_image($imgs[0] ?? '', 600)) ?>" alt="" loading="lazy" width="600" height="750">
            <?php if (isset($imgs[1])): ?>
                <img class="img-alt" src="<?= e(product_image($imgs[1], 600)) ?>" alt="" loading="lazy" width="600" height="750">
            <?php endif; ?>
        </a>
        <div class="product-flags">
            <?php if ($stock === 0): ?><span class="flag flag-out">نفدت الكمية</span>
            <?php elseif ($off): ?><span class="flag flag-sale">وفّر <?= $off ?>٪</span><?php endif; ?>
            <?php if ($stock > 0 && $stock <= 5): ?><span class="flag flag-low">بقي <?= $stock ?> فقط</span><?php endif; ?>
        </div>
        <div class="product-tools">
            <button class="tool-btn" type="button" aria-label="أضف للمفضلة" data-wish="<?= (int)$p['id'] ?>"><?= icon('heart', 18) ?></button>
            <button class="tool-btn" type="button" aria-label="عرض سريع" data-quick-view="<?= (int)$p['id'] ?>"><?= icon('eye', 18) ?></button>
        </div>
        <?php if ($stock > 0): ?>
        <form action="<?= url('cart-action.php') ?>" method="post" class="quick-add add-to-cart-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
            <button type="submit" class="btn"><?= icon('plus', 16) ?> أضف إلى السلة</button>
        </form>
        <?php endif; ?>
    </div>
    <div class="product-info">
        <?php if (!empty($p['category_name'])): ?><span class="product-cat"><?= e($p['category_name']) ?></span><?php endif; ?>
        <h3 class="product-title"><a href="<?= $href ?>"><?= e($p['name']) ?></a></h3>
        <div class="product-meta">
            <div>
                <span class="price-now"><?= money($p['price']) ?></span>
                <?php if ($off): ?><del class="price-old"><?= money($p['old_price']) ?></del><?php endif; ?>
            </div>
            <?php if ($rating > 0): ?>
                <span class="rating"><?= stars($rating, 12) ?> <span class="ltr"><?= number_format($rating, 1) ?></span></span>
            <?php endif; ?>
        </div>
    </div>
</article>
