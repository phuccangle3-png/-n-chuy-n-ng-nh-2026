<?php
require __DIR__ . '/../includes/functions.php';
require_admin();
require __DIR__ . '/../includes/crud.php';
crud_run([
    'title' => 'Sinh viên nhận học bổng', 'page' => 'awards', 'table' => 'awards',
    'select' => 'SELECT a.id, a.amount, a.award_date, a.status, s.code AS scode, s.name AS sname, p.name AS pname
                 FROM awards a JOIN students s ON s.id=a.student_id JOIN programs p ON p.id=a.program_id',
    'search' => ['s.code', 's.name', 'p.name'], 'order' => 'a.award_date DESC, a.id DESC',
    'fields' => [
        ['k' => 'student_id', 'l' => 'Sinh viên', 't' => 'select', 'req' => 1, 'opts' => "SELECT id, CONCAT(code, ' - ', name) FROM students ORDER BY name"],
        ['k' => 'program_id', 'l' => 'Chương trình', 't' => 'select', 'req' => 1, 'opts' => "SELECT id, CONCAT(name, ' (', program_year, ')') FROM programs ORDER BY program_year DESC, name"],
        ['k' => 'amount', 'l' => 'Số tiền học bổng (VNĐ) – để trống nếu trao trực tiếp', 't' => 'money', 'zero' => true, 'empty' => 0],
        ['k' => 'award_date', 'l' => 'Ngày trao', 't' => 'date', 'req' => 1, 'def' => date('Y-m-d')],
        ['k' => 'status', 'l' => 'Trạng thái', 't' => 'select', 'req' => 1, 'opts' => ST_AWARD, 'def' => 'phe_duyet'],
    ],
    'cols' => [['Mã SV', 'scode'], ['Họ tên', 'sname'], ['Chương trình', 'pname'], ['Ngày trao', 'award_date', 'date'],
               ['Trạng thái', 'status', 'badge', ST_AWARD], ['Số tiền', 'amount', 'fn', function ($r) { return e(award_money($r['amount'])); }]],
    'validate' => function ($d, $id) {
        if (qv('SELECT COUNT(*) FROM awards WHERE student_id=? AND program_id=? AND id<>?', [$d['student_id'], $d['program_id'], $id]))
            return ['Sinh viên này đã có học bổng ở chương trình này.'];
        $slots = (int)qv('SELECT slots FROM programs WHERE id=?', [$d['program_id']]);
        if ($slots > 0 && (int)qv('SELECT COUNT(*) FROM awards WHERE program_id=? AND id<>?', [$d['program_id'], $id]) >= $slots)
            return ['Chương trình này đã trao đủ ' . $slots . ' suất học bổng.'];
        return [];
    },
]);
