<?php
require __DIR__ . '/../includes/functions.php';
require_admin();
require __DIR__ . '/../includes/crud.php';
crud_run([
    'title' => 'Sinh viên', 'page' => 'students', 'table' => 'students',
    'select' => 'SELECT s.id, s.code, s.name, s.faculty, s.class_name, s.email FROM students s',
    'search' => ['s.code', 's.name', 's.faculty', 's.class_name'], 'order' => 's.name',
    'fields' => [
        ['k' => 'code', 'l' => 'Mã sinh viên', 't' => 'text', 'req' => 1, 'max' => 20],
        ['k' => 'name', 'l' => 'Họ và tên', 't' => 'text', 'req' => 1, 'max' => 100],
        ['k' => 'faculty', 'l' => 'Khoa', 't' => 'text', 'max' => 100],
        ['k' => 'class_name', 'l' => 'Lớp', 't' => 'text', 'max' => 50],
        ['k' => 'email', 'l' => 'Email', 't' => 'email'],
    ],
    'cols' => [['Mã SV', 'code'], ['Họ tên', 'name'], ['Khoa', 'faculty'], ['Lớp', 'class_name'], ['Email (chỉ quản trị thấy)', 'email']],
    'validate' => function ($d, $id) {
        return qv('SELECT COUNT(*) FROM students WHERE code=? AND id<>?', [$d['code'], $id]) ? ['Mã sinh viên đã tồn tại.'] : [];
    },
    'can_delete' => function ($id) {
        return qv('SELECT COUNT(*) FROM awards WHERE student_id=?', [$id]) ? 'Sinh viên này đã nhận học bổng, không thể xóa.' : null;
    },
]);
