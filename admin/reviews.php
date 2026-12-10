<?php
require __DIR__ . '/partials/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'toggle') {
        db()->prepare("UPDATE reviews SET is_approved = 1 - is_approved WHERE id = ?")->execute([$id]);
        flash('success', 'تم تحديث حالة التقييم.');
    } elseif ($action === 'delete') {
        db()->prepare("DELETE FROM reviews WHERE id = ?")->execute([$id]);
        flash('success', 'تم حذف التقييم.');
    }
    redirect('admin/reviews.php' . (!empty($_POST['back']) ? '?' . $_POST['back'] : ''));
}

$filter = (string)($_GET['f'] ?? '');
$where = match ($filter) {
    'hidden' => 'WHERE r.is_approved = 0',
    'low'    => 'WHERE r.rating <= 3',
    default  => '',
};
$reviews = db()->query("SELECT r.*, p.name AS product_name, p.slug, p.image FROM reviews r
                        JOIN products p ON p.id = r.product_id $where ORDER BY r.created_at DESC LIMIT 200")->fetchAll();
$stats = db()->query("SELECT COUNT(*) total, ROUND(AVG(rating), 1) avg, SUM(is_approved = 0) hidden, SUM(rating <= 3) low FROM reviews")->fetch();
$back = http_build_query(array_filter(['f' => $filter]));

$pageTitle = 'التقييمات';
$crumb = 'آراء العملاء المنشورة في صفحات المنتجات';
$active = 'reviews';
require __DIR__ . '/partials/header.php';
?>
<div class="kpis">
    <div class="kpi"><div class="kpi-top"><span>متوسط التقييم</span><span class="kpi-icon"><?= icon('star', 18) ?></span></div><div class="kpi-value"><?= e((string)($stats['avg'] ?? '–')) ?> <small class="muted" style="font-size:15px">/ 5</small></div><div class="kpi-foot"><?= stars((float)$stats['avg'], 13) ?></div></div>
    <div class="kpi"><div class="kpi-top"><span>عدد التقييمات</span><span class="kpi-icon"><?= icon('users', 18) ?></span></div><div class="kpi-value"><?= (int)$stats['total'] ?></div><div class="kpi-foot">منذ إطلاق المتجر</div></div>
    <div class="kpi"><div class="kpi-top"><span>تقييمات 3 نجوم أو أقل</span><span class="kpi-icon hot"><?= icon('trend-down', 18) ?></span></div><div class="kpi-value"><?= (int)$stats['low'] ?></div><div class="kpi-foot">تستحق المتابعة مع العميل</div></div>
    <div class="kpi"><div class="kpi-top"><span>مخفية</span><span class="kpi-icon"><?= icon('eye', 18) ?></span></div><div class="kpi-value"><?= (int)$stats['hidden'] ?></div><div class="kpi-foot">لا تظهر في المتجر</div></div>
</div>

<nav class="tabs" aria-label="تصفية التقييمات">
    <a href="?" class="<?= $filter === '' ? 'active' : '' ?>">الكل</a>
    <a href="?f=low" class="<?= $filter === 'low' ? 'active' : '' ?>">منخفضة</a>
    <a href="?f=hidden" class="<?= $filter === 'hidden' ? 'active' : '' ?>">مخفية</a>
</nav>

<div class="card flush">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>المنتج</th><th>العميل</th><th>التقييم</th><th style="width:40%">التعليق</th><th>ظاهر</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($reviews as $r): ?>
                <tr>
                    <td><div class="prod-cell" style="min-width:180px"><img src="<?= e(product_image($r['image'], 120)) ?>" alt=""><a href="<?= url('product.php?slug=' . urlencode($r['slug'])) ?>#reviews" target="_blank"><b><?= e($r['product_name']) ?></b></a></div></td>
                    <td><?= e($r['name']) ?><br><small class="muted"><?= e(date('Y/m/d', strtotime($r['created_at']))) ?></small></td>
                    <td><?= stars((float)$r['rating'], 13) ?></td>
                    <td><?= e(mb_strimwidth($r['comment'], 0, 160, '…')) ?></td>
                    <td>
                        <form method="post" class="inline">
                            <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
                            <button class="switch <?= $r['is_approved'] ? 'on' : '' ?>" aria-label="<?= $r['is_approved'] ? 'ظاهر، اضغط للإخفاء' : 'مخفي، اضغط للإظهار' ?>"><span></span></button>
                        </form>
                    </td>
                    <td class="actions">
                        <form method="post" class="inline" data-confirm="حذف تقييم «<?= e($r['name']) ?>» نهائياً؟">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
                            <button class="btn btn-sm btn-icon btn-danger" aria-label="حذف" title="حذف"><?= icon('trash', 16) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$reviews): ?><tr><td colspan="6" class="empty-row">لا توجد تقييمات هنا.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
