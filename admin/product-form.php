<?php
require __DIR__ . '/partials/auth.php';

$id = (int)($_GET['id'] ?? 0);
$product = ['name' => '', 'slug' => '', 'category_id' => '', 'description' => '', 'specs' => '', 'price' => '', 'old_price' => '',
            'stock' => 0, 'image' => null, 'gallery' => '', 'is_featured' => 0, 'is_active' => 1];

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

/** Only https image links are accepted for remote images. */
function valid_image_url(string $u): bool
{
    return strlen($u) <= 255 && filter_var($u, FILTER_VALIDATE_URL) && str_starts_with(strtolower($u), 'https://');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $in = [
        'name'        => trim((string)($_POST['name'] ?? '')),
        'slug'        => trim((string)($_POST['slug'] ?? '')),
        'category_id' => (int)($_POST['category_id'] ?? 0) ?: null,
        'description' => trim((string)($_POST['description'] ?? '')),
        'specs'       => trim((string)($_POST['specs'] ?? '')),
        'price'       => (string)($_POST['price'] ?? ''),
        'old_price'   => (string)($_POST['old_price'] ?? ''),
        'stock'       => (string)($_POST['stock'] ?? ''),
        'image_url'   => trim((string)($_POST['image_url'] ?? '')),
        'gallery'     => trim((string)($_POST['gallery'] ?? '')),
        'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
        'is_active'   => isset($_POST['is_active']) ? 1 : 0,
    ];
    $product = array_merge($product, $in);

    if (mb_strlen($in['name']) < 2 || mb_strlen($in['name']) > 200) $errors['name'] = 'اسم المنتج مطلوب (2-200 حرف).';
    if (!is_numeric($in['price']) || $in['price'] <= 0)                $errors['price'] = 'أدخل سعراً صحيحاً أكبر من صفر.';
    if ($in['old_price'] !== '' && (!is_numeric($in['old_price']) || $in['old_price'] <= $in['price'])) $errors['old_price'] = 'السعر قبل الخصم يجب أن يكون أكبر من السعر الحالي.';
    if (!ctype_digit($in['stock']))                                    $errors['stock'] = 'أدخل كمية صحيحة (0 أو أكثر).';
    if (mb_strlen($in['specs']) > 3000)                                $errors['specs'] = 'المواصفات طويلة جداً.';
    if ($in['image_url'] !== '' && !valid_image_url($in['image_url'])) $errors['image'] = 'رابط الصورة يجب أن يبدأ بـ https://';

    $gallery = [];
    foreach (preg_split('/\R/', $in['gallery']) as $line) {
        $line = trim($line);
        if ($line === '') continue;
        if (!valid_image_url($line)) { $errors['gallery'] = 'كل سطر يجب أن يكون رابط صورة يبدأ بـ https://'; break; }
        $gallery[] = $line;
    }
    if (count($gallery) > 6) $errors['gallery'] = 'الحد الأقصى 6 صور إضافية.';

    $slug = slugify($in['slug'] !== '' ? $in['slug'] : $in['name']);
    $s = db()->prepare("SELECT COUNT(*) FROM products WHERE slug = ? AND id <> ?");
    $s->execute([$slug, $id]);
    if ($s->fetchColumn()) $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 4);
    $product['slug'] = $slug;

    $newImage = null;
    if (!$errors) {
        try {
            $newImage = handle_upload($_FILES['image'] ?? []);
        } catch (RuntimeException $ex) {
            $errors['image'] = $ex->getMessage();
        }
    }

    if (!$errors) {
        $oldImage = $product['image'];
        $image = $newImage ?? ($in['image_url'] !== '' ? $in['image_url'] : $oldImage);
        $values = [$in['category_id'], $in['name'], $slug, $in['description'], $in['specs'] ?: null, $in['price'],
                   $in['old_price'] === '' ? null : $in['old_price'], (int)$in['stock'], $image, $gallery ? implode("\n", $gallery) : null,
                   $in['is_featured'], $in['is_active']];
        if ($id) {
            db()->prepare("UPDATE products SET category_id=?, name=?, slug=?, description=?, specs=?, price=?, old_price=?, stock=?, image=?, gallery=?, is_featured=?, is_active=? WHERE id=?")
                ->execute([...$values, $id]);
            // remove the old uploaded file when it was replaced
            if ($image !== $oldImage && $oldImage && str_starts_with((string)$oldImage, 'up-')) @unlink(__DIR__ . '/../uploads/' . basename($oldImage));
            flash('success', 'تم حفظ التعديلات.');
        } else {
            db()->prepare("INSERT INTO products (category_id, name, slug, description, specs, price, old_price, stock, image, gallery, is_featured, is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)")
                ->execute($values);
            flash('success', 'تمت إضافة المنتج بنجاح.');
        }
        redirect('admin/products.php');
    }
}

function err(array $errors, string $k): string { return isset($errors[$k]) ? '<span class="err">' . e($errors[$k]) . '</span>' : ''; }
function cls(array $errors, string $k): string { return isset($errors[$k]) ? ' has-error' : ''; }

$imgIsUrl = preg_match('#^https?://#i', (string)$product['image']);
$pageTitle = $id ? 'تعديل منتج' : 'منتج جديد';
$crumb = '<a href="' . url('admin/products.php') . '">المنتجات</a> / ' . ($id ? e($product['name']) : 'إضافة');
$active = 'products';
require __DIR__ . '/partials/header.php';
?>
<form method="post" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <?php if ($errors): ?><div class="alert alert-error" role="alert" style="margin-bottom:22px"><?= icon('close', 18) ?> يرجى تصحيح الحقول المظللة.</div><?php endif; ?>

    <div class="grid-2-rev">
        <div class="stack">
            <section class="card form-stack">
                <div class="card-head" style="margin:0"><h3>المعلومات الأساسية</h3></div>
                <label class="fld<?= cls($errors, 'name') ?>"><span>اسم المنتج</span>
                    <input class="input" name="name" value="<?= e($product['name']) ?>" required maxlength="200" data-slug-source><?= err($errors, 'name') ?></label>
                <label class="fld"><span>الرابط المختصر</span>
                    <input class="input" name="slug" value="<?= e($product['slug']) ?>" dir="ltr" placeholder="يُنشأ تلقائياً من الاسم" data-slug-target>
                    <small>يظهر في رابط صفحة المنتج.</small></label>
                <label class="fld"><span>الوصف</span>
                    <textarea class="textarea" name="description" rows="5"><?= e($product['description']) ?></textarea></label>
                <label class="fld<?= cls($errors, 'specs') ?>"><span>المواصفات</span>
                    <textarea class="textarea" name="specs" rows="5" placeholder="البطارية: حتى 30 ساعة&#10;الاتصال: بلوتوث 5.3"><?= e((string)$product['specs']) ?></textarea>
                    <small>سطر لكل مواصفة بصيغة «العنوان: القيمة». تظهر كجدول في صفحة المنتج.</small><?= err($errors, 'specs') ?></label>
            </section>

            <section class="card form-stack">
                <div class="card-head" style="margin:0"><h3>السعر والمخزون</h3></div>
                <div class="form-row form-row-3">
                    <label class="fld<?= cls($errors, 'price') ?>"><span>السعر</span>
                        <div class="input-group"><input class="input" type="number" name="price" value="<?= e($product['price']) ?>" step="0.01" min="0" required><span><?= e(config('app.currency')) ?></span></div><?= err($errors, 'price') ?></label>
                    <label class="fld<?= cls($errors, 'old_price') ?>"><span>السعر قبل الخصم</span>
                        <div class="input-group"><input class="input" type="number" name="old_price" value="<?= e((string)$product['old_price']) ?>" step="0.01" min="0" placeholder="اختياري"><span><?= e(config('app.currency')) ?></span></div><?= err($errors, 'old_price') ?></label>
                    <label class="fld<?= cls($errors, 'stock') ?>"><span>الكمية في المخزون</span>
                        <input class="input" type="number" name="stock" value="<?= e((string)$product['stock']) ?>" min="0" step="1" required><?= err($errors, 'stock') ?></label>
                </div>
            </section>

            <section class="card form-stack">
                <div class="card-head" style="margin:0"><div><h3>صور إضافية</h3><p>تظهر في معرض صفحة المنتج.</p></div></div>
                <?php $gal = array_filter(preg_split('/\R/', (string)$product['gallery'])); if ($gal): ?>
                    <div class="thumb-row"><?php foreach ($gal as $g): ?><img src="<?= e(product_image(trim($g), 120)) ?>" alt=""><?php endforeach; ?></div>
                <?php endif; ?>
                <label class="fld<?= cls($errors, 'gallery') ?>"><span>روابط الصور</span>
                    <textarea class="textarea" name="gallery" rows="3" dir="ltr" placeholder="https://…"><?= e((string)$product['gallery']) ?></textarea>
                    <small>رابط واحد في كل سطر، حتى 6 صور.</small><?= err($errors, 'gallery') ?></label>
            </section>
        </div>

        <div class="stack">
            <section class="card form-stack">
                <div class="card-head" style="margin:0"><h3>النشر</h3></div>
                <label class="check"><input type="checkbox" name="is_active" <?= $product['is_active'] ? 'checked' : '' ?>> ظاهر في المتجر</label>
                <label class="check"><input type="checkbox" name="is_featured" <?= $product['is_featured'] ? 'checked' : '' ?>> منتج مميز في الصفحة الرئيسية</label>
                <label class="fld"><span>التصنيف</span>
                    <select class="select" name="category_id">
                        <option value="">بدون تصنيف</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= (int)$product['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select></label>
            </section>

            <section class="card form-stack">
                <div class="card-head" style="margin:0"><h3>الصورة الرئيسية</h3></div>
                <img src="<?= e(product_image($product['image'], 600)) ?>" alt="" class="img-preview" id="imgPreview">
                <label class="dropzone<?= cls($errors, 'image') ?>">
                    <?= icon('image', 22) ?>
                    <span><b>ارفع صورة</b> من جهازك</span>
                    <small>JPG أو PNG أو WEBP، حتى 2 ميجابايت</small>
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-preview-input="#imgPreview">
                </label>
                <label class="fld<?= cls($errors, 'image') ?>"><span>أو ألصق رابط صورة</span>
                    <input class="input" name="image_url" dir="ltr" value="<?= $imgIsUrl ? e($product['image']) : '' ?>" placeholder="https://images.unsplash.com/…" data-preview-url="#imgPreview">
                    <?= err($errors, 'image') ?></label>
            </section>
        </div>
    </div>

    <div class="sticky-save">
        <a href="<?= url('admin/products.php') ?>" class="btn">إلغاء</a>
        <button class="btn btn-dark"><?= $id ? 'حفظ التعديلات' : 'إضافة المنتج' ?></button>
    </div>
</form>
<?php require __DIR__ . '/partials/footer.php'; ?>
