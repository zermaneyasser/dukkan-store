<?php
require __DIR__ . '/partials/auth.php';

$edit = null;
$errors = [];
$form = ['name' => '', 'icon' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'delete') {
        db()->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]); // products keep existing (category set to NULL)
        flash('success', 'تم حذف التصنيف.');
        redirect('admin/categories.php');
    }

    $form = ['name' => trim((string)($_POST['name'] ?? '')), 'icon' => trim((string)($_POST['icon'] ?? ''))];
    if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 100) $errors['name'] = 'اسم التصنيف مطلوب (2-100 حرف).';
    if (mb_strlen($form['icon']) > 4) $errors['icon'] = 'الأيقونة: رمز تعبيري واحد فقط.';

    if (!$errors) {
        $slug = slugify($form['name']);
        $s = db()->prepare("SELECT COUNT(*) FROM categories WHERE slug = ? AND id <> ?");
        $s->execute([$slug, $id]);
        if ($s->fetchColumn()) $slug .= '-' . bin2hex(random_bytes(2));

        if ($id) {
            db()->prepare("UPDATE categories SET name = ?, slug = ?, icon = ? WHERE id = ?")->execute([$form['name'], $slug, $form['icon'] ?: null, $id]);
            flash('success', 'تم تحديث التصنيف.');
        } else {
            db()->prepare("INSERT INTO categories (name, slug, icon) VALUES (?, ?, ?)")->execute([$form['name'], $slug, $form['icon'] ?: null]);
            flash('success', 'تمت إضافة التصنيف.');
        }
        redirect('admin/categories.php');
    }
    if ($id) $edit = ['id' => $id] + $form;
} elseif (!empty($_GET['edit'])) {
    $s = db()->prepare("SELECT * FROM categories WHERE id = ?");
    $s->execute([(int)$_GET['edit']]);
    $edit = $s->fetch() ?: null;
    if ($edit) $form = ['name' => $edit['name'], 'icon' => (string)$edit['icon']];
}

$categories = db()->query("SELECT c.*, COUNT(p.id) AS products FROM categories c
                           LEFT JOIN products p ON p.category_id = c.id GROUP BY c.id ORDER BY c.id")->fetchAll();

$pageTitle = 'التصنيفات';
$active = 'categories';
require __DIR__ . '/partials/header.php';
?>
<div class="admin-grid admin-grid-rev">
    <div class="card no-pad">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>التصنيف</th><th>الرابط</th><th>عدد المنتجات</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($categories as $c): ?>
                    <tr>
                        <td><span class="cat-emoji"><?= e($c['icon'] ?: '📁') ?></span> <strong><?= e($c['name']) ?></strong></td>
                        <td dir="ltr" class="muted small"><?= e($c['slug']) ?></td>
                        <td><?= (int)$c['products'] ?></td>
                        <td class="actions">
                            <a class="btn btn-sm" href="?edit=<?= $c['id'] ?>">تعديل</a>
                            <form method="post" class="inline" data-confirm="حذف التصنيف «<?= e($c['name']) ?>»؟ ستبقى منتجاته لكن بدون تصنيف.">
                                <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $c['id'] ?>">
                                <button class="btn btn-sm btn-danger">حذف</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <form method="post" class="card form">
        <h3><?= $edit ? 'تعديل التصنيف' : 'إضافة تصنيف جديد' ?></h3>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <label class="field <?= isset($errors['name']) ? 'has-error' : '' ?>"><span>الاسم *</span>
            <input name="name" value="<?= e($form['name']) ?>" required maxlength="100">
            <?php if (isset($errors['name'])): ?><span class="field-error"><?= e($errors['name']) ?></span><?php endif; ?></label>
        <label class="field <?= isset($errors['icon']) ? 'has-error' : '' ?>"><span>أيقونة (رمز تعبيري)</span>
            <input name="icon" value="<?= e($form['icon']) ?>" placeholder="مثال: 📱" maxlength="4">
            <?php if (isset($errors['icon'])): ?><span class="field-error"><?= e($errors['icon']) ?></span><?php endif; ?></label>
        <button class="btn btn-primary btn-block"><?= $edit ? 'حفظ' : 'إضافة' ?></button>
        <?php if ($edit): ?><a href="<?= url('admin/categories.php') ?>" class="btn btn-block">إلغاء</a><?php endif; ?>
    </form>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
