<?php
/** Printable A4 invoice for one order (opens in a new tab, prints cleanly). */
require __DIR__ . '/partials/auth.php';

$s = db()->prepare("SELECT * FROM orders WHERE id = ?");
$s->execute([(int)($_GET['id'] ?? 0)]);
$order = $s->fetch();
if (!$order) {
    flash('error', 'الطلب غير موجود.');
    redirect('admin/orders.php');
}
$items = db()->prepare("SELECT * FROM order_items WHERE order_id = ?");
$items->execute([$order['id']]);
$items = $items->fetchAll();
$statuses = order_statuses();
$invoiceNo = 'INV-' . date('Y', strtotime($order['created_at'])) . '-' . str_pad((string)$order['id'], 5, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>فاتورة <?= e($order['order_number']) ?> | <?= e(config('app.name')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --ink: #121212; --muted: #7a756c; --line: #e5e0d6; --accent: #d4471b; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #ece9e2; font-family: 'IBM Plex Sans Arabic', system-ui, sans-serif; color: var(--ink); font-size: 14px; line-height: 1.6; }
        .bar { display: flex; justify-content: center; gap: 8px; padding: 16px; }
        .bar button, .bar a { font: inherit; height: 40px; padding: 0 18px; border-radius: 10px; border: 1px solid #cfc8bb; background: #fff; display: inline-flex; align-items: center; gap: 8px; cursor: pointer; color: var(--ink); text-decoration: none; }
        .bar button { background: var(--ink); color: #fff; border-color: var(--ink); }
        .page { width: 210mm; min-height: 297mm; margin: 0 auto 32px; background: #fff; padding: 18mm 16mm; box-shadow: 0 10px 40px rgba(0,0,0,.08); display: flex; flex-direction: column; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; padding-bottom: 20px; border-bottom: 2px solid var(--ink); }
        .brand { font-size: 34px; font-weight: 700; letter-spacing: -.03em; line-height: 1; }
        .brand i { display: inline-block; width: 9px; height: 9px; border-radius: 50%; background: var(--accent); margin-inline-start: 3px; }
        .brand-sub { color: var(--muted); font-size: 12px; margin-top: 8px; }
        .title { text-align: left; }
        .title h1 { margin: 0; font-size: 26px; font-weight: 600; letter-spacing: -.02em; }
        .title p { margin: 4px 0 0; color: var(--muted); font-size: 12px; direction: ltr; }
        .meta { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; padding: 22px 0; border-bottom: 1px solid var(--line); }
        .meta small { display: block; color: var(--muted); font-size: 11px; margin-bottom: 4px; }
        .meta b { font-weight: 600; }
        .ltr { direction: ltr; unicode-bidi: isolate; display: inline-block; }
        table { width: 100%; border-collapse: collapse; margin-top: 24px; }
        th { text-align: start; font-size: 11px; font-weight: 500; color: var(--muted); padding: 10px 8px; border-bottom: 1px solid var(--ink); }
        td { padding: 12px 8px; border-bottom: 1px solid var(--line); }
        .n { text-align: left; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .totals { margin-top: 18px; margin-inline-start: auto; width: 280px; display: grid; gap: 8px; }
        .totals div { display: flex; justify-content: space-between; }
        .totals .grand { border-top: 2px solid var(--ink); padding-top: 10px; font-size: 17px; font-weight: 700; }
        .note { margin-top: 28px; padding: 14px 16px; background: #f6f4ef; border-radius: 10px; font-size: 12.5px; color: #3b3b3b; }
        .foot { margin-top: auto; padding-top: 24px; border-top: 1px solid var(--line); display: flex; justify-content: space-between; color: var(--muted); font-size: 11px; }
        .stamp { display: inline-block; border: 1.5px solid currentColor; padding: 2px 10px; border-radius: 6px; font-size: 11px; font-weight: 600; }
        @media print {
            @page { size: A4; margin: 0; }
            body { background: #fff; }
            .bar { display: none; }
            .page { margin: 0; box-shadow: none; width: auto; min-height: 100vh; }
        }
        @media (max-width: 820px) { .page { width: auto; min-height: 0; margin: 0 12px 24px; padding: 24px; } .meta { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div class="bar">
    <button type="button" onclick="window.print()">طباعة / حفظ PDF</button>
    <a href="<?= url('admin/order.php?id=' . $order['id']) ?>">رجوع للطلب</a>
</div>

<main class="page">
    <div class="head">
        <div>
            <div class="brand"><?= e(config('app.name')) ?><i></i></div>
            <div class="brand-sub"><?= e(config('app.tagline')) ?><br>الرياض، حي العليا · <span class="ltr">+966 50 000 0000</span></div>
        </div>
        <div class="title">
            <h1>فاتورة</h1>
            <p><?= e($invoiceNo) ?></p>
        </div>
    </div>

    <div class="meta">
        <div><small>فاتورة إلى</small><b><?= e($order['customer_name']) ?></b><br><span class="ltr"><?= e($order['phone']) ?></span><br><?= e($order['city']) ?>، <?= e($order['address']) ?></div>
        <div><small>رقم الطلب</small><b class="ltr"><?= e($order['order_number']) ?></b><br><small style="margin-top:8px">تاريخ الطلب</small><?= e(date('Y/m/d', strtotime($order['created_at']))) ?></div>
        <div><small>طريقة الدفع</small><b>الدفع عند الاستلام</b><br><small style="margin-top:8px">حالة الطلب</small><span class="stamp"><?= e($statuses[$order['status']]['label']) ?></span></div>
    </div>

    <table>
        <thead><tr><th style="width:36px">#</th><th>المنتج</th><th class="n">سعر الوحدة</th><th class="n">الكمية</th><th class="n">المجموع</th></tr></thead>
        <tbody>
        <?php foreach ($items as $i => $it): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= e($it['product_name']) ?></td>
                <td class="n"><?= money($it['price']) ?></td>
                <td class="n"><?= (int)$it['quantity'] ?></td>
                <td class="n"><b><?= money($it['price'] * $it['quantity']) ?></b></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div class="totals">
        <div><span>المجموع الفرعي</span><span class="n"><?= money($order['subtotal']) ?></span></div>
        <div><span>الشحن</span><span class="n"><?= $order['shipping'] > 0 ? money($order['shipping']) : 'مجاني' ?></span></div>
        <div class="grand"><span>الإجمالي المستحق</span><span class="n"><?= money($order['total']) ?></span></div>
    </div>

    <?php if ($order['notes']): ?><div class="note"><b>ملاحظات العميل:</b> <?= nl2br(e($order['notes'])) ?></div><?php endif; ?>
    <div class="note">شكراً لتسوقك من <?= e(config('app.name')) ?>. يمكنك إرجاع المنتج مجاناً خلال 14 يوماً بحالته الأصلية مع هذه الفاتورة.</div>

    <div class="foot">
        <span><?= e(config('app.name')) ?> · support@dukkan.demo</span>
        <span>صدرت في <?= e(date('Y/m/d H:i')) ?></span>
    </div>
</main>
</body>
</html>
