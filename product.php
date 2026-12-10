<?php
require __DIR__ . '/includes/bootstrap.php';

$stmt = db()->prepare("SELECT p.*, c.name AS category_name, c.slug AS category_slug
                       FROM products p LEFT JOIN categories c ON c.id = p.category_id
                       WHERE p.slug = ? AND p.is_active = 1");
$stmt->execute([(string)($_GET['slug'] ?? '')]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    $pageTitle = 'المنتج غير موجود';
    require __DIR__ . '/includes/header.php';
    echo '<div class="container"><div class="empty-state"><div class="empty-icon">😕</div><h3>المنتج غير موجود</h3>
          <p>ربما تم حذفه أو تغيير رابطه.</p><a class="btn btn-primary" href="' . url('products.php') . '">تصفح المنتجات</a></div></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$related = db()->prepare("SELECT p.*, c.name AS category_name FROM products p
                          LEFT JOIN categories c ON c.id = p.category_id
                          WHERE p.is_active = 1 AND p.category_id <=> ? AND p.id <> ?
                          ORDER BY p.stock > 0 DESC, RAND() LIMIT 4");
$related->execute([$product['category_id'], $product['id']]);
$related = $related->fetchAll();

$off = discount_percent($product['price'], $product['old_price']);
$stock = (int)$product['stock'];
$inCart = cart_raw()[$product['id']] ?? 0;

$pageTitle = $product['name'];
$metaDescription = mb_substr((string)$product['description'], 0, 155);
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <nav class="breadcrumbs">
        <a href="<?= url() ?>">الرئيسية</a> /
        <?php if ($product['category_slug']): ?>
            <a href="<?= url('products.php?category=' . urlencode($product['category_slug'])) ?>"><?= e($product['category_name']) ?></a> /
        <?php endif; ?>
        <span><?= e($product['name']) ?></span>
    </nav>

    <div class="product-detail">
        <div class="product-gallery">
            <img src="<?= e(product_image($product['image'])) ?>" alt="<?= e($product['name']) ?>" width="600" height="600">
            <?php if ($off): ?><span class="tag tag-sale tag-lg">خصم <?= $off ?>%</span><?php endif; ?>
        </div>

        <div class="product-info">
            <?php if ($product['category_name']): ?><span class="product-cat"><?= e($product['category_name']) ?></span><?php endif; ?>
            <h1><?= e($product['name']) ?></h1>

            <div class="price-row price-row-lg">
                <span class="price"><?= money($product['price']) ?></span>
                <?php if ($off): ?>
                    <del class="old-price"><?= money($product['old_price']) ?></del>
                    <span class="save">وفّر <?= money($product['old_price'] - $product['price']) ?></span>
                <?php endif; ?>
            </div>

            <p class="stock <?= $stock === 0 ? 'stock-out' : ($stock <= 5 ? 'stock-low' : 'stock-ok') ?>">
                <?php if ($stock === 0): ?>● نفدت الكمية
                <?php elseif ($stock <= 5): ?>● بقي <?= $stock ?> قطع فقط، اطلب الآن!
                <?php else: ?>● متوفر في المخزون
                <?php endif; ?>
            </p>

            <p class="description"><?= nl2br(e($product['description'])) ?></p>

            <?php if ($stock > 0): ?>
                <form action="<?= url('cart-action.php') ?>" method="post" class="buy-box add-to-cart-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                    <div class="qty-control" data-qty>
                        <button type="button" data-step="1" aria-label="زيادة">+</button>
                        <input type="number" name="qty" value="1" min="1" max="<?= $stock ?>" aria-label="الكمية">
                        <button type="button" data-step="-1" aria-label="إنقاص">−</button>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg">أضف إلى السلة</button>
                    <button type="submit" name="buy_now" value="1" class="btn btn-dark btn-lg">اشترِ الآن</button>
                </form>
                <?php if ($inCart): ?><p class="muted small">لديك <?= (int)$inCart ?> من هذا المنتج في السلة.</p><?php endif; ?>
            <?php endif; ?>

            <ul class="assurances">
                <li>🚚 توصيل خلال 2-4 أيام عمل</li>
                <li>💵 الدفع نقداً عند الاستلام</li>
                <li>🛡️ ضمان سنة من الوكيل</li>
            </ul>
        </div>
    </div>

    <?php if ($related): ?>
        <section class="section">
            <div class="section-head"><h2>منتجات قد تعجبك</h2></div>
            <div class="product-grid">
                <?php foreach ($related as $p) include __DIR__ . '/includes/product-card.php'; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
