<?php
require __DIR__ . '/../includes/functions.php';
require_admin();
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="bao_cao_quy_hoc_bong.csv"');
echo "\xEF\xBB\xBF";
$out = fopen('php://output', 'w');
fputcsv($out, ['Chương trình', 'Năm', 'Tài trợ đã nhận', 'Đã chi', 'Còn lại', 'Số sinh viên', 'Đã phê duyệt chưa chi'], ',', '"', '\\');
foreach (program_report() as $r)
    fputcsv($out, [$r['name'], $r['program_year'], $r['thu'], $r['chi'], $r['thu'] - $r['chi'], $r['sv'], $r['cho']], ',', '"', '\\');
fclose($out);
