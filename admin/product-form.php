<?php
require __DIR__ . '/partials/auth.php';

$id = (int)($_GET['id'] ?? 0);
$product = ['name' => '', 'slug' => '', 'category_id' => '', 'description' => '', 'price' => '', 'old_price' => '',
            'stock' => 0, 'image' => null, 'is_featured' => 0, 'is_active' => 1];

if ($id) {
    $s = db()->prepare("SELECT * FROM products WHERE id = ?");
    $s->execute([$id]);
    $product = $s->fetch() ?: redirect('admin/products.php');
}
$categories = db()->query("SELECT id, name FROM categories ORDER BY name")->fetchAll();
$errors = [];

/** Validate & store an uploaded image. Returns new file name, null if none, or throws. */
function handle_upload(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('فشل رفع الصورة.');
    if ($file['size'] > 2 * 1024 * 1024) throw new RuntimeException('حجم الصورة يجب ألا يتجاوز 2 ميجابايت.');

    // Check the real file content, not the extension the browser sent
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext || !getimagesize($file['tmp_name'])) throw new RuntimeException('الصيغ المسموحة: JPG، PNG، WEBP.');

    $name = 'up-' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../uploads/' . $name)) {
        throw new RuntimeException('تعذر حفظ الصورة على الخادم.');
    }
    return $name;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $in = [
        'name'        => trim((string)($_POST['name'] ?? '')),
        'slug'        => trim((string)($_POST['slug'] ?? '')),
        'category_id' => (int)($_POST['category_id'] ?? 0) ?: null,
        'description' => trim((string)($_POST['description'] ?? '')),
        'price'       => (string)($_POST['price'] ?? ''),
        'old_price'   => (string)($_POST['old_price'] ?? ''),
        'stock'       => (string)($_POST['stock'] ?? ''),
        'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
        'is_active'   => isset($_POST['is_active']) ? 1 : 0,
    ];
    $product = array_merge($product, $in);

    if (mb_strlen($in['name']) < 2 || mb_strlen($in['name']) > 200) $errors['name'] = 'اسم المنتج مطلوب (2-200 حرف).';
    if (!is_numeric($in['price']) || $in['price'] <= 0)                $errors['price'] = 'أدخل سعراً صحيحاً أكبر من صفر.';
    if ($in['old_price'] !== '' && (!is_numeric($in['old_price']) || $in['old_price'] <= $in['price'])) $errors['old_price'] = 'السعر قبل الخصم يجب أن يكون أكبر من السعر الحالي.';
    if (!ctype_digit($in['stock']))                                    $errors['stock'] = 'أدخل كمية صحيحة (0 أو أكثر).';

    $slug = slugify($in['slug'] !== '' ? $in['slug'] : $in['name']);
    $s = db()->prepare("SELECT COUNT(*) FROM products WHERE slug = ? AND id <> ?");
    $s->execute([$slug, $id]);
    if ($s->fetchColumn()) $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 4);
    $product['slug'] = $slug;

    if (!$errors) {
        try {
            $newImage = handle_upload($_FILES['image'] ?? []);
        } catch (RuntimeException $ex) {
            $errors['image'] = $ex->getMessage();
        }
    }

    if (!$errors) {
        $image = $newImage ?? $product['image'];
        $values = [$in['category_id'], $in['name'], $slug, $in['description'], $in['price'],
                   $in['old_price'] === '' ? null : $in['old_price'], (int)$in['stock'], $image, $in['is_featured'], $in['is_active']];
        if ($id) {
            db()->prepare("UPDATE products SET category_id=?, name=?, slug=?, description=?, price=?, old_price=?, stock=?, image=?, is_featured=?, is_active=? WHERE id=?")
                ->execute([...$values, $id]);
            // remove the old uploaded image when replaced
            if ($newImage && $product['image'] && str_starts_with($product['image'], 'up-')) @unlink(__DIR__ . '/../uploads/' . basename($product['image']));
            flash('success', 'تم حفظ التعديلات.');
        } else {
            db()->prepare("INSERT INTO products (category_id, name, slug, description, price, old_price, stock, image, is_featured, is_active) VALUES (?,?,?,?,?,?,?,?,?,?)")
                ->execute($values);
            flash('success', 'تمت إضافة المنتج بنجاح.');
        }
        redirect('admin/products.php');
    }
}

function err(array $errors, string $k): string { return isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : ''; }
function cls(array $errors, string $k): string { return isset($errors[$k]) ? 'has-error' : ''; }

$pageTitle = $id ? 'تعديل منتج' : 'إضافة منتج';
$active = 'products';
require __DIR__ . '/partials/header.php';
?>
<a href="<?= url('admin/products.php') ?>" class="link-more">→ رجوع للمنتجات</a>

<form method="post" enctype="multipart/form-data" class="product-form" novalidate>
    <?= csrf_field() ?>
    <div class="card form">
        <h3>معلومات المنتج</h3>
        <?php if ($errors): ?><div class="alert alert-error">يرجى تصحيح الأخطاء أدناه.</div><?php endif; ?>
        <label class="field <?= cls($errors, 'name') ?>"><span>اسم المنتج *</span>
            <input name="name" value="<?= e($product['name']) ?>" required maxlength="200"><?= err($errors, 'name') ?></label>
        <label class="field"><span>الرابط المختصر (slug)</span>
            <input name="slug" value="<?= e($product['slug']) ?>" dir="ltr" placeholder="يُنشأ تلقائياً من الاسم"></label>
        <label class="field"><span>الوصف</span>
            <textarea name="description" rows="6"><?= e($product['description']) ?></textarea></label>
        <div class="form-row form-row-3">
            <label class="field <?= cls($errors, 'price') ?>"><span>السعر (<?= e(config('app.currency')) ?>) *</span>
                <input type="number" name="price" value="<?= e($product['price']) ?>" step="0.01" min="0" required><?= err($errors, 'price') ?></label>
            <label class="field <?= cls($errors, 'old_price') ?>"><span>السعر قبل الخصم</span>
                <input type="number" name="old_price" value="<?= e($product['old_price']) ?>" step="0.01" min="0" placeholder="اختياري"><?= err($errors, 'old_price') ?></label>
            <label class="field <?= cls($errors, 'stock') ?>"><span>الكمية في المخزون *</span>
                <input type="number" name="stock" value="<?= e($product['stock']) ?>" min="0" step="1" required><?= err($errors, 'stock') ?></label>
        </div>
    </div>

    <div class="side-col">
        <div class="card form">
            <h3>النشر</h3>
            <label class="check"><input type="checkbox" name="is_active" <?= $product['is_active'] ? 'checked' : '' ?>> ظاهر في المتجر</label>
            <label class="check"><input type="checkbox" name="is_featured" <?= $product['is_featured'] ? 'checked' : '' ?>> منتج مميز (يظهر في الرئيسية)</label>
            <label class="field"><span>التصنيف</span>
                <select name="category_id">
                    <option value="">بدون تصنيف</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= (int)$product['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select></label>
            <button class="btn btn-primary btn-lg btn-block"><?= $id ? 'حفظ التعديلات' : 'إضافة المنتج' ?></button>
        </div>
        <div class="card form">
            <h3>صورة المنتج</h3>
            <img src="<?= e(product_image($product['image'])) ?>" alt="" class="img-preview" id="imgPreview">
            <label class="field <?= cls($errors, 'image') ?>">
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp"
                       onchange="if(this.files[0]) document.getElementById('imgPreview').src = URL.createObjectURL(this.files[0])">
                <small class="muted">JPG / PNG / WEBP — حتى 2 ميجابايت</small><?= err($errors, 'image') ?>
            </label>
        </div>
    </div>
</form>
<?php require __DIR__ . '/partials/footer.php'; ?>
