<?php
/** @var string $pageTitle  @var string $activeNav */
$pageTitle = $pageTitle ?? '';
$activeNav = $activeNav ?? '';
$categoriesNav = db()->query("SELECT name, slug, icon FROM categories ORDER BY id")->fetchAll();
$q = trim((string)($_GET['q'] ?? ''));
$cartCount = cart_count();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ? $pageTitle . ' | ' . config('app.name') : config('app.name') . ' | ' . config('app.tagline')) ?></title>
    <meta name="description" content="<?= e($metaDescription ?? config('app.tagline')) ?>">
    <meta name="theme-color" content="#f5f3ee">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta property="og:title" content="<?= e($pageTitle ?: config('app.name')) ?>">
    <meta property="og:description" content="<?= e($metaDescription ?? config('app.tagline')) ?>">
    <?php if (!empty($ogImage)): ?><meta property="og:image" content="<?= e($ogImage) ?>"><?php endif; ?>
    <link rel="icon" href="<?= url('assets/img/favicon.svg') ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://images.unsplash.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=2">
</head>
<body data-base="<?= e(url()) ?>"<?= !empty($bodyPage) ? ' data-page="' . e($bodyPage) . '"' : '' ?>>
<a class="skip-link" href="#main">تخطَّ إلى المحتوى</a>

<div class="announce">
    <div class="container">
        <span>شحن مجاني للطلبات فوق <strong><?= money(config('app.free_shipping')) ?></strong> · والدفع عند الاستلام</span>
        <nav class="announce-links" aria-label="روابط مساعدة">
            <a href="<?= url('track.php') ?>">تتبع طلبك</a>
            <a href="https://wa.me/<?= e(store_whatsapp()) ?>" target="_blank" rel="noopener">تواصل عبر واتساب</a>
        </nav>
    </div>
</div>

<header class="site-header" data-header>
    <div class="container header-inner">
        <nav class="main-nav" aria-label="القائمة الرئيسية">
            <a href="<?= url() ?>" class="<?= $activeNav === 'home' ? 'active' : '' ?>">الرئيسية</a>
            <a href="<?= url('products.php') ?>" class="<?= $activeNav === 'all' ? 'active' : '' ?>">المتجر</a>
            <?php foreach (array_slice($categoriesNav, 0, 3) as $c): ?>
                <a href="<?= url('products.php?category=' . urlencode($c['slug'])) ?>"
                   class="<?= $activeNav === 'cat-' . $c['slug'] ? 'active' : '' ?>"><?= e($c['name']) ?></a>
            <?php endforeach; ?>
        </nav>
        <button class="icon-btn menu-toggle" type="button" aria-label="القائمة" aria-expanded="false" data-menu-toggle><?= icon('menu', 22) ?></button>

        <a href="<?= url() ?>" class="logo" aria-label="<?= e(config('app.name')) ?> - الرئيسية"><?= e(config('app.name')) ?><i></i></a>

        <div class="header-actions">
            <button class="icon-btn" type="button" aria-label="بحث" aria-expanded="false" data-search-toggle><?= icon('search', 21) ?></button>
            <a href="<?= url('products.php?wishlist=1') ?>" class="icon-btn" aria-label="المفضلة" data-wishlist-link>
                <?= icon('heart', 21) ?><span class="badge-count" data-wish-count hidden>0</span>
            </a>
            <a href="<?= url('cart.php') ?>" class="icon-btn" aria-label="السلة" data-cart-open>
                <?= icon('bag', 21) ?><span class="badge-count" data-cart-count <?= $cartCount ? '' : 'hidden' ?>><?= $cartCount ?></span>
            </a>
        </div>
    </div>

    <div class="search-panel" data-search-panel hidden>
        <div class="container">
            <form action="<?= url('products.php') ?>" method="get" role="search">
                <?= icon('search', 24) ?>
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="عمّ تبحث اليوم؟" aria-label="ابحث في المتجر">
                <button type="button" class="icon-btn" aria-label="إغلاق البحث" data-search-toggle><?= icon('close', 20) ?></button>
            </form>
            <div class="search-hints">
                <span>الأكثر بحثاً:</span>
                <a class="chip" href="<?= url('products.php?q=' . urlencode('سماعة')) ?>">سماعات</a>
                <a class="chip" href="<?= url('products.php?q=' . urlencode('ساعة')) ?>">ساعات ذكية</a>
                <a class="chip" href="<?= url('products.php?q=' . urlencode('شاحن')) ?>">شواحن</a>
                <a class="chip" href="<?= url('products.php?q=' . urlencode('هاتف')) ?>">هواتف</a>
            </div>
        </div>
    </div>
</header>

<nav class="mobile-nav" data-mobile-nav aria-label="قائمة الجوال">
    <a href="<?= url() ?>">الرئيسية <?= icon('chev-l', 18) ?></a>
    <a href="<?= url('products.php') ?>">كل المنتجات <?= icon('chev-l', 18) ?></a>
    <?php foreach ($categoriesNav as $c): ?>
        <a href="<?= url('products.php?category=' . urlencode($c['slug'])) ?>"><?= e($c['name']) ?> <?= icon('chev-l', 18) ?></a>
    <?php endforeach; ?>
    <a href="<?= url('track.php') ?>">تتبع طلبك <?= icon('chev-l', 18) ?></a>
</nav>

<div class="toast-stack" aria-live="polite">
    <?php foreach (get_flashes() as $f): ?>
        <div class="toast toast-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
</div>

<main id="main">
