<?php
require __DIR__ . '/../includes/functions.php';
require_admin();
require __DIR__ . '/../includes/crud.php';
// Người nộp hồ sơ xét học bổng (đang chờ duyệt hoặc đã duyệt)
$people = [];
foreach (qa("SELECT a.id, a.program_id, a.status, u.full_name, u.class_name FROM applications a JOIN user_accounts u ON u.id=a.user_id
             WHERE a.status IN ('cho_duyet','da_duyet') ORDER BY a.status, u.full_name") as $a) $people[$a['id']] = $a;

crud_run([
    'prepare' => function () use ($people) {
        if (($_POST['kind'] ?? '') !== 'person') return;
        $a = $people[(int)($_POST['app_id'] ?? 0)] ?? null;
        $_POST['content'] = $a ? mb_substr('Học bổng: ' . $a['full_name'] . ($a['class_name'] !== '' ? ' - Lớp ' . $a['class_name'] : ''), 0, 255) : '';
        if ($a) $_POST['program_id'] = (string)$a['program_id'];
    },
    'form_top' => function () use ($people) {
        $kind = ($_POST['kind'] ?? '') ?: (isset($_GET['edit']) ? 'print' : 'person'); ?>
        <div class="field"><label>Loại khoản chi</label>
          <select name="kind" id="kind"><option value="person">Chi cho người nhận</option><option value="print"<?= $kind === 'print' ? ' selected' : '' ?>>Chi phí in ấn / chi khác</option></select></div>
        <div class="field" id="who"><label>Người nhận (họ tên - lớp)</label>
          <select name="app_id"><option value="">— Chọn —</option><?php foreach ($people as $id => $a): ?><option value="<?= (int)$id ?>"<?= (int)($_POST['app_id'] ?? 0) === (int)$id ? ' selected' : '' ?>><?= e($a['full_name'] . ' - ' . ($a['class_name'] ?: 'chưa có lớp') . ($a['status'] === 'cho_duyet' ? ' (chờ duyệt)' : ' (đã duyệt)')) ?></option><?php endforeach; ?></select></div>
        <script>
        document.addEventListener('DOMContentLoaded', function () {
          var k = document.getElementById('kind'), who = document.getElementById('who');
          function show() {
            var person = k.value === 'person';
            who.hidden = !person;
            ['f_content', 'f_program_id'].forEach(function (i) { document.getElementById(i).closest('.field').hidden = person; });
          }
          k.addEventListener('change', show); show();
        });
        </script>
    <?php },
    'title' => 'Khoản chi', 'page' => 'expenses', 'table' => 'expenses',
    'select' => 'SELECT x.id, x.amount, x.expense_date, x.content, p.name AS program_name FROM expenses x LEFT JOIN programs p ON p.id=x.program_id',
    'search' => ['x.content', 'p.name'], 'order' => 'x.expense_date DESC, x.id DESC',
    'fields' => [
        ['k' => 'program_id', 'l' => 'Chương trình liên quan (để trống nếu là chi chung)', 't' => 'select', 'opts' => "SELECT id, CONCAT(name, ' (', program_year, ')') FROM programs ORDER BY program_year DESC, name"],
        ['k' => 'amount', 'l' => 'Số tiền (VNĐ)', 't' => 'money', 'req' => 1],
        ['k' => 'expense_date', 'l' => 'Ngày chi', 't' => 'date', 'req' => 1, 'def' => date('Y-m-d')],
        ['k' => 'content', 'l' => 'Nội dung chi', 't' => 'text', 'req' => 1, 'max' => 255],
    ],
    'cols' => [['Ngày chi', 'expense_date', 'date'], ['Nội dung', 'content'], ['Chương trình', 'program_name', 'fn', function ($r) { return e($r['program_name'] ?? 'Chi chung'); }], ['Số tiền', 'amount', 'money']],
    'validate' => function ($d, $id) {   // không cho chi vượt số dư (S = T − C)
        $t = totals();
        $old = $id ? (float)qv('SELECT amount FROM expenses WHERE id=?', [$id]) : 0.0;
        $avail = $t['T'] - ($t['C'] - $old);
        return $d['amount'] > $avail ? ['Số tiền chi vượt quá số dư khả dụng (' . money($avail) . ').'] : [];
    },
]);
