<?php
/* Đánh dấu đã xem thông báo của sinh viên (gọi bằng fetch khi mở chuông). */
require __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok() || !is_user()) { http_response_code(403); exit('{"ok":false}'); }
upgrade_notifications();
try { q('UPDATE user_accounts SET notif_seen_at = NOW() WHERE id=?', [(int)$_SESSION['user']['id']]); echo '{"ok":true}'; }
catch (Throwable $e) { http_response_code(500); echo '{"ok":false}'; }
