<?php
require __DIR__ . '/../includes/functions.php';
require_admin();
require __DIR__ . '/../includes/crud.php';
crud_run([
    'title' => 'Nhà tài trợ', 'page' => 'donors', 'table' => 'donors',
    'select' => "SELECT d.id, d.code, d.name, d.sdt, d.email, d.is_anonymous,
                 COALESCE((SELECT SUM(x.amount) FROM donations x WHERE x.donor_id=d.id AND x.status='da_nhan'),0) AS total FROM donors d",
    'search' => ['d.code', 'd.name', 'd.sdt', 'd.email'], 'order' => 'd.name',
    'fields' => [
        ['k' => 'code', 'l' => 'Mã nhà tài trợ', 't' => 'text', 'req' => 1, 'max' => 20],
        ['k' => 'name', 'l' => 'Tên nhà tài trợ', 't' => 'text', 'req' => 1],
        ['k' => 'sdt', 'l' => 'Số điện thoại', 't' => 'text', 'max' => 20],
        ['k' => 'email', 'l' => 'Email liên hệ', 't' => 'email'],
        ['k' => 'is_anonymous', 'l' => 'Hiển thị ở trang công khai', 't' => 'select', 'req' => 1, 'opts' => [0 => 'Hiện tên', 1 => 'Ẩn danh'], 'def' => 0],
        ['k' => 'note', 'l' => 'Ghi chú nội bộ', 't' => 'textarea'],
    ],
    'cols' => [['Mã', 'code'], ['Tên', 'name'], ['Số điện thoại', 'sdt'], ['Email', 'email'], ['Công khai', 'is_anonymous', 'badge', [0 => 'Hiện tên', 1 => 'Ẩn danh']], ['Đã tài trợ', 'total', 'money']],
    'validate' => function ($d, $id) {
        if ($d['sdt'] !== '' && $d['sdt'] !== null && !valid_phone(clean_phone($d['sdt']))) return ['Số điện thoại không hợp lệ (VD: 0901234567).'];
        return qv('SELECT COUNT(*) FROM donors WHERE code=? AND id<>?', [$d['code'], $id]) ? ['Mã nhà tài trợ đã tồn tại.'] : [];
    },
    'can_delete' => function ($id) {
        return qv('SELECT COUNT(*) FROM donations WHERE donor_id=?', [$id]) ? 'Nhà tài trợ này đã có khoản tài trợ, không thể xóa.' : null;
    },
]);
