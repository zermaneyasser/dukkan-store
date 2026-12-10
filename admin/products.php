<?php
require __DIR__ . '/partials/auth.php';

/* ---------- Actions (POST only, CSRF protected) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $s = db()->prepare("SELECT image FROM products WHERE id = ?");
        $s->execute([$id]);
        $img = $s->fetchColumn();
        db()->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
        if ($img && str_starts_with($img, 'up-')) @unlink(__DIR__ . '/../uploads/' . basename($img));
        flash('success', 'تم حذف المنتج.');
    } elseif ($action === 'toggle') {
        db()->prepare("UPDATE products SET is_active = 1 - is_active WHERE id = ?")->execute([$id]);
        flash('success', 'تم تحديث حالة المنتج.');
    }
    redirect('admin/products.php' . (!empty($_POST['back']) ? '?' . $_POST['back'] : ''));
}

/* ---------- Filters ---------- */
$q   = trim((string)($_GET['q'] ?? ''));
$cat = (int)($_GET['category'] ?? 0);
$stockFilter = (string)($_GET['stock'] ?? '');
$where = ['1=1'];
$params = [];
if ($q !== '')   { $where[] = 'p.name LIKE ?'; $params[] = '%' . addcslashes($q, '%_\\') . '%'; }
if ($cat)        { $where[] = 'p.category_id = ?'; $params[] = $cat; }
if ($stockFilter === 'low') $where[] = 'p.stock <= 5';

$stmt = db()->prepare("SELECT p.*, c.name AS category_name FROM products p
                       LEFT JOIN categories c ON c.id = p.category_id
                       WHERE " . implode(' AND ', $where) . " ORDER BY p.created_at DESC, p.id DESC");
$stmt->execute($params);
$products = $stmt->fetchAll();
$categories = db()->query("SELECT id, name FROM categories ORDER BY name")->fetchAll();
$back = http_build_query(array_filter(['q' => $q, 'category' => $cat ?: '', 'stock' => $stockFilter]));

$pageTitle = 'المنتجات';
$crumb = count($products) . ' منتج في الكتالوج';
$active = 'products';
require __DIR__ . '/partials/header.php';
?>
<div class="toolbar">
    <form method="get" role="search">
        <div class="search-input"><?= icon('search', 16) ?><input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="ابحث باسم المنتج" aria-label="بحث"></div>
        <select class="select" name="category" data-autosubmit aria-label="التصنيف">
            <option value="">كل التصنيفات</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="select" name="stock" data-autosubmit aria-label="المخزون">
            <option value="">كل المخزون</option>
            <option value="low" <?= $stockFilter === 'low' ? 'selected' : '' ?>>مخزون منخفض (5 أو أقل)</option>
        </select>
        <noscript><button class="btn">تصفية</button></noscript>
    </form>
    <a href="<?= url('admin/product-form.php') ?>" class="btn btn-dark"><?= icon('plus', 16) ?> إضافة منتج</a>
</div>

<div class="card flush">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>المنتج</th><th>التصنيف</th><th>السعر</th><th>المخزون</th><th>ظاهر</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td>
                        <div class="prod-cell">
                            <img src="<?= e(product_image($p['image'], 120)) ?>" alt="">
                            <div>
                                <a href="<?= url('admin/product-form.php?id=' . $p['id']) ?>"><b><?= e($p['name']) ?></b></a>
                                <?php if ($p['is_featured']): ?><span class="pill pill-dark" style="margin-top:4px"><?= icon('star', 12) ?> مميز</span><?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td><?= e($p['category_name'] ?? '—') ?></td>
                    <td class="num"><b><?= money($p['price']) ?></b><?php if ($p['old_price']): ?><br><del class="muted small"><?= money($p['old_price']) ?></del><?php endif; ?></td>
                    <td><span class="pill <?= $p['stock'] == 0 ? 'pill-bad' : ($p['stock'] <= 5 ? 'pill-warn' : 'pill-ok') ?>"><?= $p['stock'] == 0 ? 'نفد' : (int)$p['stock'] . ' قطعة' ?></span></td>
                    <td>
                        <form method="post" class="inline">
                            <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
                            <button class="switch <?= $p['is_active'] ? 'on' : '' ?>" aria-label="<?= $p['is_active'] ? 'ظاهر في المتجر، اضغط للإخفاء' : 'مخفي، اضغط للإظهار' ?>" title="<?= $p['is_active'] ? 'ظاهر في المتجر' : 'مخفي' ?>"><span></span></button>
                        </form>
                    </td>
                    <td class="actions">
                        <a href="<?= url('product.php?slug=' . urlencode($p['slug'])) ?>" target="_blank" class="btn btn-sm btn-icon" aria-label="عرض في المتجر" title="عرض في المتجر"><?= icon('eye', 16) ?></a>
                        <a href="<?= url('admin/product-form.php?id=' . $p['id']) ?>" class="btn btn-sm btn-icon" aria-label="تعديل" title="تعديل"><?= icon('edit', 16) ?></a>
                        <form method="post" class="inline" data-confirm="سيتم حذف «<?= e($p['name']) ?>» نهائياً. الطلبات السابقة تبقى محفوظة.">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <button class="btn btn-sm btn-icon btn-danger" aria-label="حذف" title="حذف"><?= icon('trash', 16) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$products): ?><tr><td colspan="6" class="empty-row">لا توجد منتجات مطابقة.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
