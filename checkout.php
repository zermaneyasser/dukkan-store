<?php
require __DIR__ . '/includes/bootstrap.php';

$cart = cart_summary();
if (!$cart['items']) {
    flash('error', 'سلتك فارغة، أضف منتجات أولاً.');
    redirect('cart.php');
}

$data = ['customer_name' => '', 'phone' => '', 'city' => '', 'address' => '', 'notes' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($data as $k => $_) {
        $data[$k] = trim((string)($_POST[$k] ?? ''));
    }

    // ----- Validation -----
    if (mb_strlen($data['customer_name']) < 3 || mb_strlen($data['customer_name']) > 120) {
        $errors['customer_name'] = 'يرجى إدخال الاسم الكامل (3 أحرف على الأقل).';
    }
    $phoneDigits = preg_replace('/[\s\-]/', '', $data['phone']);
    if (!preg_match('/^\+?\d{8,15}$/', $phoneDigits)) {
        $errors['phone'] = 'يرجى إدخال رقم هاتف صحيح.';
    }
    if (mb_strlen($data['city']) < 2 || mb_strlen($data['city']) > 100) {
        $errors['city'] = 'يرجى إدخال المدينة.';
    }
    if (mb_strlen($data['address']) < 5 || mb_strlen($data['address']) > 255) {
        $errors['address'] = 'يرجى إدخال العنوان بالتفصيل.';
    }
    if (mb_strlen($data['notes']) > 1000) {
        $errors['notes'] = 'الملاحظات طويلة جداً.';
    }

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();

            // Lock the product rows so two customers can't buy the last item at the same time
            $ids = array_column($cart['items'], 'id');
            $ph  = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("SELECT id, name, price, stock FROM products
                                   WHERE id IN ($ph) AND is_active = 1 FOR UPDATE");
            $stmt->execute($ids);
            $fresh = [];
            foreach ($stmt as $row) $fresh[$row['id']] = $row;

            $subtotal = 0.0;
            $lines = [];
            foreach (cart_raw() as $pid => $qty) {
                $p = $fresh[$pid] ?? null;
                if (!$p || $p['stock'] < $qty) {
                    throw new DomainException('عذراً، الكمية المطلوبة من «' . ($p['name'] ?? 'منتج') . '» لم تعد متوفرة. تم تحديث سلتك.');
                }
                $subtotal += $p['price'] * $qty;
                $lines[] = [$p, $qty];
            }
            $shipping = shipping_for($subtotal);
            $total = $subtotal + $shipping;

            do {
                $orderNumber = 'DK-' . strtoupper(bin2hex(random_bytes(3)));
                $exists = $pdo->prepare("SELECT 1 FROM orders WHERE order_number = ?");
                $exists->execute([$orderNumber]);
            } while ($exists->fetchColumn());

            $pdo->prepare("INSERT INTO orders (order_number, customer_name, phone, city, address, notes, subtotal, shipping, total)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([$orderNumber, $data['customer_name'], $phoneDigits, $data['city'], $data['address'],
                           $data['notes'] ?: null, $subtotal, $shipping, $total]);
            $orderId = (int)$pdo->lastInsertId();

            $insItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, price, quantity) VALUES (?, ?, ?, ?, ?)");
            $decStock = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            foreach ($lines as [$p, $qty]) {
                $insItem->execute([$orderId, $p['id'], $p['name'], $p['price'], $qty]);
                $decStock->execute([$qty, $p['id']]);
            }

            $pdo->commit();
            cart_clear();
            $_SESSION['last_order'] = $orderNumber;
            redirect('order-success.php?no=' . urlencode($orderNumber));
        } catch (DomainException $ex) {
            $pdo->rollBack();
            cart_summary(); // re-clamp quantities to current stock
            flash('error', $ex->getMessage());
            redirect('cart.php');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $ex;
        }
    }
}

$pageTitle = 'إتمام الطلب';
require __DIR__ . '/includes/header.php';

function field_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<span class="field-error">' . e($errors[$key]) . '</span>' : '';
}
?>
<div class="page-head">
    <div class="container">
        <nav class="breadcrumbs"><a href="<?= url() ?>">الرئيسية</a> / <a href="<?= url('cart.php') ?>">السلة</a> / <span>إتمام الطلب</span></nav>
        <h1>إتمام الطلب</h1>
        <ol class="steps"><li class="done">السلة</li><li class="current">بيانات التوصيل</li><li>تأكيد الطلب</li></ol>
    </div>
</div>

<div class="container checkout-layout">
    <form method="post" class="card form" novalidate>
        <?= csrf_field() ?>
        <h3>بيانات التوصيل</h3>
        <?php if ($errors): ?><div class="alert alert-error">يرجى تصحيح الحقول المظللة بالأحمر.</div><?php endif; ?>

        <div class="form-row">
            <label class="field <?= isset($errors['customer_name']) ? 'has-error' : '' ?>">
                <span>الاسم الكامل *</span>
                <input type="text" name="customer_name" value="<?= e($data['customer_name']) ?>" required minlength="3" maxlength="120" autocomplete="name">
                <?= field_error($errors, 'customer_name') ?>
            </label>
            <label class="field <?= isset($errors['phone']) ? 'has-error' : '' ?>">
                <span>رقم الهاتف *</span>
                <input type="tel" name="phone" value="<?= e($data['phone']) ?>" required dir="ltr" placeholder="05xxxxxxxx" autocomplete="tel">
                <?= field_error($errors, 'phone') ?>
            </label>
        </div>
        <label class="field <?= isset($errors['city']) ? 'has-error' : '' ?>">
            <span>المدينة *</span>
            <input type="text" name="city" value="<?= e($data['city']) ?>" required list="cities" autocomplete="address-level2">
            <datalist id="cities"><option>الرياض</option><option>جدة</option><option>مكة</option><option>المدينة المنورة</option><option>الدمام</option><option>الخبر</option></datalist>
            <?= field_error($errors, 'city') ?>
        </label>
        <label class="field <?= isset($errors['address']) ? 'has-error' : '' ?>">
            <span>العنوان بالتفصيل *</span>
            <input type="text" name="address" value="<?= e($data['address']) ?>" required placeholder="الحي، الشارع، رقم المبنى" autocomplete="street-address">
            <?= field_error($errors, 'address') ?>
        </label>
        <label class="field <?= isset($errors['notes']) ? 'has-error' : '' ?>">
            <span>ملاحظات (اختياري)</span>
            <textarea name="notes" rows="3" maxlength="1000" placeholder="مثال: التوصيل بعد العصر"><?= e($data['notes']) ?></textarea>
            <?= field_error($errors, 'notes') ?>
        </label>

        <div class="pay-method">
            <input type="radio" id="cod" checked disabled>
            <label for="cod"><strong>💵 الدفع عند الاستلام</strong><small>ادفع نقداً لمندوب التوصيل عند استلام طلبك.</small></label>
        </div>

        <button type="submit" class="btn btn-primary btn-lg btn-block" data-loading-text="جاري تأكيد الطلب...">تأكيد الطلب · <?= money($cart['total']) ?></button>
    </form>

    <aside class="summary-card">
        <h3>طلبك (<?= $cart['count'] ?> منتج)</h3>
        <ul class="mini-items">
            <?php foreach ($cart['items'] as $item): ?>
                <li>
                    <img src="<?= e(product_image($item['image'])) ?>" alt="" width="52" height="52">
                    <span><?= e($item['name']) ?> <small class="muted">× <?= (int)$item['qty'] ?></small></span>
                    <strong><?= money($item['line_total']) ?></strong>
                </li>
            <?php endforeach; ?>
        </ul>
        <dl class="summary-rows">
            <div><dt>المجموع الفرعي</dt><dd><?= money($cart['subtotal']) ?></dd></div>
            <div><dt>الشحن</dt><dd><?= $cart['shipping'] > 0 ? money($cart['shipping']) : 'مجاني' ?></dd></div>
            <div class="summary-total"><dt>الإجمالي</dt><dd><?= money($cart['total']) ?></dd></div>
        </dl>
        <a href="<?= url('cart.php') ?>" class="link-more">→ تعديل السلة</a>
    </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
