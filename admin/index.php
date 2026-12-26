<?php
require __DIR__ . '/../includes/functions.php';
require_admin();
$t = totals();
$camKet = (float)qv("SELECT COALESCE(SUM(amount),0) FROM donations WHERE status='cam_ket'");
$choChi = (float)qv("SELECT COALESCE(SUM(amount),0) FROM awards WHERE status='phe_duyet'");
$rep  = program_report();
$logs = qa('SELECT l.action, l.table_name, l.created_at, a.username FROM activity_log l LEFT JOIN admins a ON a.id=l.admin_id ORDER BY l.id DESC LIMIT 10');
$base = '../'; $area = 'admin'; $active = 'index'; $title = 'Tổng quan';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1>Tổng quan &amp; báo cáo</h1><div class="toolbar no-print">
  <button class="btn btn-light" type="button" data-print>In báo cáo</button><a class="btn" href="export.php">Xuất CSV</a></div></div>
<div class="stats">
  <div class="stat stat-blue"><span>Tổng tài trợ đã nhận</span><strong><?= e(money($t['T'])) ?></strong></div>
  <div class="stat stat-green"><span>Tổng đã chi</span><strong><?= e(money($t['C'])) ?></strong></div>
  <div class="stat stat-teal"><span>Số dư hiện tại</span><strong><?= e(money($t['S'])) ?></strong></div>
  <div class="stat"><span>Cam kết chưa nhận</span><strong><?= e(money($camKet)) ?></strong></div>
  <div class="stat"><span>Đã phê duyệt chưa chi</span><strong><?= e(money($choChi)) ?></strong></div>
</div>
<?php if ($t['S'] < 0): ?><div class="alert alert-err">Cảnh báo: tổng chi đang lớn hơn tổng tài trợ đã nhận. Hãy kiểm tra lại dữ liệu.</div><?php endif; ?>
<section class="card"><h2>Báo cáo theo chương trình</h2><div class="table-wrap"><table><thead><tr><th>Chương trình</th><th>Năm</th><th class="num">Tài trợ nhận</th><th class="num">Đã chi</th><th class="num">Còn lại</th><th class="num">SV</th></tr></thead><tbody>
<?php foreach ($rep as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= (int)$r['program_year'] ?></td><td class="num"><?= e(money($r['thu'])) ?></td><td class="num"><?= e(money($r['chi'])) ?></td><td class="num"><?= e(money($r['thu'] - $r['chi'])) ?></td><td class="num"><?= (int)$r['sv'] ?></td></tr><?php endforeach; ?>
<?php if (!$rep): ?><tr><td colspan="6" class="empty">Chưa có dữ liệu.</td></tr><?php endif; ?></tbody></table></div>
<p class="muted">Các khoản không gắn chương trình chỉ được tính vào tổng quỹ.</p></section>
<section class="card no-print"><h2>Thao tác gần đây</h2><div class="table-wrap"><table><thead><tr><th>Thời gian</th><th>Người thực hiện</th><th>Thao tác</th><th>Mục</th></tr></thead><tbody>
<?php foreach ($logs as $l): ?><tr><td><?= e(date('d/m/Y H:i', strtotime($l['created_at']))) ?></td><td><?= e($l['username'] ?? '—') ?></td><td><?= e($l['action']) ?></td><td><?= e($l['table_name']) ?></td></tr><?php endforeach; ?>
<?php if (!$logs): ?><tr><td colspan="4" class="empty">Chưa có thao tác.</td></tr><?php endif; ?></tbody></table></div>
<p class="muted">Sao lưu dữ liệu: phpMyAdmin → chọn CSDL <code>quy_hoc_bong</code> → tab "Xuất".</p></section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
