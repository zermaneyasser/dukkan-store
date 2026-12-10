<?php
require __DIR__ . '/includes/bootstrap.php';

$q        = trim((string)($_GET['q'] ?? ''));
$catSlug  = (string)($_GET['category'] ?? '');
$sort     = (string)($_GET['sort'] ?? 'newest');
$page     = max(1, (int)($_GET['page'] ?? 1));
$min      = ($_GET['min'] ?? '') !== '' ? max(0, (float)$_GET['min']) : null;
$max      = ($_GET['max'] ?? '') !== '' ? max(0, (float)$_GET['max']) : null;
$inStock  = !empty($_GET['in_stock']);
$onSale   = !empty($_GET['sale']);
$wishRaw  = isset($_GET['wishlist']) ? (string)$_GET['wishlist'] : null;
$perPage  = 12; // divisible by 3 and 4 so grid rows stay full

$sorts = [
    'newest'     => ['label' => 'الأحدث',          'sql' => 'p.created_at DESC, p.id DESC'],
    'popular'    => ['label' => 'الأكثر مبيعاً',    'sql' => 'sold DESC, p.id DESC'],
    'rating'     => ['label' => 'الأعلى تقييماً',   'sql' => 'rating IS NULL, rating DESC, reviews_count DESC'],
    'price_asc'  => ['label' => 'السعر: من الأقل',  'sql' => 'p.price ASC'],
    'price_desc' => ['label' => 'السعر: من الأعلى', 'sql' => 'p.price DESC'],
];
if (!isset($sorts[$sort])) $sort = 'newest';

$where  = [];
$params = [];
$category = null;

if ($catSlug !== '') {
    $stmt = db()->prepare("SELECT * FROM categories WHERE slug = ?");
    $stmt->execute([$catSlug]);
    $category = $stmt->fetch() ?: null;
    if ($category) { $where[] = 'p.category_id = ?'; $params[] = $category['id']; }
}
if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    array_push($params, $like, $like);
}
if ($min !== null) { $where[] = 'p.price >= ?'; $params[] = $min; }
if ($max !== null) { $where[] = 'p.price <= ?'; $params[] = $max; }
if ($inStock)      { $where[] = 'p.stock > 0'; }
if ($onSale)       { $where[] = 'p.old_price > p.price'; }
if ($wishRaw !== null) {
    $ids = array_slice(array_filter(array_map('intval', explode(',', $wishRaw))), 0, 100) ?: [0];
    $where[] = 'p.id IN (' . implode(',', $ids) . ')';
}
$extra = $where ? ' AND ' . implode(' AND ', $where) : '';
$base  = product_select() . $extra;

$countStmt = db()->prepare("SELECT COUNT(*) FROM ($base) t");
$countStmt->execute($params);
$total  = (int)$countStmt->fetchColumn();
$pages  = max(1, (int)ceil($total / $perPage));
$page   = min($page, $pages);
$offset = ($page - 1) * $perPage;

$sql = "SELECT t.* FROM (
            SELECT x.*, (SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.product_id = x.id) AS sold
            FROM (" . $base . ") x
        ) t ORDER BY t.stock > 0 DESC, " . str_replace('p.', 't.', $sorts[$sort]['sql']) . "
        LIMIT $perPage OFFSET $offset";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = db()->query("SELECT c.name, c.slug, COUNT(p.id) AS total FROM categories c
                           LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
                           GROUP BY c.id ORDER BY c.id")->fetchAll();
$allCount = array_sum(array_column($categories, 'total'));
$range = db()->query("SELECT FLOOR(MIN(price)) lo, CEIL(MAX(price)) hi FROM products WHERE is_active = 1")->fetch();

/** Keep current filters when building links */
function qs(array $changes): string
{
    $params = array_merge($_GET, $changes);
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
    return url('products.php' . ($params ? '?' . http_build_query($params) : ''));
}

if ($wishRaw !== null)  { $pageTitle = 'المفضلة'; $lead = 'المنتجات التي حفظتها لوقت لاحق.'; }
elseif ($category)      { $pageTitle = $category['name']; $lead = 'تشكيلة مختارة بعناية، أصلية وبضمان الوكيل.'; }
elseif ($q !== '')      { $pageTitle = 'نتائج البحث عن «' . $q . '»'; $lead = ''; }
else                    { $pageTitle = 'كل المنتجات'; $lead = 'هواتف، صوتيات، ساعات ذكية وإكسسوارات أصلية بضمان.'; }
$activeNav = $category ? 'cat-' . $category['slug'] : ($q === '' && $wishRaw === null ? 'all' : '');

$activeFilters = [];
if ($q !== '')       $activeFilters[] = ['بحث: ' . $q, qs(['q' => '', 'page' => ''])];
if ($min !== null)   $activeFilters[] = ['من ' . money($min), qs(['min' => '', 'page' => ''])];
if ($max !== null)   $activeFilters[] = ['حتى ' . money($max), qs(['max' => '', 'page' => ''])];
if ($inStock)        $activeFilters[] = ['المتوفر فقط', qs(['in_stock' => '', 'page' => ''])];
if ($onSale)         $activeFilters[] = ['عليه خصم', qs(['sale' => '', 'page' => ''])];

require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div class="container">
        <nav class="crumbs" aria-label="مسار التنقل"><a href="<?= url() ?>">الرئيسية</a> <?= icon('chev-l', 14) ?> <span><?= e($pageTitle) ?></span></nav>
        <h1><?= e($pageTitle) ?></h1>
        <?php if ($lead): ?><p class="muted" style="margin:0"><?= e($lead) ?></p><?php endif; ?>
    </div>
</div>

<div class="container shop-layout">
    <aside class="filters" data-filters aria-label="الفلاتر">
        <div class="drawer-head" style="padding:0 0 16px" data-filters-head hidden>
            <h3>الفلاتر</h3>
            <button class="icon-btn" type="button" data-filters-toggle aria-label="إغلاق"><?= icon('close', 20) ?></button>
        </div>
        <div class="filter-group">
            <h4>التصنيف</h4>
            <ul class="filter-list">
                <li><a href="<?= qs(['category' => '', 'page' => '']) ?>" class="<?= !$category ? 'active' : '' ?>">الكل <small><?= (int)$allCount ?></small></a></li>
                <?php foreach ($categories as $c): ?>
                    <li><a href="<?= qs(['category' => $c['slug'], 'page' => '']) ?>" class="<?= $category && $category['slug'] === $c['slug'] ? 'active' : '' ?>"><?= e($c['name']) ?> <small><?= (int)$c['total'] ?></small></a></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <form method="get" class="filter-group" style="display:grid;gap:14px">
            <?php foreach (['category' => $category['slug'] ?? '', 'q' => $q, 'sort' => $sort, 'wishlist' => $wishRaw ?? ''] as $k => $v): if ($v !== ''): ?>
                <input type="hidden" name="<?= $k ?>" value="<?= e($v) ?>">
            <?php endif; endforeach; ?>
            <div>
                <h4>السعر (<?= e(config('app.currency')) ?>)</h4>
                <div class="price-inputs">
                    <input type="number" name="min" min="0" step="1" inputmode="numeric" value="<?= $min !== null ? e((string)(int)$min) : '' ?>" placeholder="من <?= (int)$range['lo'] ?>" aria-label="أقل سعر">
                    <input type="number" name="max" min="0" step="1" inputmode="numeric" value="<?= $max !== null ? e((string)(int)$max) : '' ?>" placeholder="إلى <?= (int)$range['hi'] ?>" aria-label="أعلى سعر">
                </div>
            </div>
            <label class="check"><input type="checkbox" name="in_stock" value="1" <?= $inStock ? 'checked' : '' ?>> المتوفر فقط</label>
            <label class="check"><input type="checkbox" name="sale" value="1" <?= $onSale ? 'checked' : '' ?>> عليه خصم</label>
            <button class="btn btn-dark btn-sm" type="submit">تطبيق الفلاتر</button>
        </form>
    </aside>

    <section>
        <div class="shop-toolbar">
            <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
                <button class="btn btn-sm filters-toggle" type="button" data-filters-toggle><?= icon('filter', 16) ?> الفلاتر</button>
                <span class="muted"><?= $total ?> منتج</span>
                <?php if ($activeFilters): ?>
                    <div class="chips">
                        <?php foreach ($activeFilters as [$label, $href]): ?>
                            <a class="chip" href="<?= $href ?>" aria-label="إزالة فلتر <?= e($label) ?>"><?= e($label) ?> <?= icon('close', 12) ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <form method="get">
                <?php foreach ($_GET as $k => $v): if ($k !== 'sort' && $k !== 'page' && is_string($v) && $v !== ''): ?>
                    <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
                <?php endif; endforeach; ?>
                <label for="sort" class="sr-only">ترتيب حسب</label>
                <select name="sort" id="sort" class="sort-select" data-autosubmit>
                    <?php foreach ($sorts as $key => $s): ?>
                        <option value="<?= $key ?>" <?= $key === $sort ? 'selected' : '' ?>>ترتيب: <?= e($s['label']) ?></option>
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
                <?= icon($wishRaw !== null ? 'heart' : 'search', 40) ?>
                <h3><?= $wishRaw !== null ? 'قائمة المفضلة فارغة' : 'لا توجد منتجات مطابقة' ?></h3>
                <p class="muted"><?= $wishRaw !== null ? 'اضغط على رمز القلب في أي منتج لحفظه هنا.' : 'جرّب تغيير الفلاتر أو كلمة البحث.' ?></p>
                <a href="<?= url('products.php') ?>" class="btn btn-dark">تصفح كل المنتجات</a>
            </div>
        <?php endif; ?>

        <?php if ($pages > 1): ?>
            <nav class="pagination" aria-label="الصفحات">
                <?php if ($page > 1): ?><a href="<?= qs(['page' => $page - 1]) ?>" aria-label="السابق"><?= icon('chev-r', 16) ?></a><?php endif; ?>
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <?php if ($i === $page): ?><span class="current" aria-current="page"><?= $i ?></span>
                    <?php else: ?><a href="<?= qs(['page' => $i]) ?>"><?= $i ?></a><?php endif; ?>
                <?php endfor; ?>
                <?php if ($page < $pages): ?><a href="<?= qs(['page' => $page + 1]) ?>" aria-label="التالي"><?= icon('chev-l', 16) ?></a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
