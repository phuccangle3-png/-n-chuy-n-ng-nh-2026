<?php
require __DIR__ . '/../includes/functions.php';
if (is_user() && isset($_GET['t']) && is_string($_GET['t']) && hash_equals(csrf_token(), $_GET['t'])) {
    unset($_SESSION['user']);
    session_regenerate_id(true);
    flash_set('ok', 'Bạn đã đăng xuất.');
}
redirect('../login.php');
