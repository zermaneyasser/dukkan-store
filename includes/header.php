<?php
/** @var string $pageTitle  @var string $activeNav */
$pageTitle = $pageTitle ?? '';
$activeNav = $activeNav ?? '';
$categoriesNav = db()->query("SELECT name, slug, icon FROM categories ORDER BY id")->fetchAll();
$q = trim((string)($_GET['q'] ?? ''));
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ? $pageTitle . ' | ' . config('app.name') : config('app.name') . ' | ' . config('app.tagline')) ?></title>
    <meta name="description" content="<?= e($metaDescription ?? config('app.tagline')) ?>">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <link rel="icon" href="<?= url('assets/img/favicon.svg') ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>
<a class="skip-link" href="#main">تخطَّ إلى المحتوى</a>

<div class="topbar">
    <div class="container">
        🚚 شحن مجاني للطلبات فوق <?= money(config('app.free_shipping')) ?> · الدفع عند الاستلام
    </div>
</div>

<header class="site-header">
    <div class="container header-inner">
        <a href="<?= url() ?>" class="logo" aria-label="<?= e(config('app.name')) ?> - الرئيسية">
            <span class="logo-mark">د</span><span><?= e(config('app.name')) ?></span>
        </a>

        <form class="search" action="<?= url('products.php') ?>" method="get" role="search">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="ابحث عن منتج..." aria-label="بحث">
            <button type="submit" aria-label="بحث">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            </button>
        </form>

        <nav class="header-actions">
            <a href="<?= url('track.php') ?>" class="icon-link <?= $activeNav === 'track' ? 'active' : '' ?>" title="تتبع طلبك">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/></svg>
                <span class="hide-sm">تتبع طلبك</span>
            </a>
            <a href="<?= url('cart.php') ?>" class="icon-link cart-link <?= $activeNav === 'cart' ? 'active' : '' ?>" title="السلة">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6"/><circle cx="10" cy="20" r="1.5"/><circle cx="17" cy="20" r="1.5"/></svg>
                <span class="hide-sm">السلة</span>
                <span class="cart-badge" data-cart-count <?= cart_count() ? '' : 'hidden' ?>><?= cart_count() ?></span>
            </a>
        </nav>
    </div>

    <nav class="cat-nav" aria-label="التصنيفات">
        <div class="container cat-nav-inner">
            <a href="<?= url() ?>" class="<?= $activeNav === 'home' ? 'active' : '' ?>">الرئيسية</a>
            <a href="<?= url('products.php') ?>" class="<?= $activeNav === 'all' ? 'active' : '' ?>">كل المنتجات</a>
            <?php foreach ($categoriesNav as $c): ?>
                <a href="<?= url('products.php?category=' . urlencode($c['slug'])) ?>"
                   class="<?= $activeNav === 'cat-' . $c['slug'] ? 'active' : '' ?>"><?= e($c['icon'] . ' ' . $c['name']) ?></a>
            <?php endforeach; ?>
        </div>
    </nav>
</header>

<div class="toast-stack" aria-live="polite">
    <?php foreach (get_flashes() as $f): ?>
        <div class="toast toast-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
</div>

<main id="main">
