<?php
require __DIR__ . '/partials/auth.php';

$pdo = db();
$range = (int)($_GET['days'] ?? 7);
if (!in_array($range, [7, 14, 30], true)) $range = 7;

/** Revenue / orders / avg for a window of days ending $endOffset days ago. */
$window = function (int $days, int $endOffset = 0) use ($pdo): array {
    $s = $pdo->prepare("SELECT COALESCE(SUM(total), 0) revenue, COUNT(*) orders, COALESCE(AVG(total), 0) avg_order
                        FROM orders WHERE status <> 'cancelled'
                        AND created_at >= CURDATE() - INTERVAL ? DAY AND created_at < CURDATE() + INTERVAL 1 DAY - INTERVAL ? DAY");
    $s->execute([$days - 1 + $endOffset, $endOffset]);
    return $s->fetch();
};
$now  = $window($range);
$prev = $window($range, $range);
$delta = fn($a, $b) => $b > 0 ? (int)round(($a - $b) / $b * 100) : null; // no comparison without prior data

$newOrdersCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'new'")->fetchColumn();
$customers = (int)$pdo->query("SELECT COUNT(DISTINCT phone) FROM orders")->fetchColumn();
$lowStock = $pdo->query("SELECT id, name, stock, image FROM products WHERE stock <= 5 ORDER BY stock ASC, name LIMIT 5")->fetchAll();
$latest = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 6")->fetchAll();
$top = $pdo->query("SELECT oi.product_name, MAX(p.image) image, SUM(oi.quantity) AS qty, SUM(oi.quantity * oi.price) AS revenue
                    FROM order_items oi JOIN orders o ON o.id = oi.order_id AND o.status <> 'cancelled'
                    LEFT JOIN products p ON p.id = oi.product_id
                    GROUP BY oi.product_name ORDER BY revenue DESC LIMIT 5")->fetchAll();
$topMax = max(1, (float)($top[0]['revenue'] ?? 1));
$byStatus = $pdo->query("SELECT status, COUNT(*) FROM orders GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$allOrders = max(1, array_sum($byStatus));

// Daily sales for the chart (zero-filled)
$s = $pdo->prepare("SELECT DATE(created_at) d, SUM(total) t, COUNT(*) c FROM orders
                    WHERE status <> 'cancelled' AND created_at >= CURDATE() - INTERVAL ? DAY
                    GROUP BY DATE(created_at)");
$s->execute([$range - 1]);
$rows = [];
foreach ($s as $r) $rows[$r['d']] = $r;
$arDays = ['Sun' => 'الأحد', 'Mon' => 'الإثنين', 'Tue' => 'الثلاثاء', 'Wed' => 'الأربعاء', 'Thu' => 'الخميس', 'Fri' => 'الجمعة', 'Sat' => 'السبت'];
$days = [];
for ($i = $range - 1; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i day"));
    $days[] = [
        'label' => $range === 7 ? $arDays[date('D', strtotime($d))] : date('d/m', strtotime($d)),
        'full'  => date('Y/m/d', strtotime($d)),
        'total' => (float)($rows[$d]['t'] ?? 0),
        'count' => (int)($rows[$d]['c'] ?? 0),
        'today' => $i === 0,
    ];
}
// "nice" axis maximum
$peak = max(array_column($days, 'total')) ?: 100;
$mag = 10 ** floor(log10($peak));
$axisMax = ceil($peak / $mag) * $mag;
$statuses = order_statuses();
$statusColors = ['new' => '#2c4f8f', 'processing' => '#c99a2e', 'shipped' => '#7a5aa8', 'delivered' => '#2f6b3b', 'cancelled' => '#d4471b'];

$hour = (int)date('G');
$greet = $hour < 12 ? 'صباح الخير' : 'مساء الخير';
$pageTitle = $greet . '، ' . current_admin()['name'];
$crumb = 'نظرة عامة على أداء المتجر · ' . date('Y/m/d');
$active = 'dashboard';
require __DIR__ . '/partials/header.php';

$kpi = function (string $label, string $icon, string $value, ?int $d, string $foot, bool $hot = false, ?string $href = null) {
    $tag = $href ? 'a href="' . e($href) . '"' : 'div';
    $close = $href ? 'a' : 'div';
    $deltaHtml = $d === null ? '' : '<span class="delta ' . ($d >= 0 ? 'up' : 'down') . '"><span class="ltr">' . ($d >= 0 ? '+' : '') . $d . '%</span></span>';
    echo "<$tag class=\"kpi\"><div class=\"kpi-top\"><span>" . e($label) . '</span><span class="kpi-icon' . ($hot ? ' hot' : '') . '">' . icon($icon, 18) . '</span></div>'
        . '<div class="kpi-value">' . $value . '</div><div class="kpi-foot">' . $deltaHtml . ' ' . e($foot) . "</div></$close>";
};
?>
<div class="toolbar">
    <div class="tabs" role="tablist" aria-label="الفترة">
        <?php foreach ([7 => 'آخر 7 أيام', 14 => 'آخر 14 يوماً', 30 => 'آخر 30 يوماً'] as $d => $l): ?>
            <a href="?days=<?= $d ?>" class="<?= $range === $d ? 'active' : '' ?>"><?= $l ?></a>
        <?php endforeach; ?>
    </div>
    <div style="display:flex;gap:8px">
        <a href="<?= url('admin/orders.php?status=new') ?>" class="btn"><?= icon('receipt', 16) ?> الطلبات الجديدة</a>
        <a href="<?= url('admin/product-form.php') ?>" class="btn btn-dark"><?= icon('plus', 16) ?> منتج جديد</a>
    </div>
</div>

<div class="kpis">
    <?php
    $kpi('المبيعات', 'cash', money($now['revenue']), $delta($now['revenue'], $prev['revenue']), 'مقارنة بالفترة السابقة');
    $kpi('الطلبات', 'receipt', (string)(int)$now['orders'], $delta($now['orders'], $prev['orders']), 'طلب مكتمل أو جارٍ');
    $kpi('متوسط قيمة الطلب', 'trend', money($now['avg_order']), $delta($now['avg_order'], $prev['avg_order']), 'لكل طلب');
    $kpi('بانتظار التأكيد', 'bell', (string)$newOrdersCount, null, $newOrdersCount ? 'اتصل بالعملاء لتأكيدها' : 'لا يوجد طلبات معلّقة', $newOrdersCount > 0, url('admin/orders.php?status=new'));
    ?>
</div>

<div class="grid-2">
    <section class="card">
        <div class="card-head">
            <div><h3>المبيعات اليومية</h3><p>إجمالي قيمة الطلبات غير الملغاة</p></div>
        </div>
        <div class="chart-legend">
            <div><b><?= money($now['revenue']) ?></b><span>خلال <?= $range ?> يوماً</span></div>
            <div><b><?= (int)$customers ?></b><span>عميل مختلف منذ الإطلاق</span></div>
        </div>
        <div class="chart" role="img" aria-label="مخطط أعمدة للمبيعات اليومية">
            <div class="chart-y">
                <?php for ($i = 4; $i >= 0; $i--): ?><span><?= number_format($axisMax / 4 * $i) ?></span><?php endfor; ?>
            </div>
            <div class="chart-plot">
                <?php foreach ($days as $i => $d): ?>
                    <div class="chart-col <?= $d['today'] ? 'today' : '' ?>">
                        <div class="chart-bar" style="height:<?= max(1, round($d['total'] / $axisMax * 100, 1)) ?>%">
                            <span class="chart-tip"><?= money($d['total']) ?> · <?= $d['count'] ?> طلب</span>
                        </div>
                        <?php if ($range <= 14 || $i % 5 === 0 || $d['today']): ?><span class="chart-x"><?= $d['today'] ? 'اليوم' : e($d['label']) ?></span><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="card">
        <div class="card-head"><div><h3>حالة الطلبات</h3><p><?= array_sum($byStatus) ?> طلب منذ الإطلاق</p></div></div>
        <div class="split-bar" aria-hidden="true">
            <?php foreach ($statuses as $k => $st): if (!empty($byStatus[$k])): ?>
                <span style="width:<?= round($byStatus[$k] / $allOrders * 100, 1) ?>%;background:<?= $statusColors[$k] ?>"></span>
            <?php endif; endforeach; ?>
        </div>
        <ul class="legend-list">
            <?php foreach ($statuses as $k => $st): ?>
                <li><i style="background:<?= $statusColors[$k] ?>"></i><a href="<?= url('admin/orders.php?status=' . $k) ?>"><?= e($st['label']) ?></a><b><?= (int)($byStatus[$k] ?? 0) ?></b></li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>

<div class="grid-2">
    <section class="card flush">
        <div class="card-head"><div><h3>أحدث الطلبات</h3></div><a href="<?= url('admin/orders.php') ?>" class="link">كل الطلبات <?= icon('chev-l', 14) ?></a></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>الطلب</th><th>العميل</th><th>المدينة</th><th>الإجمالي</th><th>الحالة</th></tr></thead>
                <tbody>
                <?php foreach ($latest as $o): ?>
                    <tr class="row-link" data-href="<?= url('admin/order.php?id=' . $o['id']) ?>">
                        <td><a href="<?= url('admin/order.php?id=' . $o['id']) ?>"><b class="ltr"><?= e($o['order_number']) ?></b></a><br><small class="muted"><?= e(date('Y/m/d H:i', strtotime($o['created_at']))) ?></small></td>
                        <td><?= e($o['customer_name']) ?></td>
                        <td><?= e($o['city']) ?></td>
                        <td class="num"><b><?= money($o['total']) ?></b></td>
                        <td><span class="status st-<?= e($o['status']) ?>"><?= e($statuses[$o['status']]['label']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$latest): ?><tr><td colspan="5" class="empty-row">لا توجد طلبات بعد.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <div class="stack">
        <section class="card">
            <div class="card-head"><h3>الأعلى إيراداً</h3></div>
            <?php if ($top): ?>
                <ul class="mini-list">
                    <?php foreach ($top as $i => $t): ?>
                        <li>
                            <span class="rank"><?= $i + 1 ?></span>
                            <div class="grow">
                                <span style="font-weight:500"><?= e($t['product_name']) ?></span>
                                <div class="meter"><span style="width:<?= round($t['revenue'] / $topMax * 100) ?>%"></span></div>
                            </div>
                            <div style="text-align:end"><b class="num" style="font-size:14px"><?= money($t['revenue']) ?></b><br><small class="muted"><?= (int)$t['qty'] ?> قطعة</small></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?><p class="muted">لا توجد مبيعات بعد.</p><?php endif; ?>
        </section>

        <section class="card">
            <div class="card-head"><h3>مخزون يحتاج انتباهك</h3><a href="<?= url('admin/products.php?stock=low') ?>" class="link">عرض الكل <?= icon('chev-l', 14) ?></a></div>
            <?php if ($lowStock): ?>
                <ul class="mini-list">
                    <?php foreach ($lowStock as $p): ?>
                        <li>
                            <img src="<?= e(product_image($p['image'], 120)) ?>" alt="">
                            <div class="grow"><a href="<?= url('admin/product-form.php?id=' . $p['id']) ?>"><?= e($p['name']) ?></a></div>
                            <span class="pill <?= $p['stock'] == 0 ? 'pill-bad' : 'pill-warn' ?>"><?= $p['stock'] == 0 ? 'نفد' : 'بقي ' . (int)$p['stock'] ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?><p class="muted" style="margin:0">كل المنتجات متوفرة بكميات جيدة.</p><?php endif; ?>
        </section>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
