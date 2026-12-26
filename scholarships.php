<?php
$base = ''; $area = 'public'; $active = 'scholarships';
require __DIR__ . '/includes/functions.php';
$f = read_filters();
$w = ['1=1']; $p = [];
if ($f['year']) { $w[] = 'p.program_year=?'; $p[] = $f['year']; }
if ($f['status'] !== '' && isset(ST_PROGRAM[$f['status']])) { $w[] = 'p.status=?'; $p[] = $f['status']; }
if ($f['q'] !== '') { $w[] = '(p.name LIKE ? OR p.conditions LIKE ?)'; $l = '%' . $f['q'] . '%'; array_push($p, $l, $l); }
$where = ' WHERE ' . implode(' AND ', $w);
[$rows, $total, $pg, $pages] = paginate("SELECT COUNT(*) FROM programs p $where",
    "SELECT p.*, (SELECT COUNT(*) FROM awards a WHERE a.program_id=p.id) AS sv FROM programs p $where ORDER BY p.program_year DESC, p.name", $p, 12);
$bal = array_column(program_report(), null, 'id');   // chỉ tính khoản tài trợ "Đã nhận"
$title = 'Chương trình học bổng';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head"><h1>Chương trình học bổng</h1></div>
<?php filter_bar($f, ['prog' => false, 'q' => true, 'status' => ST_PROGRAM]); ?>
<?php if ($rows): ?><div class="cards">
<?php foreach ($rows as $r): ?>
  <article class="card program"><h3><?= e($r['name']) ?> <?= badge(ST_PROGRAM, $r['status']) ?></h3>
    <p class="muted">Năm <?= (int)$r['program_year'] ?><?= $r['start_date'] ? ' · ' . e(fdate($r['start_date'])) . ' – ' . e(fdate($r['end_date'])) : '' ?></p>
    <p><?= e($r['conditions'] ?: 'Chưa cập nhật điều kiện xét nhận.') ?></p>
    <p><?php if (($bal[$r['id']]['thu'] ?? 0) > 0): ?><strong>Số dư hiện tại:</strong> <?= e(money($bal[$r['id']]['thu'] - $bal[$r['id']]['chi'])) ?><?php else: ?><span class="muted">Chưa có nguồn tài trợ</span><?php endif; ?><br><strong>Số suất:</strong> <?= (int)$r['slots'] > 0 ? (int)$r['slots'] . ' (còn ' . max(0, (int)$r['slots'] - (int)$r['sv']) . ')' : 'Chưa công bố' ?><br><strong>Sinh viên nhận:</strong> <?= (int)$r['sv'] ?></p>
    <a href="recipients.php?prog=<?= (int)$r['id'] ?>">Xem sinh viên nhận học bổng →</a></article>
<?php endforeach; ?></div><?= pager_html($pg, $pages) ?>
<?php else: ?><p class="empty">Không có chương trình phù hợp.</p><?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
