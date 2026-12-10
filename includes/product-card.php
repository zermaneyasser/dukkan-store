<?php /** @var array $p */ $off = discount_percent($p['price'], $p['old_price']); ?>
<article class="product-card">
    <a href="<?= url('product.php?slug=' . urlencode($p['slug'])) ?>" class="product-thumb">
        <img src="<?= e(product_image($p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy" width="400" height="400">
        <?php if ($off): ?><span class="tag tag-sale" dir="ltr">-<?= $off ?>%</span><?php endif; ?>
        <?php if ((int)$p['stock'] === 0): ?><span class="tag tag-out">نفدت الكمية</span><?php endif; ?>
    </a>
    <div class="product-body">
        <?php if (!empty($p['category_name'])): ?><span class="product-cat"><?= e($p['category_name']) ?></span><?php endif; ?>
        <h3 class="product-title"><a href="<?= url('product.php?slug=' . urlencode($p['slug'])) ?>"><?= e($p['name']) ?></a></h3>
        <div class="price-row">
            <span class="price"><?= money($p['price']) ?></span>
            <?php if ($off): ?><del class="old-price"><?= money($p['old_price']) ?></del><?php endif; ?>
        </div>
        <?php if ((int)$p['stock'] > 0): ?>
            <form action="<?= url('cart-action.php') ?>" method="post" class="add-to-cart-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                <button type="submit" class="btn btn-primary btn-block">أضف إلى السلة</button>
            </form>
        <?php else: ?>
            <button class="btn btn-block" disabled>غير متوفر حالياً</button>
        <?php endif; ?>
    </div>
</article>
