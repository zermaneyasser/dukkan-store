<?php
/** @var string $pageTitle @var string $active  (optional: $crumb, $topActions) */
$newOrders = (int)db()->query("SELECT COUNT(*) FROM orders WHERE status = 'new'")->fetchColumn();
$admin = current_admin();
$nav = [
    'dashboard'  => ['index.php',      'نظرة عامة', 'grid'],
    'orders'     => ['orders.php',     'الطلبات',   'receipt'],
    'products'   => ['products.php',   'المنتجات',  'box'],
    'categories' => ['categories.php', 'التصنيفات', 'filter'],
    'reviews'    => ['reviews.php',    'التقييمات', 'star'],
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($pageTitle) ?> | لوحة تحكم <?= e(config('app.name')) ?></title>
    <link rel="icon" href="<?= url('assets/img/favicon.svg') ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/admin.css') ?>?v=2">
</head>
<body>
<div class="shell">
    <aside class="side" id="sidebar" aria-label="القائمة الجانبية">
        <a href="<?= url('admin/') ?>" class="side-logo"><?= e(config('app.name')) ?><i></i><small>لوحة التحكم</small></a>
        <div class="side-label">المتجر</div>
        <nav>
            <?php foreach ($nav as $key => [$href, $label, $ic]): ?>
                <a href="<?= url('admin/' . $href) ?>" class="<?= $active === $key ? 'active' : '' ?>" <?= $active === $key ? 'aria-current="page"' : '' ?>>
                    <?= icon($ic, 19) ?> <?= $label ?>
                    <?php if ($key === 'orders' && $newOrders): ?><span class="nav-count" aria-label="<?= $newOrders ?> طلبات جديدة"><?= $newOrders ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="side-foot">
            <a href="<?= url() ?>" target="_blank" rel="noopener"><?= icon('external', 18) ?> عرض المتجر</a>
            <form action="<?= url('admin/logout.php') ?>" method="post"><?= csrf_field() ?><button type="submit"><?= icon('logout', 18) ?> تسجيل الخروج</button></form>
        </div>
    </aside>

    <div class="main">
        <header class="top">
            <button class="icon-btn menu-btn" type="button" data-menu aria-label="القائمة"><?= icon('menu', 20) ?></button>
            <div>
                <?php if (!empty($crumb)): ?><span class="crumb"><?= $crumb ?></span><?php endif; ?>
                <h1><?= e($pageTitle) ?></h1>
            </div>
            <div class="top-actions">
                <form class="top-search" action="<?= url('admin/orders.php') ?>" method="get" role="search">
                    <?= icon('search', 16) ?>
                    <input type="search" name="q" placeholder="ابحث عن طلب أو عميل…" aria-label="بحث في الطلبات">
                </form>
                <a href="<?= url('admin/orders.php?status=new') ?>" class="icon-btn" aria-label="الطلبات الجديدة" style="position:relative">
                    <?= icon('bell', 18) ?>
                    <?php if ($newOrders): ?><span style="position:absolute;top:8px;left:9px;width:8px;height:8px;border-radius:50%;background:var(--accent);border:2px solid #fff"></span><?php endif; ?>
                </a>
                <div class="user-chip"><span class="name"><?= e($admin['name']) ?></span><span class="avatar"><?= e(mb_substr($admin['name'], 0, 1)) ?></span></div>
            </div>
        </header>

        <div class="toast-stack" aria-live="polite">
            <?php foreach (get_flashes() as $f): ?>
                <div class="toast toast-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
            <?php endforeach; ?>
        </div>

        <div class="content">
