<?php
require __DIR__ . '/partials/auth.php';

$statuses = order_statuses();
$status = (string)($_GET['status'] ?? '');
$q = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$where = ['1=1'];
$params = [];
if (isset($statuses[$status])) { $where[] = 'status = ?'; $params[] = $status; }
if ($q !== '') {
    $where[] = '(order_number LIKE ? OR customer_name LIKE ? OR phone LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    array_push($params, $like, $like, $like);
}
$whereSql = implode(' AND ', $where);

$c = db()->prepare("SELECT COUNT(*) FROM orders WHERE $whereSql");
$c->execute($params);
$total = (int)$c->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);

$s = db()->prepare("SELECT o.*, (SELECT SUM(quantity) FROM order_items WHERE order_id = o.id) AS items
                    FROM orders o WHERE $whereSql ORDER BY created_at DESC LIMIT $perPage OFFSET " . (($page - 1) * $perPage));
$s->execute($params);
$orders = $s->fetchAll();

$counts = db()->query("SELECT status, COUNT(*) FROM orders GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);

$pageTitle = 'الطلبات';
$active = 'orders';
require __DIR__ . '/partials/header.php';
?>
<div class="tabs">
    <a href="?" class="<?= $status === '' ? 'active' : '' ?>">الكل <span><?= array_sum($counts) ?></span></a>
    <?php foreach ($statuses as $key => $st): ?>
        <a href="?status=<?= $key ?>" class="<?= $status === $key ? 'active' : '' ?>"><?= $st['label'] ?> <span><?= (int)($counts[$key] ?? 0) ?></span></a>
    <?php endforeach; ?>
</div>

<div class="page-actions">
    <form method="get" class="filter-bar">
        <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="رقم الطلب، اسم العميل أو الهاتف...">
        <button class="btn">بحث</button>
    </form>
</div>

<div class="card no-pad">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>رقم الطلب</th><th>العميل</th><th>المدينة</th><th>القطع</th><th>الإجمالي</th><th>الحالة</th><th>التاريخ</th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <tr class="row-link" onclick="location='<?= url('admin/order.php?id=' . $o['id']) ?>'">
                    <td><a href="<?= url('admin/order.php?id=' . $o['id']) ?>" dir="ltr"><strong><?= e($o['order_number']) ?></strong></a></td>
                    <td><?= e($o['customer_name']) ?><br><small class="muted" dir="ltr"><?= e($o['phone']) ?></small></td>
                    <td><?= e($o['city']) ?></td>
                    <td><?= (int)$o['items'] ?></td>
                    <td><strong><?= money($o['total']) ?></strong></td>
                    <td><span class="badge <?= $statuses[$o['status']]['class'] ?>"><?= $statuses[$o['status']]['label'] ?></span></td>
                    <td class="muted small"><?= e(date('Y/m/d H:i', strtotime($o['created_at']))) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$orders): ?><tr><td colspan="7" class="center muted" style="padding:40px">لا توجد طلبات.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($pages > 1): ?>
    <nav class="pagination">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <a href="?<?= e(http_build_query(array_filter(['status' => $status, 'q' => $q, 'page' => $i]))) ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
