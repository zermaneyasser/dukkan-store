<?php
/** Include at the top of every protected admin page. */
require_once __DIR__ . '/../../includes/bootstrap.php';

function current_admin(): ?array
{
    static $admin = false;
    if ($admin === false) {
        $admin = null;
        if (!empty($_SESSION['admin_id'])) {
            $s = db()->prepare("SELECT id, name, email FROM admins WHERE id = ?");
            $s->execute([$_SESSION['admin_id']]);
            $admin = $s->fetch() ?: null;
        }
    }
    return $admin;
}

if (!defined('ADMIN_PUBLIC') && !current_admin()) {
    redirect('admin/login.php');
}
