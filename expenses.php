<?php
$base = ''; $area = 'public'; $active = 'expenses';
require __DIR__ . '/includes/functions.php';
$f = read_filters();
$from = 'FROM expenses x LEFT JOIN programs p ON p.id=x.program_id';
$w = ['1=1']; $p = [];
if ($f['year']) { $w[] = 'YEAR(x.expense_date)=?'; $p[] = $f['year']; }
if ($f['prog']) { $w[] = 'x.program_id=?'; $p[] = $f['prog']; }
if ($f['q'] !== '') { $w[] = '(x.content LIKE ? OR p.name LIKE ?)'; $l = '%' . $f['q'] . '%'; array_push($p, $l, $l); }
$where = ' WHERE ' . implode(' AND ', $w);
$sum = (float)qv("SELECT COALESCE(SUM(x.amount),0) $from $where", $p);
[$rows, $total, $pg, $pages] = paginate("SELECT COUNT(*) $from $where",
    "SELECT x.expense_date, x.content, x.amount, p.name AS program_name $from $where ORDER BY x.expense_date DESC, x.id DESC", $p, 15);
$title = 'Chi tiêu';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head"><h1>Các khoản chi</h1></div>
<?php filter_bar($f, ['q' => true]); ?>
<p class="muted"><?= $total ?> khoản · Tổng: <strong><?= e(money($sum)) ?></strong></p>
<div class="table-wrap"><table><thead><tr><th>Ngày chi</th><th>Nội dung</th><th>Chương trình</th><th class="num">Số tiền</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e(fdate($r['expense_date'])) ?></td><td><?= e($r['content']) ?></td><td><?= e($r['program_name'] ?? 'Chi chung') ?></td><td class="num"><?= e(money($r['amount'])) ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="4" class="empty">Không có dữ liệu phù hợp.</td></tr><?php endif; ?></tbody></table></div>
<?= pager_html($pg, $pages) ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
