<?php
/* Bộ xử lý thêm / sửa / xóa / tìm kiếm / phân trang dùng chung cho các trang quản trị.
   Mỗi trang chỉ cần khai báo cấu hình rồi gọi crud_run($cfg). */

function crud_opts(array $f): array {
    if (!isset($f['opts'])) return [];
    return is_array($f['opts']) ? $f['opts'] : q($f['opts'])->fetchAll(PDO::FETCH_KEY_PAIR);
}

// Đọc và kiểm tra dữ liệu từ form. Trả về [dữ liệu, giá trị gốc để hiển thị lại, danh sách lỗi].
function crud_collect(array $c): array {
    $data = []; $vals = []; $err = [];
    foreach ($c['fields'] as $f) {
        $k = $f['k']; $t = $f['t']; $l = $f['l'];
        $raw = (isset($_POST[$k]) && is_string($_POST[$k])) ? trim($_POST[$k]) : '';
        $vals[$k] = $raw;
        if ($raw === '') {
            if (!empty($f['req'])) $err[] = 'Vui lòng nhập: ' . $l . '.';
            $data[$k] = in_array($t, ['text', 'textarea', 'email'], true) ? '' : ($f['empty'] ?? null);
            continue;
        }
        $data[$k] = null;
        switch ($t) {
            case 'money':
                if (!ctype_digit($raw) || strlen($raw) > 13 || (empty($f['zero']) && (int)$raw <= 0)) $err[] = $l . ' phải là số nguyên ' . (empty($f['zero']) ? 'dương' : 'không âm') . '.';
                else $data[$k] = (int)$raw;
                break;
            case 'number':
                if (!ctype_digit($raw) || (int)$raw < $f['min'] || (int)$raw > $f['max']) $err[] = $l . ' không hợp lệ (từ ' . $f['min'] . ' đến ' . $f['max'] . ').';
                else $data[$k] = (int)$raw;
                break;
            case 'email':
                if (!filter_var($raw, FILTER_VALIDATE_EMAIL)) $err[] = $l . ' không đúng định dạng.';
                else $data[$k] = $raw;
                break;
            case 'date':
                $d = DateTime::createFromFormat('Y-m-d', $raw);
                if (!$d || $d->format('Y-m-d') !== $raw) $err[] = $l . ' không hợp lệ.';
                else $data[$k] = $raw;
                break;
            case 'select':
                if (!array_key_exists($raw, crud_opts($f))) $err[] = $l . ': giá trị chọn không hợp lệ.';
                else $data[$k] = $raw;
                break;
            default:
                if (mb_strlen($raw) > ($f['max'] ?? ($t === 'textarea' ? 2000 : 150))) $err[] = $l . ' quá dài.';
                else $data[$k] = $raw;
        }
    }
    return [$data, $vals, $err];
}

// Lưu bản ghi. Trả về [lỗi[], giá trị gốc].
function crud_save(array $c, int $id): array {
    if (isset($c['prepare'])) ($c['prepare'])();
    [$data, $vals, $err] = crud_collect($c);
    if (!$err && isset($c['validate'])) $err = ($c['validate'])($data, $id);
    if ($err) return [$err, $vals];
    try {
        if ($id) {
            $set = implode(',', array_map(function ($k) { return '`' . $k . '`=?'; }, array_keys($data)));
            q('UPDATE `' . $c['table'] . '` SET ' . $set . ' WHERE id=?', array_merge(array_values($data), [$id]));
            $act = 'Sửa';
        } else {
            $cols  = implode(',', array_map(function ($k) { return '`' . $k . '`'; }, array_keys($data)));
            $marks = implode(',', array_fill(0, count($data), '?'));
            q('INSERT INTO `' . $c['table'] . '` (' . $cols . ') VALUES (' . $marks . ')', array_values($data));
            $id = (int)db()->lastInsertId();
            $act = 'Thêm';
        }
    } catch (PDOException $e) {
        return [['Không lưu được: dữ liệu bị trùng hoặc vi phạm ràng buộc.'], $vals];
    }
    log_action($act, $c['table'], $id, json_encode($data, JSON_UNESCAPED_UNICODE));
    flash_set('ok', $act === 'Thêm' ? 'Đã thêm mới.' : 'Đã cập nhật.');
    return [[], $vals];
}

function crud_delete(array $c, int $id): void {
    if (!q1('SELECT id FROM `' . $c['table'] . '` WHERE id=?', [$id])) { flash_set('err', 'Bản ghi không tồn tại.'); return; }
    if (isset($c['can_delete']) && ($m = ($c['can_delete'])($id))) { flash_set('err', $m); return; }
    try {
        q('DELETE FROM `' . $c['table'] . '` WHERE id=?', [$id]);
        log_action('Xóa', $c['table'], $id);
        flash_set('ok', 'Đã xóa bản ghi.');
    } catch (PDOException $e) {
        flash_set('err', 'Không thể xóa vì bản ghi đang được sử dụng ở nơi khác.');
    }
}

function crud_field_html(array $f, $val): string {
    $id = 'f_' . $f['k']; $t = $f['t']; $k = e($f['k']);
    if ($t === 'textarea') $c = '<textarea id="' . $id . '" name="' . $k . '" rows="3">' . e($val) . '</textarea>';
    elseif ($t === 'select') {
        $c = '<select id="' . $id . '" name="' . $k . '"><option value="">— Chọn —</option>';
        foreach (crud_opts($f) as $ok => $ov) $c .= '<option value="' . e($ok) . '"' . ((string)$ok === (string)$val && $val !== '' ? ' selected' : '') . '>' . e($ov) . '</option>';
        $c .= '</select>';
    }
    elseif ($t === 'money') $c = '<input id="' . $id . '" name="' . $k . '" type="number" min="' . (empty($f['zero']) ? 1 : 0) . '" step="1" inputmode="numeric" value="' . e($val) . '" placeholder="VD: 5000000">';
    elseif ($t === 'number') $c = '<input id="' . $id . '" name="' . $k . '" type="number" min="' . (int)$f['min'] . '" max="' . (int)$f['max'] . '" value="' . e($val) . '">';
    else $c = '<input id="' . $id . '" name="' . $k . '" type="' . e($t) . '" value="' . e($val) . '" maxlength="' . (int)($f['max'] ?? 150) . '">';
    return '<div class="field"><label for="' . $id . '">' . e($f['l']) . (!empty($f['req']) ? ' <span class="req">*</span>' : '') . '</label>' . $c . '</div>';
}

function crud_cell(array $col, array $r): string {
    $type = $col[2] ?? 'text';
    $v = ($col[1] !== null && isset($r[$col[1]])) ? $r[$col[1]] : '';
    switch ($type) {
        case 'money': return '<td class="num">' . e(money($v)) . '</td>';
        case 'date':  return '<td>' . e(fdate($v)) . '</td>';
        case 'badge': return '<td>' . badge($col[3], $v) . '</td>';
        case 'fn':    return '<td>' . ($col[3])($r) . '</td>';
        default:      return '<td>' . e($v) . '</td>';
    }
}

function crud_run(array $c): void {
    $page = $c['page'];
    $form = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_ok()) { flash_set('err', 'Phiên làm việc đã hết hạn. Vui lòng thử lại.'); redirect($page . '.php'); }
        $action = (string)($_POST['action'] ?? ''); $id = (int)($_POST['id'] ?? 0);
        if ($action === 'delete') { crud_delete($c, $id); redirect($page . '.php'); }
        if ($action === 'save') {
            [$err, $vals] = crud_save($c, $id);
            if (!$err) redirect($page . '.php');
            $form = ['id' => $id, 'values' => $vals, 'errors' => $err];
        }
    } elseif (isset($_GET['new'])) {
        $form = ['id' => 0, 'values' => [], 'errors' => []];
    } elseif (isset($_GET['edit'])) {
        $id = (int)$_GET['edit'];
        $row = q1('SELECT * FROM `' . $c['table'] . '` WHERE id=?', [$id]);
        if (!$row) { flash_set('err', 'Không tìm thấy bản ghi.'); redirect($page . '.php'); }
        $form = ['id' => $id, 'values' => $row, 'errors' => []];
    }

    $kw = gstr('q'); $where = ''; $params = [];
    if ($kw !== '' && !empty($c['search'])) {
        $parts = [];
        foreach ($c['search'] as $col) { $parts[] = $col . ' LIKE ?'; $params[] = '%' . $kw . '%'; }
        $where = ' WHERE (' . implode(' OR ', $parts) . ')';
    }
    [$rows, $total, $pg, $pages] = paginate('SELECT COUNT(*) FROM (' . $c['select'] . $where . ') x', $c['select'] . $where . ' ORDER BY ' . $c['order'], $params, 15);

    $base = '../'; $area = 'admin'; $active = $page; $title = $c['title'];
    include __DIR__ . '/header.php';
    echo '<div class="page-head"><h1>' . e($c['title']) . '</h1>' . ($form ? '' : '<a class="btn" href="' . e($page) . '.php?new=1">+ Thêm mới</a>') . '</div>';
    if ($form) {
        echo '<section class="card"><h2>' . ($form['id'] ? 'Sửa bản ghi' : 'Thêm mới') . '</h2>';
        foreach ($form['errors'] as $m) echo '<div class="alert alert-err">' . e($m) . '</div>';
        echo '<form method="post" class="form-grid">' . csrf_field() . '<input type="hidden" name="action" value="save"><input type="hidden" name="id" value="' . (int)$form['id'] . '">';
        if (isset($c['form_top'])) ($c['form_top'])();
        foreach ($c['fields'] as $f) {
            $v = $form['values'][$f['k']] ?? ($f['def'] ?? '');
            echo crud_field_html($f, $v === null ? '' : $v);
        }
        echo '<div class="form-actions"><button class="btn" type="submit">Lưu</button><a class="btn btn-light" href="' . e($page) . '.php">Hủy</a></div></form></section>';
    }
    echo '<form class="search-bar no-print" method="get"><input type="search" name="q" value="' . e($kw) . '" placeholder="Tìm kiếm..."><button class="btn" type="submit">Tìm</button>'
        . ($kw !== '' ? '<a class="btn btn-light" href="' . e($page) . '.php">Xóa tìm</a>' : '') . '</form>';
    echo '<p class="muted">' . $total . ' bản ghi</p><div class="table-wrap"><table><thead><tr>';
    foreach ($c['cols'] as $col) echo '<th' . (($col[2] ?? '') === 'money' ? ' class="num"' : '') . '>' . e($col[0]) . '</th>';
    echo '<th class="no-print"></th></tr></thead><tbody>';
    if (!$rows) echo '<tr><td colspan="' . (count($c['cols']) + 1) . '" class="empty">Chưa có dữ liệu.</td></tr>';
    foreach ($rows as $r) {
        echo '<tr>';
        foreach ($c['cols'] as $col) echo crud_cell($col, $r);
        echo '<td class="actions no-print"><a class="btn btn-sm btn-light" href="' . e($page) . '.php?edit=' . (int)$r['id'] . '">Sửa</a> '
            . '<form class="inline-form" method="post" data-confirm="Bạn chắc chắn muốn xóa bản ghi này?">' . csrf_field()
            . '<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="btn btn-sm btn-danger" type="submit">Xóa</button></form></td></tr>';
    }
    echo '</tbody></table></div>' . pager_html($pg, $pages);
    include __DIR__ . '/footer.php';
}
