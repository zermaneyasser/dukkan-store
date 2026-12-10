<?php
require __DIR__ . '/includes/bootstrap.php';

$stmt = db()->prepare(product_select() . " AND p.slug = ?");
$stmt->execute([(string)($_GET['slug'] ?? '')]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    $pageTitle = 'المنتج غير موجود';
    require __DIR__ . '/includes/header.php';
    echo '<div class="container" style="padding:60px 0 96px"><div class="empty-state">' . icon('search', 40) . '<h3>المنتج غير موجود</h3>
          <p class="muted">ربما تم حذفه أو تغيير رابطه.</p><a class="btn btn-dark" href="' . url('products.php') . '">تصفح المنتجات</a></div></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
$pid = (int)$product['id'];

/* ---------- New review ---------- */
$reviewErrors = [];
$old = ['name' => '', 'rating' => 0, 'comment' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'review') {
    verify_csrf();
    $old = [
        'name'    => trim((string)($_POST['name'] ?? '')),
        'rating'  => (int)($_POST['rating'] ?? 0),
        'comment' => trim((string)($_POST['comment'] ?? '')),
    ];
    if (mb_strlen($old['name']) < 2 || mb_strlen($old['name']) > 60) $reviewErrors['name'] = 'اكتب اسماً من 2 إلى 60 حرفاً.';
    if ($old['rating'] < 1 || $old['rating'] > 5)                    $reviewErrors['rating'] = 'اختر تقييماً من 1 إلى 5 نجوم.';
    if (mb_strlen($old['comment']) < 10 || mb_strlen($old['comment']) > 1000) $reviewErrors['comment'] = 'اكتب رأيك في 10 أحرف على الأقل.';
    if (!empty($_SESSION['reviewed'][$pid]))                           $reviewErrors['form'] = 'لقد قيّمت هذا المنتج مسبقاً، شكراً لك!';

    if (!$reviewErrors) {
        db()->prepare("INSERT INTO reviews (product_id, name, rating, comment) VALUES (?, ?, ?, ?)")
            ->execute([$pid, $old['name'], $old['rating'], $old['comment']]);
        $_SESSION['reviewed'][$pid] = true;
        flash('success', 'شكراً! تم نشر تقييمك.');
        redirect('product.php?slug=' . urlencode($product['slug']) . '#reviews');
    }
}

$reviews = db()->prepare("SELECT name, rating, comment, created_at FROM reviews
                          WHERE product_id = ? AND is_approved = 1 ORDER BY created_at DESC LIMIT 30");
$reviews->execute([$pid]);
$reviews = $reviews->fetchAll();
$dist = array_fill(1, 5, 0);
foreach ($reviews as $r) $dist[(int)$r['rating']]++;

$related = db()->prepare(product_select() . " AND p.category_id <=> ? AND p.id <> ? ORDER BY p.stock > 0 DESC, p.is_featured DESC, p.id LIMIT 4");
$related->execute([$product['category_id'], $pid]);
$related = $related->fetchAll();

$images = product_images($product);
$specs  = product_specs($product['specs'] ?? '');
$off    = discount_percent($product['price'], $product['old_price']);
$stock  = (int)$product['stock'];
$rating = (float)($product['rating'] ?? 0);
$waText = 'مرحباً، أريد طلب: ' . $product['name'] . ' (' . money($product['price']) . ')';

$pageTitle = $product['name'];
$metaDescription = mb_substr((string)$product['description'], 0, 155);
$ogImage = product_image($images[0] ?? '', 1200);
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <nav class="crumbs" aria-label="مسار التنقل" style="padding:28px 0 24px">
        <a href="<?= url() ?>">الرئيسية</a> <?= icon('chev-l', 14) ?>
        <?php if ($product['category_slug']): ?>
            <a href="<?= url('products.php?category=' . urlencode($product['category_slug'])) ?>"><?= e($product['category_name']) ?></a> <?= icon('chev-l', 14) ?>
        <?php endif; ?>
        <span><?= e($product['name']) ?></span>
    </nav>

    <div class="pdp">
        <div class="gallery" data-gallery>
            <div class="thumbs" role="tablist" aria-label="صور المنتج">
                <?php foreach ($images as $i => $img): ?>
                    <button type="button" class="<?= $i === 0 ? 'active' : '' ?>" data-src="<?= e(product_image($img, 1200)) ?>" aria-label="الصورة <?= $i + 1 ?>">
                        <img src="<?= e(product_image($img, 200)) ?>" alt="">
                    </button>
                <?php endforeach; ?>
            </div>
            <div class="main-image" data-zoom>
                <img src="<?= e(product_image($images[0] ?? '', 1200)) ?>" alt="<?= e($product['name']) ?>" width="1200" height="1500" data-main-img>
                <div class="product-flags">
                    <?php if ($off): ?><span class="flag flag-sale">وفّر <?= $off ?>٪</span><?php endif; ?>
                </div>
            </div>
        </div>

        <div class="pdp-info">
            <span class="product-cat"><?= e($product['category_name']) ?></span>
            <h1><?= e($product['name']) ?></h1>
            <div class="pdp-rating">
                <?php if ($rating > 0): ?>
                    <?= stars($rating, 15) ?> <span><?= e(number_format($rating, 1)) ?></span>
                    <a href="#reviews"><?= (int)$product['reviews_count'] ?> تقييم</a>
                <?php else: ?>
                    <a href="#reviews">كن أول من يقيّم هذا المنتج</a>
                <?php endif; ?>
            </div>

            <div class="pdp-price">
                <span class="price-now"><?= money($product['price']) ?></span>
                <?php if ($off): ?>
                    <del class="price-old"><?= money($product['old_price']) ?></del>
                    <span class="save-pill">وفّر <?= money($product['old_price'] - $product['price']) ?></span>
                <?php endif; ?>
            </div>
            <p class="pdp-lead"><?= e(mb_strimwidth((string)$product['description'], 0, 260, '…')) ?></p>

            <div class="stock-line <?= $stock === 0 ? 'out' : ($stock <= 5 ? 'low' : '') ?>">
                <span class="dot"></span>
                <?php if ($stock === 0): ?>نفدت الكمية، سيتوفر قريباً
                <?php elseif ($stock <= 5): ?>بقيت <?= $stock ?> قطع فقط في المخزون
                <?php else: ?>متوفر في المخزون، يُشحن خلال 24 ساعة
                <?php endif; ?>
            </div>
            <?php if ($stock > 0 && $stock <= 5): ?><div class="stock-bar"><span style="width:<?= $stock * 20 ?>%"></span></div><?php endif; ?>

            <?php if ($stock > 0): ?>
                <form action="<?= url('cart-action.php') ?>" method="post" class="add-to-cart-form" data-main-buy>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= $pid ?>">
                    <div class="buy-row">
                        <div class="qty" data-qty>
                            <button type="button" data-step="1" aria-label="زيادة"><?= icon('plus', 16) ?></button>
                            <input type="number" name="qty" value="1" min="1" max="<?= $stock ?>" aria-label="الكمية">
                            <button type="button" data-step="-1" aria-label="إنقاص"><?= icon('minus', 16) ?></button>
                        </div>
                        <button type="submit" class="btn btn-dark">أضف إلى السلة</button>
                        <button class="tool-btn" type="button" aria-label="أضف للمفضلة" data-wish="<?= $pid ?>"><?= icon('heart', 20) ?></button>
                    </div>
                    <button type="submit" name="buy_now" value="1" class="btn btn-accent btn-block" style="margin-bottom:10px">اشترِ الآن، والدفع عند الاستلام</button>
                </form>
            <?php else: ?>
                <div class="buy-row">
                    <button class="btn btn-dark" disabled style="flex:1">غير متوفر حالياً</button>
                    <button class="tool-btn" type="button" aria-label="أضف للمفضلة" data-wish="<?= $pid ?>"><?= icon('heart', 20) ?></button>
                </div>
            <?php endif; ?>
            <a class="btn btn-whatsapp" href="https://wa.me/<?= e(store_whatsapp()) ?>?text=<?= rawurlencode($waText) ?>" target="_blank" rel="noopener">
                <?= icon('whatsapp', 20) ?> اطلب أو استفسر عبر واتساب
            </a>

            <div class="assure">
                <div><?= icon('truck', 22) ?><b>شحن خلال 24 ساعة</b><span class="muted">مجاني فوق <?= money(config('app.free_shipping')) ?></span></div>
                <div><?= icon('shield', 22) ?><b>ضمان الوكيل</b><span class="muted">منتج أصلي 100٪</span></div>
                <div><?= icon('return', 22) ?><b>استرجاع مجاني</b><span class="muted">خلال 14 يوماً</span></div>
            </div>

            <div class="accordion">
                <details open>
                    <summary>الوصف <?= icon('plus', 18) ?></summary>
                    <div class="acc-body"><?= nl2br(e($product['description'])) ?></div>
                </details>
                <?php if ($specs): ?>
                <details>
                    <summary>المواصفات <?= icon('plus', 18) ?></summary>
                    <div class="acc-body">
                        <table class="spec-table">
                            <?php foreach ($specs as [$k, $v]): ?><tr><th scope="row"><?= e($k) ?></th><td><?= e($v) ?></td></tr><?php endforeach; ?>
                        </table>
                    </div>
                </details>
                <?php endif; ?>
                <details>
                    <summary>الشحن والاسترجاع <?= icon('plus', 18) ?></summary>
                    <div class="acc-body">نشحن الطلبات خلال 24 ساعة من التأكيد، ويصل الطلب خلال 2 إلى 4 أيام عمل لكل المدن. يمكنك إرجاع المنتج مجاناً خلال 14 يوماً إذا كان بحالته الأصلية.</div>
                </details>
            </div>
        </div>
    </div>
</div>

<section class="section" id="reviews" style="border-top:1px solid var(--line)">
    <div class="container reviews">
        <div class="review-summary">
            <span class="eyebrow">تقييمات العملاء</span>
            <div style="display:flex;align-items:flex-end;gap:14px;margin-top:14px">
                <span class="review-score"><?= $rating ? e(number_format($rating, 1)) : '–' ?></span>
                <div style="padding-bottom:6px"><?= stars($rating, 18) ?><div class="muted" style="font-size:14px"><?= count($reviews) ?> تقييم</div></div>
            </div>
            <div class="bars">
                <?php for ($s = 5; $s >= 1; $s--): $pc = $reviews ? round($dist[$s] / count($reviews) * 100) : 0; ?>
                    <div class="bar-row"><span><?= $s ?> ★</span><div class="bar"><span style="width:<?= $pc ?>%"></span></div><span><?= $dist[$s] ?></span></div>
                <?php endfor; ?>
            </div>
            <a href="#review-form" class="btn btn-block">اكتب تقييمك</a>
        </div>

        <div>
            <?php if ($reviews): ?>
                <div class="review-list">
                    <?php foreach ($reviews as $r): ?>
                        <article class="review">
                            <div class="review-head">
                                <div style="display:flex;gap:12px;align-items:center">
                                    <span class="avatar"><?= e(mb_substr($r['name'], 0, 1)) ?></span>
                                    <div><b><?= e($r['name']) ?></b><br><?= stars((float)$r['rating'], 13) ?></div>
                                </div>
                                <time datetime="<?= e(date('Y-m-d', strtotime($r['created_at']))) ?>"><?= e(date('Y/m/d', strtotime($r['created_at']))) ?></time>
                            </div>
                            <p><?= nl2br(e($r['comment'])) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="muted">لا توجد تقييمات بعد. شاركنا رأيك وساعد غيرك في الاختيار.</p>
            <?php endif; ?>

            <form method="post" class="review-form" id="review-form" novalidate>
                <h3 style="margin:0">شاركنا رأيك</h3>
                <?= csrf_field() ?>
                <input type="hidden" name="form" value="review">
                <?php if (!empty($reviewErrors['form'])): ?><div class="alert alert-info"><?= e($reviewErrors['form']) ?></div><?php endif; ?>
                <div class="form-group <?= isset($reviewErrors['rating']) ? 'has-error' : '' ?>">
                    <label id="rating-label">تقييمك</label>
                    <div class="star-input" role="radiogroup" aria-labelledby="rating-label">
                        <?php for ($s = 5; $s >= 1; $s--): ?>
                            <input type="radio" id="star<?= $s ?>" name="rating" value="<?= $s ?>" <?= $old['rating'] === $s ? 'checked' : '' ?>>
                            <label for="star<?= $s ?>" aria-label="<?= $s ?> نجوم"><svg width="26" height="26" viewBox="0 0 24 24"><path d="M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8L3.5 9.7l5.9-.9z"/></svg></label>
                        <?php endfor; ?>
                    </div>
                    <?php if (isset($reviewErrors['rating'])): ?><span class="err"><?= e($reviewErrors['rating']) ?></span><?php endif; ?>
                </div>
                <div class="form-group <?= isset($reviewErrors['name']) ? 'has-error' : '' ?>">
                    <label for="r-name">الاسم</label>
                    <input class="field" id="r-name" name="name" maxlength="60" value="<?= e($old['name']) ?>" autocomplete="name">
                    <?php if (isset($reviewErrors['name'])): ?><span class="err"><?= e($reviewErrors['name']) ?></span><?php endif; ?>
                </div>
                <div class="form-group <?= isset($reviewErrors['comment']) ? 'has-error' : '' ?>">
                    <label for="r-comment">رأيك في المنتج</label>
                    <textarea class="field" id="r-comment" name="comment" maxlength="1000" rows="4"><?= e($old['comment']) ?></textarea>
                    <?php if (isset($reviewErrors['comment'])): ?><span class="err"><?= e($reviewErrors['comment']) ?></span><?php endif; ?>
                </div>
                <div><button class="btn btn-dark" type="submit">نشر التقييم</button></div>
            </form>
        </div>
    </div>
</section>

<?php if ($related): ?>
<section class="section" style="padding-top:0">
    <div class="container">
        <div class="section-head">
            <div><span class="eyebrow">قد يعجبك أيضاً</span><h2>من نفس التشكيلة</h2></div>
        </div>
        <div class="product-grid">
            <?php foreach ($related as $p) include __DIR__ . '/includes/product-card.php'; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($stock > 0): ?>
<div class="sticky-buy" data-sticky-buy aria-hidden="true">
    <div class="container">
        <img src="<?= e(product_image($images[0] ?? '', 120)) ?>" alt="">
        <div class="sb-name"><b><?= e($product['name']) ?></b><span class="price-now" style="font-size:14px"><?= money($product['price']) ?></span></div>
        <button class="btn btn-dark btn-sm" type="button" data-sticky-add>أضف إلى السلة</button>
    </div>
</div>
<?php endif; ?>

<?php if ($reviewErrors && empty($reviewErrors['form'])): ?>
<script>document.addEventListener('DOMContentLoaded', () => document.getElementById('review-form').scrollIntoView());</script>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
