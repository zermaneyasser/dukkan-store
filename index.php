<?php
require __DIR__ . '/includes/bootstrap.php';

$baseSelect = "SELECT p.*, c.name AS category_name FROM products p
               LEFT JOIN categories c ON c.id = p.category_id WHERE p.is_active = 1";

$featured = db()->query("$baseSelect AND p.is_featured = 1 ORDER BY p.stock > 0 DESC, p.created_at DESC LIMIT 4")->fetchAll();
$latest   = db()->query("$baseSelect ORDER BY p.created_at DESC, p.id DESC LIMIT 8")->fetchAll();
$categories = db()->query("SELECT c.*, COUNT(p.id) AS total FROM categories c
                           LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
                           GROUP BY c.id ORDER BY c.id")->fetchAll();

$activeNav = 'home';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="container hero-inner">
        <div class="hero-text">
            <span class="eyebrow">عروض الشتاء 🔥 خصم حتى 30%</span>
            <h1>أحدث الأجهزة الذكية<br><span>بأسعار تناسبك</span></h1>
            <p>هواتف، سماعات، ساعات ذكية وإكسسوارات أصلية مع ضمان، وتوصيل سريع والدفع عند الاستلام.</p>
            <div class="hero-cta">
                <a href="<?= url('products.php') ?>" class="btn btn-primary btn-lg">تسوّق الآن</a>
                <a href="#featured" class="btn btn-ghost btn-lg">المنتجات المميزة</a>
            </div>
        </div>
        <div class="hero-art" aria-hidden="true">
            <img src="<?= url('assets/img/hero.svg') ?>" alt="" width="520" height="440">
        </div>
    </div>
</section>

<section class="container perks">
    <div class="perk"><span>🚚</span><div><strong>توصيل سريع</strong><small>خلال 2-4 أيام عمل</small></div></div>
    <div class="perk"><span>💵</span><div><strong>الدفع عند الاستلام</strong><small>ادفع عندما يصلك طلبك</small></div></div>
    <div class="perk"><span>🛡️</span><div><strong>ضمان أصلي</strong><small>على جميع الأجهزة</small></div></div>
    <div class="perk"><span>↩️</span><div><strong>استرجاع سهل</strong><small>خلال 7 أيام</small></div></div>
</section>

<section class="container section">
    <div class="section-head"><h2>تسوّق حسب التصنيف</h2></div>
    <div class="cat-grid">
        <?php foreach ($categories as $c): ?>
            <a class="cat-card" href="<?= url('products.php?category=' . urlencode($c['slug'])) ?>">
                <span class="cat-icon"><?= e($c['icon']) ?></span>
                <strong><?= e($c['name']) ?></strong>
                <small><?= (int)$c['total'] ?> منتج</small>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<?php if ($featured): ?>
<section class="container section" id="featured">
    <div class="section-head">
        <h2>منتجات مميزة</h2>
        <a href="<?= url('products.php') ?>" class="link-more">عرض الكل ←</a>
    </div>
    <div class="product-grid">
        <?php foreach ($featured as $p) include __DIR__ . '/includes/product-card.php'; ?>
    </div>
</section>
<?php endif; ?>

<section class="container">
    <div class="promo">
        <div>
            <h2>شحن مجاني فوق <?= money(config('app.free_shipping')) ?></h2>
            <p>أضف منتجاتك المفضلة إلى السلة واستمتع بالتوصيل المجاني لباب بيتك.</p>
        </div>
        <a href="<?= url('products.php') ?>" class="btn btn-light btn-lg">ابدأ التسوق</a>
    </div>
</section>

<section class="container section">
    <div class="section-head">
        <h2>وصل حديثاً</h2>
        <a href="<?= url('products.php?sort=newest') ?>" class="link-more">عرض الكل ←</a>
    </div>
    <div class="product-grid">
        <?php foreach ($latest as $p) include __DIR__ . '/includes/product-card.php'; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
