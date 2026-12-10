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
$crumb = 'إدارة طلبات العملاء وتحديث حالتها';
$active = 'orders';
require __DIR__ . '/partials/header.php';
?>
<div class="toolbar">
    <nav class="tabs" aria-label="تصفية حسب الحالة">
        <a href="?<?= e(http_build_query(array_filter(['q' => $q]))) ?>" class="<?= $status === '' ? 'active' : '' ?>">الكل <span><?= array_sum($counts) ?></span></a>
        <?php foreach ($statuses as $key => $st): ?>
            <a href="?<?= e(http_build_query(array_filter(['status' => $key, 'q' => $q]))) ?>" class="<?= $status === $key ? 'active' : '' ?>"><?= e($st['label']) ?> <span><?= (int)($counts[$key] ?? 0) ?></span></a>
        <?php endforeach; ?>
    </nav>
    <form method="get" role="search">
        <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
        <div class="search-input"><?= icon('search', 16) ?><input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="رقم الطلب، الاسم أو الجوال" aria-label="بحث في الطلبات"></div>
    </form>
</div>

<div class="card flush">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>الطلب</th><th>العميل</th><th>المدينة</th><th>القطع</th><th>الإجمالي</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): $href = url('admin/order.php?id=' . $o['id']); ?>
                <tr class="row-link" data-href="<?= $href ?>">
                    <td><a href="<?= $href ?>"><b class="ltr"><?= e($o['order_number']) ?></b></a><br><small class="muted"><?= e(date('Y/m/d H:i', strtotime($o['created_at']))) ?></small></td>
                    <td><?= e($o['customer_name']) ?><br><small class="muted ltr"><?= e($o['phone']) ?></small></td>
                    <td><?= e($o['city']) ?></td>
                    <td class="num"><?= (int)$o['items'] ?></td>
                    <td class="num"><b><?= money($o['total']) ?></b></td>
                    <td><span class="status st-<?= e($o['status']) ?>"><?= e($statuses[$o['status']]['label']) ?></span></td>
                    <td class="actions">
                        <a class="btn btn-sm btn-icon" href="<?= url('admin/invoice.php?id=' . $o['id']) ?>" target="_blank" aria-label="الفاتورة" title="الفاتورة"><?= icon('print', 16) ?></a>
                        <a class="btn btn-sm btn-icon btn-wa" href="https://wa.me/<?= e(preg_replace('/\D/', '', $o['phone'])) ?>" target="_blank" rel="noopener" aria-label="واتساب" title="واتساب"><?= icon('whatsapp', 16) ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$orders): ?><tr><td colspan="7" class="empty-row">لا توجد طلبات مطابقة.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($pages > 1): ?>
    <nav class="pagination" aria-label="الصفحات">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <?php if ($i === $page): ?><span class="current"><?= $i ?></span>
            <?php else: ?><a href="?<?= e(http_build_query(array_filter(['status' => $status, 'q' => $q, 'page' => $i]))) ?>"><?= $i ?></a><?php endif; ?>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
