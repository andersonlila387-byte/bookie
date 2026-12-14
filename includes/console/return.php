<?php
/* Leaves "login as" mode and restores the administrator's own session. */
require __DIR__ . '/../bootstrap.php';
if (!is_post() || empty($_SESSION['impersonator'])) redirect('login.php');
csrf_check();
[$id, $asv] = $_SESSION['impersonator'];
session_regenerate_id(true);
$_SESSION = ['super_admin_id' => $id, 'role' => 'super_admin', 'asv' => $asv, 'last_seen' => time()];
redirect('admin/users.php');
