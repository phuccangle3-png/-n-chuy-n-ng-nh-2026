<?php
/* Tải tệp minh chứng đính kèm hồ sơ (chỉ quản trị viên). */
require __DIR__ . '/../includes/functions.php';
require_admin();
$r = q1('SELECT file_path FROM applications WHERE id=?', [(int)gstr('id')]);
$ok = $r && is_string($r['file_path']) && preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png)$/', $r['file_path']);
$path = $ok ? UPLOAD_DIR . $r['file_path'] : '';
if (!$ok || !is_file($path)) { http_response_code(404); exit('Không tìm thấy tệp đính kèm.'); }
$ext  = pathinfo($path, PATHINFO_EXTENSION);
$mime = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png'][$ext];
header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: attachment; filename="ho-so-' . (int)gstr('id') . '.' . $ext . '"');
header('Content-Length: ' . filesize($path));
readfile($path);
exit;
