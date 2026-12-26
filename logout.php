<?php
require __DIR__ . '/includes/functions.php';
if (is_admin() && isset($_GET['t']) && is_string($_GET['t']) && hash_equals(csrf_token(), $_GET['t'])) {
    log_action('Đăng xuất', 'admins', (int)$_SESSION['admin']['id']);
    unset($_SESSION['admin']);
    session_regenerate_id(true);
    flash_set('ok', 'Bạn đã đăng xuất.');
}
redirect('login.php');
