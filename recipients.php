<?php
$base = ''; $area = 'public'; $active = 'recipients';
require __DIR__ . '/includes/functions.php';
$f = read_filters();
$from = 'FROM awards a JOIN students s ON s.id=a.student_id JOIN programs p ON p.id=a.program_id';
$w = ['1=1']; $p = [];
if ($f['year']) { $w[] = 'YEAR(a.award_date)=?'; $p[] = $f['year']; }
if ($f['prog']) { $w[] = 'a.program_id=?'; $p[] = $f['prog']; }
if ($f['q'] !== '') { $w[] = '(s.name LIKE ? OR s.faculty LIKE ? OR p.name LIKE ?)'; $l = '%' . $f['q'] . '%'; array_push($p, $l, $l, $l); }
$where = ' WHERE ' . implode(' AND ', $w);
[$rows, $total, $pg, $pages] = paginate("SELECT COUNT(*) $from $where",
    "SELECT s.name AS sname, s.code AS scode, s.faculty, p.name AS pname, a.award_date, a.status, a.amount $from $where ORDER BY a.award_date DESC, a.id DESC", $p, 15);
$title = 'Sinh viên nhận học bổng';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head"><h1>Sinh viên nhận học bổng</h1></div>
<?php filter_bar($f, ['q' => true]); ?>
<p class="muted"><?= $total ?> lượt nhận · Mã sinh viên được che một phần để bảo vệ thông tin cá nhân.</p>
<div class="table-wrap"><table><thead><tr><th>Họ tên</th><th>Mã SV</th><th>Khoa</th><th>Chương trình</th><th>Ngày trao</th><th>Trạng thái</th><th class="num">Số tiền</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['sname']) ?></td><td><?= e(mask_code($r['scode'])) ?></td><td><?= e($r['faculty']) ?></td><td><?= e($r['pname']) ?></td><td><?= e(fdate($r['award_date'])) ?></td><td><?= badge(ST_AWARD, $r['status']) ?></td><td class="num"><?= e(award_money($r['amount'])) ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="empty">Không có dữ liệu phù hợp.</td></tr><?php endif; ?></tbody></table></div>
<?= pager_html($pg, $pages) ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
