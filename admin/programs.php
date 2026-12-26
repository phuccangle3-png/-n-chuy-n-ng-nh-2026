<?php
require __DIR__ . '/../includes/functions.php';
require_admin();
require __DIR__ . '/../includes/crud.php';
crud_run([
    'title' => 'Chương trình học bổng', 'page' => 'programs', 'table' => 'programs',
    'select' => 'SELECT p.id, p.name, p.program_year, p.start_date, p.end_date, p.slots, p.status, (SELECT COUNT(*) FROM awards a WHERE a.program_id=p.id) AS awarded FROM programs p',
    'search' => ['p.name', 'p.conditions', 'p.program_year'], 'order' => 'p.program_year DESC, p.name',
    'fields' => [
        ['k' => 'name', 'l' => 'Tên chương trình', 't' => 'text', 'req' => 1],
        ['k' => 'program_year', 'l' => 'Năm', 't' => 'number', 'req' => 1, 'min' => 2000, 'max' => 2100, 'def' => (int)date('Y')],
        ['k' => 'conditions', 'l' => 'Điều kiện xét nhận', 't' => 'textarea'],
        ['k' => 'start_date', 'l' => 'Ngày bắt đầu', 't' => 'date'],
        ['k' => 'end_date', 'l' => 'Ngày kết thúc', 't' => 'date'],
        ['k' => 'slots', 'l' => 'Số lượng suất học bổng', 't' => 'number', 'req' => 1, 'min' => 1, 'max' => 100000],
        ['k' => 'status', 'l' => 'Trạng thái triển khai', 't' => 'select', 'req' => 1, 'opts' => ST_PROGRAM, 'def' => 'dang_trien_khai'],
    ],
    'cols' => [['Tên chương trình', 'name'], ['Năm', 'program_year'], ['Bắt đầu', 'start_date', 'date'], ['Kết thúc', 'end_date', 'date'],
               ['Số suất', 'slots', 'fn', function ($r) { return (int)$r['slots'] > 0 ? (int)$r['awarded'] . '/' . (int)$r['slots'] : '<span class="muted">Chưa nhập</span>'; }],
               ['Trạng thái', 'status', 'badge', ST_PROGRAM]],
    'validate' => function ($d, $id) {
        $e = [];
        if ($d['start_date'] && $d['end_date'] && $d['end_date'] < $d['start_date']) $e[] = 'Ngày kết thúc phải sau ngày bắt đầu.';
        if ($id && $d['slots'] !== null && ($n = (int)qv('SELECT COUNT(*) FROM awards WHERE program_id=?', [$id])) > $d['slots'])
            $e[] = 'Số suất không được nhỏ hơn số sinh viên đã nhận học bổng (' . $n . ').';
        return $e;
    },
    'can_delete' => function ($id) {
        return qv('SELECT COUNT(*) FROM awards WHERE program_id=?', [$id]) ? 'Chương trình đã có sinh viên nhận học bổng, không thể xóa.' : null;
    },
]);
