<?php
$base = ''; $area = 'public'; $active = 'donations';
require __DIR__ . '/includes/functions.php';
$f = read_filters();
$from = 'FROM donations d JOIN donors dn ON dn.id=d.donor_id LEFT JOIN programs p ON p.id=d.program_id';
$w = ["d.status='da_nhan'"]; $p = [];
if ($f['year']) { $w[] = 'YEAR(d.received_date)=?'; $p[] = $f['year']; }
if ($f['prog']) { $w[] = 'd.program_id=?'; $p[] = $f['prog']; }
if ($f['q'] !== '') { $w[] = '(d.content LIKE ? OR (dn.is_anonymous=0 AND dn.name LIKE ?) OR p.name LIKE ?)'; $l = '%' . $f['q'] . '%'; array_push($p, $l, $l, $l); }
$where = ' WHERE ' . implode(' AND ', $w);
$name = "CASE WHEN dn.is_anonymous=1 THEN 'Nhà tài trợ ẩn danh' ELSE dn.name END";
$sum    = (float)qv("SELECT COALESCE(SUM(d.amount),0) $from $where", $p);
$donors = qa("SELECT $name AS name, COUNT(*) AS cnt, SUM(d.amount) AS total $from $where GROUP BY dn.id, dn.is_anonymous, dn.name ORDER BY total DESC", $p);
[$rows, $total, $pg, $pages] = paginate("SELECT COUNT(*) $from $where",
    "SELECT d.received_date, d.content, d.amount, $name AS donor_name, p.name AS program_name $from $where ORDER BY d.received_date DESC, d.id DESC", $p, 15);
$title = 'Tài trợ';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head"><h1>Nhà tài trợ &amp; khoản đóng góp</h1></div>
<?php filter_bar($f, ['q' => true]); ?>
<p class="muted"><?= $total ?> khoản · Tổng: <strong><?= e(money($sum)) ?></strong> (chỉ gồm các khoản đã nhận)</p>

<section class="card"><h2>Danh sách nhà tài trợ</h2><div class="table-wrap"><table><thead><tr><th>Nhà tài trợ</th><th class="num">Số lần đóng góp</th><th class="num">Tổng đóng góp</th></tr></thead><tbody>
<?php foreach ($donors as $r): ?><tr><td><?= e($r['name']) ?></td><td class="num"><?= (int)$r['cnt'] ?></td><td class="num"><?= e(money($r['total'])) ?></td></tr><?php endforeach; ?>
<?php if (!$donors): ?><tr><td colspan="3" class="empty">Không có dữ liệu phù hợp.</td></tr><?php endif; ?></tbody></table></div></section>

<section class="card"><h2>Các khoản đóng góp</h2><div class="table-wrap"><table><thead><tr><th>Ngày nhận</th><th>Nhà tài trợ</th><th>Nội dung</th><th>Chương trình</th><th class="num">Số tiền</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e(fdate($r['received_date'])) ?></td><td><?= e($r['donor_name']) ?></td><td><?= e($r['content']) ?></td><td><?= e($r['program_name'] ?? '—') ?></td><td class="num"><?= e(money($r['amount'])) ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="5" class="empty">Không có dữ liệu phù hợp.</td></tr><?php endif; ?></tbody></table></div><?= pager_html($pg, $pages) ?></section>
<?php include __DIR__ . '/includes/footer.php'; ?>
