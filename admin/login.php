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
    <title>تسجيل الدخول | لوحة التحكم</title>
    <link rel="icon" href="<?= url('assets/img/favicon.svg') ?>" type="image/svg+xml">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/admin.css') ?>">
</head>
<body class="login-page">
    <form method="post" class="card form login-card">
        <a href="<?= url() ?>" class="logo"><span class="logo-mark">د</span><span><?= e(config('app.name')) ?></span></a>
        <div>
            <h2>تسجيل الدخول</h2>
            <p class="muted">ادخل إلى لوحة تحكم المتجر</p>
        </div>
        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
        <?= csrf_field() ?>
        <label class="field"><span>البريد الإلكتروني</span>
            <input type="email" name="email" value="<?= e($email) ?>" required autofocus dir="ltr" autocomplete="username"></label>
        <label class="field"><span>كلمة المرور</span>
            <input type="password" name="password" required dir="ltr" autocomplete="current-password"></label>
        <button class="btn btn-primary btn-lg btn-block">دخول</button>
        <div class="demo-creds">
            <strong>بيانات تجريبية:</strong>
            <span dir="ltr">admin@demo.com</span> / <span dir="ltr">admin123</span>
        </div>
    </form>
</body>
</html>
