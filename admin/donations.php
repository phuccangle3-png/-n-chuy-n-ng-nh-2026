<?php
require __DIR__ . '/../includes/functions.php';
require_admin();
require __DIR__ . '/../includes/crud.php';
crud_run([
    'title' => 'Khoản tài trợ', 'page' => 'donations', 'table' => 'donations',
    'select' => 'SELECT d.id, d.amount, d.received_date, d.content, d.status, dn.code AS donor_code, dn.name AS donor_name, p.name AS program_name
                 FROM donations d JOIN donors dn ON dn.id=d.donor_id LEFT JOIN programs p ON p.id=d.program_id',
    'search' => ['dn.name', 'dn.code', 'd.content', 'p.name'], 'order' => 'd.received_date DESC, d.id DESC',
    'fields' => [
        ['k' => 'donor_id', 'l' => 'Nhà tài trợ', 't' => 'select', 'req' => 1, 'opts' => "SELECT id, CONCAT(code, ' - ', name) FROM donors ORDER BY name"],
        ['k' => 'program_id', 'l' => 'Chương trình liên quan (nếu có)', 't' => 'select', 'opts' => "SELECT id, CONCAT(name, ' (', program_year, ')') FROM programs ORDER BY program_year DESC, name"],
        ['k' => 'amount', 'l' => 'Số tiền (VNĐ)', 't' => 'money', 'req' => 1],
        ['k' => 'received_date', 'l' => 'Ngày nhận', 't' => 'date', 'req' => 1, 'def' => date('Y-m-d')],
        ['k' => 'content', 'l' => 'Nội dung', 't' => 'text', 'max' => 255],
        ['k' => 'status', 'l' => 'Trạng thái (chỉ "Đã nhận" được tính vào số dư)', 't' => 'select', 'req' => 1, 'opts' => ST_DONATION, 'def' => 'da_nhan'],
    ],
    'cols' => [['Ngày nhận', 'received_date', 'date'], ['Nhà tài trợ', 'donor_name'], ['Chương trình', 'program_name'], ['Nội dung', 'content'],
               ['Trạng thái', 'status', 'badge', ST_DONATION], ['Số tiền', 'amount', 'money']],
]);
