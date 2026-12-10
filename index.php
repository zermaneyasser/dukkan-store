<?php
require __DIR__ . '/includes/bootstrap.php';

$base = product_select();
$featured = db()->query("$base AND p.is_featured = 1 ORDER BY p.stock > 0 DESC, p.created_at DESC LIMIT 4")->fetchAll();
$featuredIds = array_map('intval', array_column($featured, 'id')) ?: [0];
$latest   = db()->query("$base AND p.id NOT IN (" . implode(',', $featuredIds) . ") ORDER BY p.created_at DESC, p.id DESC LIMIT 4")->fetchAll();
$categories = db()->query("SELECT c.*, COUNT(p.id) AS total FROM categories c
                           LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
                           GROUP BY c.id ORDER BY c.id")->fetchAll();
$quotes = db()->query("SELECT r.name, r.rating, r.comment, p.name AS product_name
                       FROM reviews r JOIN products p ON p.id = r.product_id
                       WHERE r.is_approved = 1 AND r.rating >= 4 AND CHAR_LENGTH(r.comment) > 40
                       ORDER BY r.created_at DESC LIMIT 3")->fetchAll();
$stats = db()->query("SELECT (SELECT COUNT(*) FROM products WHERE is_active = 1) AS products,
                             (SELECT ROUND(AVG(rating), 1) FROM reviews WHERE is_approved = 1) AS rating")->fetch();

// Hero spotlight: the featured headphones (fallback: first featured product)
$spot = db()->prepare("$base AND p.slug = ?");
$spot->execute(['anc-headphones']);
$spot = $spot->fetch() ?: ($featured[0] ?? null);

$activeNav = 'home';
$metaDescription = 'دُكّان: هواتف وسماعات وساعات ذكية أصلية بضمان، شحن سريع والدفع عند الاستلام.';
require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy reveal">
            <span class="eyebrow">تشكيلة شتاء 2026</span>
            <h1>تقنية تُشبهك،<br>بتفاصيل <em>تستحقها.</em></h1>
            <p class="hero-lead">نختار لك الأجهزة بعناية: أصلية بضمان الوكيل، تُشحن خلال 24 ساعة، وتدفع عند الاستلام.</p>
            <div class="hero-cta">
                <a href="<?= url('products.php') ?>" class="btn btn-dark">تسوّق التشكيلة <?= icon('arrow', 18, 'icon-arrow') ?></a>
                <a href="#featured" class="btn">الأكثر طلباً</a>
            </div>
            <div class="hero-stats">
                <div><b class="ltr">+12k</b><span>عميل راضٍ</span></div>
                <div><b class="ltr"><?= e(number_format((float)($stats['rating'] ?: 4.8), 1)) ?>/5</b><span>متوسط التقييم</span></div>
                <div><b>24 ساعة</b><span>للشحن من المستودع</span></div>
            </div>
        </div>

        <div class="hero-media reveal reveal-d1">
            <div class="frame">
                <img src="https://images.unsplash.com/photo-1618366712010-f4ae9c647dcb?auto=format&fit=crop&w=1100&q=80"
                     alt="سماعة رأس لاسلكية على خلفية دافئة" width="1100" height="1265" fetchpriority="high">
            </div>
            <span class="hero-tag"><span class="dot"></span> متوفر الآن · شحن اليوم</span>
            <?php if ($spot): ?>
            <a class="hero-card" href="<?= url('product.php?slug=' . urlencode($spot['slug'])) ?>">
                <img src="<?= e(product_image(product_images($spot)[1] ?? $spot['image'], 200)) ?>" alt="">
                <div>
                    <b><?= e($spot['name']) ?></b>
                    <span class="price-now"><?= money($spot['price']) ?></span>
                    <?php if ($spot['rating']): ?><div class="rating"><?= stars((float)$spot['rating'], 11) ?> (<?= (int)$spot['reviews_count'] ?>)</div><?php endif; ?>
                </div>
            </a>
            <?php endif; ?>
        </div>
    </div>
</section>

<div class="marquee" aria-hidden="true">
    <div class="marquee-track">
        <?php for ($i = 0; $i < 2; $i++): ?>
            <span>منتجات أصلية 100٪</span><span>ضمان حتى سنتين</span><span>الدفع عند الاستلام</span>
            <span>استرجاع مجاني خلال 14 يوماً</span><span>دعم فوري عبر واتساب</span><span>شحن لكل المدن</span>
        <?php endfor; ?>
    </div>
</div>

<section class="section">
    <div class="container">
        <div class="section-head reveal">
            <div>
                <span class="eyebrow">التصنيفات</span>
                <h2>ابدأ من حيث تحب</h2>
            </div>
            <a href="<?= url('products.php') ?>" class="link-arrow">كل المنتجات <?= icon('arrow', 16) ?></a>
        </div>
        <div class="cat-grid">
            <?php foreach ($categories as $i => $c): ?>
                <a class="cat-card reveal reveal-d<?= $i % 4 ?>" href="<?= url('products.php?category=' . urlencode($c['slug'])) ?>">
                    <img src="<?= e(product_image($c['image'], 700)) ?>" alt="" loading="lazy" width="700" height="930">
                    <div class="cat-info">
                        <div>
                            <h3><?= e($c['name']) ?></h3>
                            <small><?= (int)$c['total'] ?> منتجات</small>
                        </div>
                        <span class="circle"><?= icon('arrow', 18) ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if ($featured): ?>
<section class="section" id="featured" style="padding-top:0">
    <div class="container">
        <div class="section-head reveal">
            <div>
                <span class="eyebrow">الأكثر طلباً</span>
                <h2>اختيارات عملائنا هذا الشهر</h2>
            </div>
            <a href="<?= url('products.php?sort=popular') ?>" class="link-arrow">عرض الكل <?= icon('arrow', 16) ?></a>
        </div>
        <div class="product-grid">
            <?php foreach ($featured as $p) include __DIR__ . '/includes/product-card.php'; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="container">
    <div class="story reveal">
        <div class="story-media">
            <img src="https://images.unsplash.com/photo-1758598304520-75c10cfaf89a?auto=format&fit=crop&w=1100&q=80"
                 alt="امرأة تستمع للموسيقى بسماعة لاسلكية" loading="lazy">
        </div>
        <div class="story-copy">
            <span class="eyebrow">لماذا دُكّان</span>
            <h2>لا نبيع كل شيء.<br>نبيع ما نثق به.</h2>
            <p>كل جهاز في المتجر جرّبه فريقنا قبل أن يُعرض. نتعامل مباشرة مع الوكلاء، لذلك تحصل على المنتج الأصلي بسعر عادل وضمان حقيقي.</p>
            <ul class="story-points">
                <li><?= icon('shield', 20) ?> ضمان الوكيل على كل الأجهزة</li>
                <li><?= icon('truck', 20) ?> شحن خلال 24 ساعة من مستودعنا</li>
                <li><?= icon('return', 20) ?> استرجاع مجاني خلال 14 يوماً</li>
            </ul>
            <div><a href="<?= url('products.php') ?>" class="btn btn-light">اكتشف المتجر <?= icon('arrow', 18, 'icon-arrow') ?></a></div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head reveal">
            <div>
                <span class="eyebrow">وصل حديثاً</span>
                <h2>الجديد في الرفوف</h2>
            </div>
            <a href="<?= url('products.php?sort=newest') ?>" class="link-arrow">عرض الكل <?= icon('arrow', 16) ?></a>
        </div>
        <div class="product-grid">
            <?php foreach ($latest as $p) include __DIR__ . '/includes/product-card.php'; ?>
        </div>
    </div>
</section>

<section class="container">
    <div class="promo-duo">
        <a class="promo reveal" href="<?= url('products.php?category=watches') ?>">
            <img src="https://images.unsplash.com/photo-1508685096489-7aacd43bd3b1?auto=format&fit=crop&w=1200&q=75" alt="" loading="lazy">
            <small>الساعات الذكية</small>
            <h3>تابع صحتك بأناقة، كل يوم.</h3>
            <span class="link-arrow">تسوّق الساعات <?= icon('arrow', 16) ?></span>
        </a>
        <div class="promo promo-light reveal reveal-d1">
            <small>عرض أول طلب</small>
            <h3>خصم 10٪ على طلبك الأول</h3>
            <p class="muted">استخدم الكود عند الطلب عبر واتساب أو أخبر المندوب.</p>
            <div><button class="promo-code" type="button" data-copy="WELCOME10"><?= icon('copy', 16) ?> WELCOME10</button></div>
        </div>
    </div>
</section>

<?php if ($quotes): ?>
<section class="section">
    <div class="container">
        <div class="section-head reveal">
            <div>
                <span class="eyebrow">آراء العملاء</span>
                <h2>كلامهم، لا كلامنا</h2>
            </div>
            <span class="rating" style="font-size:15px"><?= stars((float)($stats['rating'] ?: 5), 16) ?> <span class="ltr"><?= e(number_format((float)$stats['rating'], 1)) ?></span> من تقييمات حقيقية</span>
        </div>
        <div class="quotes">
            <?php foreach ($quotes as $i => $r): ?>
                <figure class="quote reveal reveal-d<?= $i ?>" style="margin:0">
                    <?= stars((float)$r['rating'], 15) ?>
                    <p>«<?= e($r['comment']) ?>»</p>
                    <footer>
                        <span class="avatar"><?= e(mb_substr($r['name'], 0, 1)) ?></span>
                        <div>
                            <b><?= e($r['name']) ?></b>
                            <small>اشترى: <?= e($r['product_name']) ?></small>
                        </div>
                        <span class="verified" style="margin-inline-start:auto"><?= icon('check', 14) ?> مشترٍ مؤكد</span>
                    </footer>
                </figure>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="container">
    <div class="services">
        <div class="service"><?= icon('truck', 24) ?><div><b>شحن سريع</b><span>خلال 2–4 أيام لكل المدن</span></div></div>
        <div class="service"><?= icon('cash', 24) ?><div><b>الدفع عند الاستلام</b><span>ادفع عندما يصلك طلبك</span></div></div>
        <div class="service"><?= icon('shield', 24) ?><div><b>ضمان أصلي</b><span>حتى سنتين على الأجهزة</span></div></div>
        <div class="service"><?= icon('return', 24) ?><div><b>استرجاع سهل</b><span>مجاناً خلال 14 يوماً</span></div></div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
