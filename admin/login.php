<?php
define('ADMIN_PUBLIC', true);
require __DIR__ . '/partials/auth.php';

if (current_admin()) redirect('admin/');

$error = '';
$email = '';
$_SESSION['login_attempts'] = $_SESSION['login_attempts'] ?? [];
// keep only attempts from the last 15 minutes
$_SESSION['login_attempts'] = array_filter($_SESSION['login_attempts'], fn($t) => $t > time() - 900);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (count($_SESSION['login_attempts']) >= 5) {
        $error = 'محاولات كثيرة خاطئة. حاول مرة أخرى بعد 15 دقيقة.';
    } else {
        $s = db()->prepare("SELECT * FROM admins WHERE email = ?");
        $s->execute([$email]);
        $admin = $s->fetch();
        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);       // prevent session fixation
            $_SESSION['admin_id'] = (int)$admin['id'];
            $_SESSION['login_attempts'] = [];
            flash('success', 'مرحباً بعودتك، ' . $admin['name']);
            redirect('admin/');
        }
        $_SESSION['login_attempts'][] = time();
        $error = 'البريد الإلكتروني أو كلمة المرور غير صحيحة.';
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>تسجيل الدخول | لوحة تحكم <?= e(config('app.name')) ?></title>
    <link rel="icon" href="<?= url('assets/img/favicon.svg') ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/admin.css') ?>?v=2">
</head>
<body>
<div class="login">
    <div class="login-form">
        <form method="post" class="login-card" novalidate>
            <a href="<?= url() ?>" class="side-logo" style="padding:0"><?= e(config('app.name')) ?><i></i></a>
            <div>
                <h1>أهلاً بعودتك</h1>
                <p class="muted" style="margin:4px 0 0">سجّل الدخول لإدارة الطلبات والمنتجات.</p>
            </div>
            <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
            <?= csrf_field() ?>
            <label class="fld"><span>البريد الإلكتروني</span>
                <input class="input" type="email" name="email" value="<?= e($email) ?>" required autofocus dir="ltr" autocomplete="username"></label>
            <label class="fld"><span>كلمة المرور</span>
                <input class="input" type="password" name="password" required dir="ltr" autocomplete="current-password"></label>
            <button class="btn btn-dark btn-block" style="height:46px">تسجيل الدخول</button>
            <div class="demo-creds">
                <span>حساب تجريبي</span>
                <span class="ltr">admin@demo.com / admin123</span>
            </div>
            <a href="<?= url() ?>" class="back-link"><?= icon('arrow-r', 16) ?> العودة إلى المتجر</a>
        </form>
    </div>
    <div class="login-art">
        <img src="https://images.unsplash.com/photo-1758598304520-75c10cfaf89a?auto=format&fit=crop&w=1200&q=70" alt="">
        <span class="side-logo"><?= e(config('app.name')) ?><i></i></span>
        <div>
            <h2>كل طلب، كل منتج، وكل رقم يهمك، في مكان واحد.</h2>
            <p style="color:#b9b4a9;max-width:400px">تابع مبيعاتك يومياً، وحدّث حالة الطلبات، وتواصل مع عملائك عبر واتساب بضغطة.</p>
        </div>
    </div>
</div>
</body>
</html>
