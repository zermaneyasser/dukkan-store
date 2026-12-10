<?php
require __DIR__ . '/partials/auth.php';

$pdo = db();
$stats = $pdo->query("SELECT
        COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN total END), 0)   AS revenue,
        COUNT(*)                                                            AS orders,
        SUM(status = 'new')                                                 AS new_orders,
        COALESCE(AVG(CASE WHEN status <> 'cancelled' THEN total END), 0)    AS avg_order
    FROM orders")->fetch();
$productsCount = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$lowStock = $pdo->query("SELECT id, name, stock, image FROM products WHERE stock <= 5 ORDER BY stock ASC LIMIT 5")->fetchAll();
$latest = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 6")->fetchAll();
$top = $pdo->query("SELECT oi.product_name, SUM(oi.quantity) AS qty, SUM(oi.quantity * oi.price) AS revenue
                    FROM order_items oi JOIN orders o ON o.id = oi.order_id AND o.status <> 'cancelled'
                    GROUP BY oi.product_name ORDER BY qty DESC LIMIT 5")->fetchAll();

// Sales for the last 7 days (including days with zero sales)
$rows = $pdo->query("SELECT DATE(created_at) d, SUM(total) t FROM orders
                     WHERE status <> 'cancelled' AND created_at >= CURDATE() - INTERVAL 6 DAY
                     GROUP BY DATE(created_at)")->fetchAll(PDO::FETCH_KEY_PAIR);
$days = [];
$arDays = ['Sun' => 'الأحد', 'Mon' => 'الإثنين', 'Tue' => 'الثلاثاء', 'Wed' => 'الأربعاء', 'Thu' => 'الخميس', 'Fri' => 'الجمعة', 'Sat' => 'السبت'];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i day"));
    $days[] = ['label' => $arDays[date('D', strtotime($d))], 'total' => (float)($rows[$d] ?? 0)];
}
$max = max(1, max(array_column($days, 'total')));
$statuses = order_statuses();

$pageTitle = 'الرئيسية';
$active = 'dashboard';
require __DIR__ . '/partials/header.php';
?>
<div class="stat-grid">
    <div class="stat-card"><span class="stat-icon" style="--c:#4f46e5">💰</span><div><small>إجمالي المبيعات</small><strong><?= money($stats['revenue']) ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon" style="--c:#0ea5e9">🧾</span><div><small>عدد الطلبات</small><strong><?= (int)$stats['orders'] ?></strong></div></div>
    <a class="stat-card" href="<?= url('admin/orders.php?status=new') ?>"><span class="stat-icon" style="--c:#f59e0b">🔔</span><div><small>طلبات جديدة</small><strong><?= (int)$stats['new_orders'] ?></strong></div></a>
    <div class="stat-card"><span class="stat-icon" style="--c:#16a34a">📦</span><div><small>المنتجات</small><strong><?= $productsCount ?></strong></div></div>
</div>

<div class="admin-grid">
    <section class="card">
        <div class="card-head"><h3>المبيعات آخر 7 أيام</h3><span class="muted small">متوسط الطلب: <?= money($stats['avg_order']) ?></span></div>
        <div class="bar-chart" role="img" aria-label="مخطط المبيعات">
            <?php foreach ($days as $d): ?>
                <div class="bar-col">
                    <span class="bar-val"><?= $d['total'] ? number_format($d['total']) : '' ?></span>
                    <div class="bar" style="height: <?= max(2, round($d['total'] / $max * 100)) ?>%"></div>
                    <span class="bar-label"><?= $d['label'] ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="card">
        <div class="card-head"><h3>⚠️ مخزون منخفض</h3><a href="<?= url('admin/products.php?stock=low') ?>" class="link-more">عرض الكل</a></div>
        <?php if ($lowStock): ?>
            <ul class="mini-list">
                <?php foreach ($lowStock as $p): ?>
                    <li>
                        <img src="<?= e(product_image($p['image'])) ?>" alt="" width="40" height="40">
                        <a href="<?= url('admin/product-form.php?id=' . $p['id']) ?>"><?= e($p['name']) ?></a>
                        <span class="badge <?= $p['stock'] == 0 ? 'badge-red' : 'badge-amber' ?>"><?= $p['stock'] == 0 ? 'نفد' : $p['stock'] . ' قطع' ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?><p class="muted">كل المنتجات متوفرة بكميات جيدة 👍</p><?php endif; ?>
    </section>
</div>

<div class="admin-grid">
    <section class="card">
        <div class="card-head"><h3>آخر الطلبات</h3><a href="<?= url('admin/orders.php') ?>" class="link-more">كل الطلبات</a></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>رقم الطلب</th><th>العميل</th><th>الإجمالي</th><th>الحالة</th><th>التاريخ</th></tr></thead>
                <tbody>
                <?php foreach ($latest as $o): ?>
                    <tr class="row-link" onclick="location='<?= url('admin/order.php?id=' . $o['id']) ?>'">
                        <td><a href="<?= url('admin/order.php?id=' . $o['id']) ?>" dir="ltr"><strong><?= e($o['order_number']) ?></strong></a></td>
                        <td><?= e($o['customer_name']) ?></td>
                        <td><?= money($o['total']) ?></td>
                        <td><span class="badge <?= $statuses[$o['status']]['class'] ?>"><?= $statuses[$o['status']]['label'] ?></span></td>
                        <td class="muted small"><?= e(date('Y/m/d', strtotime($o['created_at']))) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="card-head"><h3>🏆 الأكثر مبيعاً</h3></div>
        <ol class="rank-list">
            <?php foreach ($top as $t): ?>
                <li><span><?= e($t['product_name']) ?></span><small class="muted"><?= (int)$t['qty'] ?> مبيع · <?= money($t['revenue']) ?></small></li>
            <?php endforeach; ?>
            <?php if (!$top): ?><p class="muted">لا توجد مبيعات بعد.</p><?php endif; ?>
        </ol>
    </section>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
