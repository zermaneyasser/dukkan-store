<?php
define('ADMIN_PUBLIC', true);
require __DIR__ . '/partials/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    unset($_SESSION['admin_id']);
    session_regenerate_id(true);
}
redirect('admin/login.php');
