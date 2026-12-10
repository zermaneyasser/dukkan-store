<?php
require __DIR__ . '/partials/auth.php';

$iconChoices = ['phone', 'audio', 'watch', 'plug', 'box', 'tag', 'home', 'bag', 'star', 'heart', 'truck', 'image'];
$edit = null;
$errors = [];
$form = ['name' => '', 'icon' => 'box', 'image' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'delete') {
        db()->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]); // products stay (category set to NULL)
        flash('success', 'تم حذف التصنيف.');
        redirect('admin/categories.php');
    }

    $form = [
        'name'  => trim((string)($_POST['name'] ?? '')),
        'icon'  => (string)($_POST['icon'] ?? 'box'),
        'image' => trim((string)($_POST['image'] ?? '')),
    ];
    if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 100) $errors['name'] = 'اسم التصنيف مطلوب (2-100 حرف).';
    if (!in_array($form['icon'], $iconChoices, true)) $form['icon'] = 'box';
    if ($form['image'] !== '' && (strlen($form['image']) > 255 || !filter_var($form['image'], FILTER_VALIDATE_URL) || !str_starts_with(strtolower($form['image']), 'https://'))) {
        $errors['image'] = 'رابط الصورة يجب أن يبدأ بـ https://';
    }

    if (!$errors) {
        $slug = slugify($form['name']);
        $s = db()->prepare("SELECT COUNT(*) FROM categories WHERE slug = ? AND id <> ?");
        $s->execute([$slug, $id]);
        if ($s->fetchColumn()) $slug .= '-' . bin2hex(random_bytes(2));

        if ($id) {
            db()->prepare("UPDATE categories SET name = ?, slug = ?, icon = ?, image = ? WHERE id = ?")
                ->execute([$form['name'], $slug, $form['icon'], $form['image'] ?: null, $id]);
            flash('success', 'تم تحديث التصنيف.');
        } else {
            db()->prepare("INSERT INTO categories (name, slug, icon, image) VALUES (?, ?, ?, ?)")
                ->execute([$form['name'], $slug, $form['icon'], $form['image'] ?: null]);
            flash('success', 'تمت إضافة التصنيف.');
        }
        redirect('admin/categories.php');
    }
    if ($id) $edit = ['id' => $id] + $form;
} elseif (!empty($_GET['edit'])) {
    $s = db()->prepare("SELECT * FROM categories WHERE id = ?");
    $s->execute([(int)$_GET['edit']]);
    $edit = $s->fetch() ?: null;
    if ($edit) $form = ['name' => $edit['name'], 'icon' => (string)$edit['icon'], 'image' => (string)$edit['image']];
}

$categories = db()->query("SELECT c.*, COUNT(p.id) AS products FROM categories c
                           LEFT JOIN products p ON p.category_id = c.id GROUP BY c.id ORDER BY c.id")->fetchAll();

$pageTitle = 'التصنيفات';
$crumb = 'تنظيم المنتجات في أقسام تظهر في المتجر';
$active = 'categories';
require __DIR__ . '/partials/header.php';
?>
<div class="grid-2-rev">
    <div class="card flush">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>التصنيف</th><th>الرابط</th><th>المنتجات</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($categories as $c): ?>
                    <tr>
                        <td><div class="prod-cell" style="min-width:160px">
                            <span class="cat-thumb"><?php if ($c['image']): ?><img src="<?= e(product_image($c['image'], 120)) ?>" alt=""><?php else: ?><?= icon($c['icon'] ?: 'box', 18) ?><?php endif; ?></span>
                            <b><?= e($c['name']) ?></b></div></td>
                        <td class="muted small ltr"><?= e($c['slug']) ?></td>
                        <td class="num"><?= (int)$c['products'] ?></td>
                        <td class="actions">
                            <a class="btn btn-sm btn-icon" href="?edit=<?= $c['id'] ?>" aria-label="تعديل" title="تعديل"><?= icon('edit', 16) ?></a>
                            <form method="post" class="inline" data-confirm="حذف التصنيف «<?= e($c['name']) ?>»؟ ستبقى منتجاته لكن بدون تصنيف.">
                                <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $c['id'] ?>">
                                <button class="btn btn-sm btn-icon btn-danger" aria-label="حذف" title="حذف"><?= icon('trash', 16) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$categories): ?><tr><td colspan="4" class="empty-row">لا توجد تصنيفات بعد.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <form method="post" class="card form-stack" novalidate>
        <div class="card-head" style="margin:0"><h3><?= $edit ? 'تعديل التصنيف' : 'تصنيف جديد' ?></h3></div>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <label class="fld<?= isset($errors['name']) ? ' has-error' : '' ?>"><span>الاسم</span>
            <input class="input" name="name" value="<?= e($form['name']) ?>" required maxlength="100">
            <?php if (isset($errors['name'])): ?><span class="err"><?= e($errors['name']) ?></span><?php endif; ?></label>
        <fieldset class="fld" style="border:0;padding:0;margin:0">
            <legend style="font-size:14px;font-weight:500;margin-bottom:6px">الأيقونة</legend>
            <div class="icon-picker">
                <?php foreach ($iconChoices as $ic): ?>
                    <label><input type="radio" name="icon" value="<?= $ic ?>" <?= $form['icon'] === $ic ? 'checked' : '' ?> aria-label="<?= $ic ?>"><span><?= icon($ic, 20) ?></span></label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <label class="fld<?= isset($errors['image']) ? ' has-error' : '' ?>"><span>صورة الغلاف (رابط)</span>
            <input class="input" name="image" dir="ltr" value="<?= e($form['image']) ?>" placeholder="https://…">
            <small>تظهر في قسم التصنيفات بالصفحة الرئيسية.</small>
            <?php if (isset($errors['image'])): ?><span class="err"><?= e($errors['image']) ?></span><?php endif; ?></label>
        <button class="btn btn-dark btn-block"><?= $edit ? 'حفظ التعديلات' : 'إضافة التصنيف' ?></button>
        <?php if ($edit): ?><a href="<?= url('admin/categories.php') ?>" class="btn btn-block">إلغاء</a><?php endif; ?>
    </form>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
