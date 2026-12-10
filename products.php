<?php
require __DIR__ . '/includes/bootstrap.php';

$q        = trim((string)($_GET['q'] ?? ''));
$catSlug  = (string)($_GET['category'] ?? '');
$sort     = (string)($_GET['sort'] ?? 'newest');
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = (int)config('app.per_page');

$sorts = [
    'newest'     => ['label' => 'الأحدث',              'sql' => 'p.created_at DESC, p.id DESC'],
    'price_asc'  => ['label' => 'السعر: من الأقل',      'sql' => 'p.price ASC'],
    'price_desc' => ['label' => 'السعر: من الأعلى',     'sql' => 'p.price DESC'],
    'discount'   => ['label' => 'الأكثر خصماً',         'sql' => '(COALESCE(p.old_price, p.price) - p.price) / COALESCE(p.old_price, p.price) DESC'],
];
if (!isset($sorts[$sort])) $sort = 'newest';

$where  = ['p.is_active = 1'];
$params = [];
$category = null;

if ($catSlug !== '') {
    $stmt = db()->prepare("SELECT * FROM categories WHERE slug = ?");
    $stmt->execute([$catSlug]);
    $category = $stmt->fetch();
    if ($category) {
        $where[] = 'p.category_id = ?';
        $params[] = $category['id'];
    }
}
if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    array_push($params, $like, $like);
}
$whereSql = implode(' AND ', $where);

$countStmt = db()->prepare("SELECT COUNT(*) FROM products p WHERE $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page  = min($page, $pages);
$offset = ($page - 1) * $perPage;

$stmt = db()->prepare("SELECT p.*, c.name AS category_name FROM products p
                       LEFT JOIN categories c ON c.id = p.category_id
                       WHERE $whereSql
                       ORDER BY p.stock > 0 DESC, {$sorts[$sort]['sql']}
                       LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = db()->query("SELECT name, slug, icon FROM categories ORDER BY id")->fetchAll();

/** Keep current filters when building links */
function qs(array $changes): string
{
    $params = array_merge($_GET, $changes);
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
    return url('products.php' . ($params ? '?' . http_build_query($params) : ''));
}

$pageTitle = $category ? $category['name'] : ($q !== '' ? "نتائج البحث عن: $q" : 'كل المنتجات');
$activeNav = $category ? 'cat-' . $category['slug'] : ($q === '' ? 'all' : '');
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div class="container">
        <nav class="breadcrumbs"><a href="<?= url() ?>">الرئيسية</a> / <span><?= e($pageTitle) ?></span></nav>
        <h1><?= e($pageTitle) ?></h1>
        <p class="muted"><?= $total ?> منتج</p>
    </div>
</div>

<div class="container shop-layout">
    <aside class="filters">
        <h3>التصنيفات</h3>
        <ul>
            <li><a href="<?= qs(['category' => '', 'page' => '']) ?>" class="<?= !$category ? 'active' : '' ?>">الكل</a></li>
            <?php foreach ($categories as $c): ?>
                <li><a href="<?= qs(['category' => $c['slug'], 'page' => '']) ?>" class="<?= $category && $category['slug'] === $c['slug'] ? 'active' : '' ?>"><?= e($c['icon'] . ' ' . $c['name']) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </aside>

    <section>
        <div class="toolbar">
            <form method="get" class="toolbar-search">
                <?php if ($category): ?><input type="hidden" name="category" value="<?= e($category['slug']) ?>"><?php endif; ?>
                <input type="hidden" name="sort" value="<?= e($sort) ?>">
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="ابحث داخل المنتجات..." aria-label="بحث">
            </form>
            <form method="get" class="toolbar-sort">
                <?php foreach (['category' => $category['slug'] ?? '', 'q' => $q] as $k => $v): if ($v !== ''): ?>
                    <input type="hidden" name="<?= $k ?>" value="<?= e($v) ?>">
                <?php endif; endforeach; ?>
                <label for="sort">ترتيب:</label>
                <select name="sort" id="sort" onchange="this.form.submit()">
                    <?php foreach ($sorts as $key => $s): ?>
                        <option value="<?= $key ?>" <?= $key === $sort ? 'selected' : '' ?>><?= e($s['label']) ?></option>
                    <?php endforeach; ?>
                </select>
                <noscript><button class="btn btn-sm">تطبيق</button></noscript>
            </form>
        </div>

        <?php if ($products): ?>
            <div class="product-grid product-grid-3">
                <?php foreach ($products as $p) include __DIR__ . '/includes/product-card.php'; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">🔍</div>
                <h3>لا توجد منتجات مطابقة</h3>
                <p>جرّب كلمة بحث أخرى أو تصفح كل المنتجات.</p>
                <a href="<?= url('products.php') ?>" class="btn btn-primary">كل المنتجات</a>
            </div>
        <?php endif; ?>

        <?php if ($pages > 1): ?>
            <nav class="pagination" aria-label="الصفحات">
                <?php if ($page > 1): ?><a href="<?= qs(['page' => $page - 1]) ?>">→ السابق</a><?php endif; ?>
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <a href="<?= qs(['page' => $i]) ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
                <?php if ($page < $pages): ?><a href="<?= qs(['page' => $page + 1]) ?>">التالي ←</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
