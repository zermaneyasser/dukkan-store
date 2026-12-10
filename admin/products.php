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
$active = 'products';
require __DIR__ . '/partials/header.php';
?>
<div class="page-actions">
    <form method="get" class="filter-bar">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="ابحث باسم المنتج...">
        <select name="category" onchange="this.form.submit()">
            <option value="">كل التصنيفات</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="stock" onchange="this.form.submit()">
            <option value="">كل المخزون</option>
            <option value="low" <?= $stockFilter === 'low' ? 'selected' : '' ?>>مخزون منخفض (≤ 5)</option>
        </select>
        <button class="btn">تصفية</button>
    </form>
    <a href="<?= url('admin/product-form.php') ?>" class="btn btn-primary">+ إضافة منتج</a>
</div>

<div class="card no-pad">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>المنتج</th><th>التصنيف</th><th>السعر</th><th>المخزون</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td>
                        <div class="prod-cell">
                            <img src="<?= e(product_image($p['image'])) ?>" alt="" width="48" height="48">
                            <div>
                                <a href="<?= url('admin/product-form.php?id=' . $p['id']) ?>"><strong><?= e($p['name']) ?></strong></a>
                                <?php if ($p['is_featured']): ?><span class="badge badge-purple">⭐ مميز</span><?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td><?= e($p['category_name'] ?? '—') ?></td>
                    <td><strong><?= money($p['price']) ?></strong><?php if ($p['old_price']): ?><br><del class="muted small"><?= money($p['old_price']) ?></del><?php endif; ?></td>
                    <td><span class="badge <?= $p['stock'] == 0 ? 'badge-red' : ($p['stock'] <= 5 ? 'badge-amber' : 'badge-green') ?>"><?= (int)$p['stock'] ?></span></td>
                    <td>
                        <form method="post" class="inline">
                            <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
                            <button class="switch <?= $p['is_active'] ? 'on' : '' ?>" title="<?= $p['is_active'] ? 'ظاهر في المتجر — اضغط للإخفاء' : 'مخفي — اضغط للإظهار' ?>"><span></span></button>
                        </form>
                    </td>
                    <td class="actions">
                        <a href="<?= url('product.php?slug=' . urlencode($p['slug'])) ?>" target="_blank" class="btn btn-sm" title="عرض في المتجر">👁</a>
                        <a href="<?= url('admin/product-form.php?id=' . $p['id']) ?>" class="btn btn-sm">تعديل</a>
                        <form method="post" class="inline" data-confirm="هل أنت متأكد من حذف «<?= e($p['name']) ?>»؟">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <button class="btn btn-sm btn-danger">حذف</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$products): ?><tr><td colspan="6" class="center muted" style="padding:40px">لا توجد منتجات مطابقة.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
