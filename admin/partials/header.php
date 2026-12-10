<?php
/** @var string $pageTitle @var string $active */
$newOrders = (int)db()->query("SELECT COUNT(*) FROM orders WHERE status = 'new'")->fetchColumn();
$admin = current_admin();
$nav = [
    'dashboard'  => ['index.php',      'الرئيسية',   '<path d="M3 12l9-8 9 8M5 10v10h14V10"/>'],
    'orders'     => ['orders.php',     'الطلبات',    '<path d="M6 2h12l2 6H4zM4 8h16v13H4zM9 12h6"/>'],
    'products'   => ['products.php',   'المنتجات',   '<path d="M21 8l-9-5-9 5 9 5 9-5zM3 8v8l9 5 9-5V8M12 13v8"/>'],
    'categories' => ['categories.php', 'التصنيفات',  '<path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"/>'],
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e($pageTitle) ?> | لوحة التحكم - <?= e(config('app.name')) ?></title>
    <link rel="icon" href="<?= url('assets/img/favicon.svg') ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/admin.css') ?>">
</head>
<body class="admin">
<div class="admin-shell">
    <aside class="sidebar" id="sidebar">
        <a href="<?= url('admin/') ?>" class="logo logo-light"><span class="logo-mark">د</span><span>لوحة التحكم</span></a>
        <nav>
            <?php foreach ($nav as $key => [$href, $label, $icon]): ?>
                <a href="<?= url('admin/' . $href) ?>" class="<?= $active === $key ? 'active' : '' ?>">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><?= $icon ?></svg>
                    <?= $label ?>
                    <?php if ($key === 'orders' && $newOrders): ?><span class="nav-count"><?= $newOrders ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-foot">
            <a href="<?= url() ?>" target="_blank">↗ عرض المتجر</a>
            <form action="<?= url('admin/logout.php') ?>" method="post"><?= csrf_field() ?><button>تسجيل الخروج</button></form>
        </div>
    </aside>

    <div class="admin-main">
        <header class="admin-top">
            <button class="icon-btn menu-btn" onclick="document.getElementById('sidebar').classList.toggle('open')" aria-label="القائمة">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
            </button>
            <h1><?= e($pageTitle) ?></h1>
            <div class="admin-user"><span class="avatar"><?= e(mb_substr($admin['name'], 0, 1)) ?></span><span class="hide-sm"><?= e($admin['name']) ?></span></div>
        </header>

        <div class="toast-stack" aria-live="polite">
            <?php foreach (get_flashes() as $f): ?>
                <div class="toast toast-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
            <?php endforeach; ?>
        </div>

        <div class="admin-content">
