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
$hideNewsletter = true;
require __DIR__ . '/includes/header.php';

function field_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<span class="err">' . e($errors[$key]) . '</span>' : '';
}
function has_err(array $errors, string $key): string
{
    return isset($errors[$key]) ? ' has-error' : '';
}
?>
<div class="page-head">
    <div class="container">
        <nav class="crumbs" aria-label="مسار التنقل"><a href="<?= url() ?>">الرئيسية</a> <?= icon('chev-l', 14) ?> <a href="<?= url('cart.php') ?>">السلة</a> <?= icon('chev-l', 14) ?> <span>إتمام الطلب</span></nav>
        <h1>إتمام الطلب</h1>
    </div>
</div>

<div class="container cart-layout">
    <form method="post" class="checkout-form" novalidate>
        <?= csrf_field() ?>
        <?php if ($errors): ?><div class="alert alert-error"><?= icon('close', 18) ?> يرجى تصحيح الحقول المظللة.</div><?php endif; ?>

        <div class="form-card">
            <h3><span class="step">1</span> بيانات التواصل</h3>
            <div class="form-grid">
                <div class="form-group<?= has_err($errors, 'customer_name') ?>">
                    <label for="f-name">الاسم الكامل</label>
                    <input class="field" id="f-name" type="text" name="customer_name" value="<?= e($data['customer_name']) ?>" required minlength="3" maxlength="120" autocomplete="name">
                    <?= field_error($errors, 'customer_name') ?>
                </div>
                <div class="form-group<?= has_err($errors, 'phone') ?>">
                    <label for="f-phone">رقم الجوال</label>
                    <input class="field" id="f-phone" type="tel" name="phone" value="<?= e($data['phone']) ?>" required dir="ltr" placeholder="05xxxxxxxx" autocomplete="tel" inputmode="tel">
                    <?= field_error($errors, 'phone') ?>
                </div>
            </div>
        </div>

        <div class="form-card">
            <h3><span class="step">2</span> عنوان التوصيل</h3>
            <div class="form-grid">
                <div class="form-group<?= has_err($errors, 'city') ?>">
                    <label for="f-city">المدينة</label>
                    <input class="field" id="f-city" type="text" name="city" value="<?= e($data['city']) ?>" required list="cities" autocomplete="address-level2">
                    <datalist id="cities"><option>الرياض</option><option>جدة</option><option>مكة</option><option>المدينة المنورة</option><option>الدمام</option><option>الخبر</option></datalist>
                    <?= field_error($errors, 'city') ?>
                </div>
                <div class="form-group<?= has_err($errors, 'address') ?>">
                    <label for="f-address">العنوان بالتفصيل</label>
                    <input class="field" id="f-address" type="text" name="address" value="<?= e($data['address']) ?>" required placeholder="الحي، الشارع، رقم المبنى" autocomplete="street-address">
                    <?= field_error($errors, 'address') ?>
                </div>
                <div class="form-group full<?= has_err($errors, 'notes') ?>">
                    <label for="f-notes">ملاحظات للمندوب <span class="muted">(اختياري)</span></label>
                    <textarea class="field" id="f-notes" name="notes" rows="3" maxlength="1000" placeholder="مثال: التوصيل بعد العصر"><?= e($data['notes']) ?></textarea>
                    <?= field_error($errors, 'notes') ?>
                </div>
            </div>
        </div>

        <div class="form-card">
            <h3><span class="step">3</span> طريقة الدفع</h3>
            <label class="pay-option">
                <input type="radio" name="pay" value="cod" checked>
                <div><b>الدفع عند الاستلام</b><small>ادفع نقداً أو بالشبكة لمندوب التوصيل.</small></div>
                <?= icon('cash', 22) ?>
            </label>
            <div class="pay-option disabled" aria-disabled="true">
                <input type="radio" disabled>
                <div><b>بطاقة مدى / فيزا</b><small>قريباً</small></div>
                <?= icon('shield', 22) ?>
            </div>
        </div>

        <button type="submit" class="btn btn-dark btn-block" style="height:56px;font-size:16px" data-loading-text="جاري تأكيد الطلب…">تأكيد الطلب · <?= money($cart['total']) ?></button>
        <p class="muted" style="text-align:center;font-size:13px;margin:0">بالضغط على تأكيد الطلب سنتواصل معك هاتفياً قبل الشحن.</p>
    </form>

    <aside class="summary" aria-label="ملخص الطلب">
        <h3>طلبك (<?= $cart['count'] ?> قطع)</h3>
        <div class="mini-items">
            <?php foreach ($cart['items'] as $item): ?>
                <div class="mini-item">
                    <span class="ph"><img src="<?= e(product_image($item['image'], 160)) ?>" alt=""><span class="q"><?= (int)$item['qty'] ?></span></span>
                    <span><?= e($item['name']) ?></span>
                    <b><?= money($item['line_total']) ?></b>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="sum-row"><span>المجموع الفرعي</span><span><?= money($cart['subtotal']) ?></span></div>
        <div class="sum-row"><span>الشحن</span><span><?= $cart['shipping'] > 0 ? money($cart['shipping']) : 'مجاني' ?></span></div>
        <div class="sum-row total"><span>الإجمالي</span><span><?= money($cart['total']) ?></span></div>
        <a href="<?= url('cart.php') ?>" class="link-arrow" style="justify-self:start"><?= icon('arrow-r', 16) ?> تعديل السلة</a>
    </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
