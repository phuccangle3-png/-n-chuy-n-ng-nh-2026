<?php
require __DIR__ . '/../includes/functions.php';
require_admin();
$me = admin_user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { flash_set('err', 'Phiên làm việc đã hết hạn. Vui lòng thử lại.'); redirect('accounts.php'); }
    $a = (string)($_POST['action'] ?? ''); $id = (int)($_POST['id'] ?? 0);
    // Quản lý chỉ được đổi mật khẩu của chính mình
    if (my_role() !== 'admin' && $a !== 'change_my_password') { flash_set('err', 'Bạn không có quyền thực hiện thao tác này.'); redirect('accounts.php'); }
    $pw = (string)($_POST['password'] ?? '');
    if ($a === 'change_my_password') {
        $old = (string)($_POST['old'] ?? ''); $new = (string)($_POST['new'] ?? ''); $new2 = (string)($_POST['new2'] ?? '');
        $row = q1('SELECT password FROM admins WHERE id=?', [$me['id']]);
        if (!$row || !password_matches($old, $row['password'])) flash_set('err', 'Mật khẩu hiện tại không đúng.');
        elseif (mb_strlen($new) < 6) flash_set('err', 'Mật khẩu mới tối thiểu 6 ký tự.');
        elseif ($new !== $new2) flash_set('err', 'Nhập lại mật khẩu mới không khớp.');
        elseif ($new === DEFAULT_ADMIN_PASSWORD) flash_set('err', 'Không được dùng lại mật khẩu mặc định.');
        else { q('UPDATE admins SET password=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $me['id']]); log_action('Đổi mật khẩu', 'admins', $me['id']); flash_set('ok', 'Đã đổi mật khẩu của bạn.'); }
    } elseif ($a === 'add') {
        $u = trim((string)($_POST['username'] ?? '')); $n = trim((string)($_POST['full_name'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $u)) flash_set('err', 'Tên đăng nhập 3–50 ký tự: chữ, số, dấu . _ -');
        elseif (mb_strlen($n) > 100) flash_set('err', 'Họ tên quá dài.');
        elseif (mb_strlen($pw) < 6) flash_set('err', 'Mật khẩu tối thiểu 6 ký tự.');
        elseif (qv('SELECT COUNT(*) FROM admins WHERE username=?', [$u])) flash_set('err', 'Tên đăng nhập đã tồn tại.');
        else {
            $role = isset(ROLES[$_POST['role'] ?? '']) ? $_POST['role'] : 'hocbong';
            q('INSERT INTO admins (username, password, full_name, role) VALUES (?,?,?,?)', [$u, password_hash($pw, PASSWORD_DEFAULT), $n, $role]);
            log_action('Thêm', 'admins', (int)db()->lastInsertId(), $u); flash_set('ok', 'Đã thêm tài khoản ' . $u . '.');
        }
    } elseif ($a === 'reset') {
        if (mb_strlen($pw) < 6) flash_set('err', 'Mật khẩu mới tối thiểu 6 ký tự.');
        elseif (!qv('SELECT COUNT(*) FROM admins WHERE id=?', [$id])) flash_set('err', 'Tài khoản không tồn tại.');
        else { q('UPDATE admins SET password=? WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $id]); log_action('Đặt lại mật khẩu', 'admins', $id); flash_set('ok', 'Đã đặt lại mật khẩu.'); }
    } elseif ($a === 'toggle') {
        if ($id === $me['id']) flash_set('err', 'Bạn không thể tự khóa tài khoản của mình.');
        else { q('UPDATE admins SET active=1-active WHERE id=?', [$id]); log_action('Khóa/mở khóa', 'admins', $id); flash_set('ok', 'Đã cập nhật trạng thái tài khoản.'); }
    } elseif ($a === 'delete') {
        if ($id === $me['id']) flash_set('err', 'Bạn không thể tự xóa tài khoản của mình.');
        else { q('DELETE FROM admins WHERE id=?', [$id]); log_action('Xóa', 'admins', $id); flash_set('ok', 'Đã xóa tài khoản.'); }
    } elseif ($a === 'user_add') {
        $u = trim((string)($_POST['username'] ?? '')); $n = trim((string)($_POST['full_name'] ?? ''));
        $code = trim((string)($_POST['student_code'] ?? '')); $fa = trim((string)($_POST['faculty'] ?? ''));
        $cl = trim((string)($_POST['class_name'] ?? '')); $em = trim((string)($_POST['email'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $u)) flash_set('err', 'Tên đăng nhập 3–50 ký tự: chữ, số, dấu . _ -');
        elseif ($n === '' || mb_strlen($n) > 100) flash_set('err', 'Họ tên bắt buộc, tối đa 100 ký tự.');
        elseif (!preg_match('/^[A-Za-z0-9]{4,20}$/', $code)) flash_set('err', 'Mã sinh viên 4–20 ký tự chữ hoặc số.');
        elseif (mb_strlen($fa) > 100 || mb_strlen($cl) > 50) flash_set('err', 'Khoa hoặc lớp quá dài.');
        elseif ($em !== '' && (mb_strlen($em) > 150 || !filter_var($em, FILTER_VALIDATE_EMAIL))) flash_set('err', 'Email không hợp lệ.');
        elseif (mb_strlen($pw) < 6) flash_set('err', 'Mật khẩu tối thiểu 6 ký tự.');
        elseif (qv('SELECT COUNT(*) FROM user_accounts WHERE username=?', [$u])) flash_set('err', 'Tên đăng nhập đã tồn tại.');
        elseif (qv('SELECT COUNT(*) FROM user_accounts WHERE student_code=?', [$code])) flash_set('err', 'Mã sinh viên này đã có tài khoản.');
        else {
            q('INSERT INTO user_accounts (username, password, full_name, student_code, faculty, class_name, email) VALUES (?,?,?,?,?,?,?)',
              [$u, password_hash($pw, PASSWORD_DEFAULT), $n, $code, $fa, $cl, $em]);
            log_action('Thêm', 'user_accounts', (int)db()->lastInsertId(), $u); flash_set('ok', 'Đã thêm tài khoản người dùng ' . $u . '.');
        }
    } elseif ($a === 'user_reset') {
        if (mb_strlen($pw) < 6) flash_set('err', 'Mật khẩu mới tối thiểu 6 ký tự.');
        elseif (!qv('SELECT COUNT(*) FROM user_accounts WHERE id=?', [$id])) flash_set('err', 'Tài khoản không tồn tại.');
        else { q('UPDATE user_accounts SET password=? WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $id]); log_action('Đặt lại mật khẩu', 'user_accounts', $id); flash_set('ok', 'Đã đặt lại mật khẩu người dùng.'); }
    } elseif ($a === 'user_email') {
        $em = trim((string)($_POST['email'] ?? ''));
        if ($em === '' || mb_strlen($em) > 150 || !filter_var($em, FILTER_VALIDATE_EMAIL)) flash_set('err', 'Email không hợp lệ.');
        else { q('UPDATE user_accounts SET email=? WHERE id=?', [$em, $id]); log_action('Cập nhật email', 'user_accounts', $id); flash_set('ok', 'Đã cập nhật email người dùng.'); }
    } elseif ($a === 'user_toggle') {
        q('UPDATE user_accounts SET active=1-active WHERE id=?', [$id]); log_action('Khóa/mở khóa', 'user_accounts', $id); flash_set('ok', 'Đã cập nhật trạng thái tài khoản người dùng.');
    } elseif ($a === 'user_delete') {
        q('DELETE FROM user_accounts WHERE id=?', [$id]); log_action('Xóa', 'user_accounts', $id); flash_set('ok', 'Đã xóa tài khoản người dùng và các hồ sơ của họ.');
    }
    redirect('accounts.php');
}
$list = qa('SELECT id, username, full_name, role, active, last_login FROM admins ORDER BY username');
$ulist = qa('SELECT u.id, u.username, u.full_name, u.student_code, u.faculty, u.email, u.active, u.last_login,
                    (SELECT COUNT(*) FROM applications a WHERE a.user_id = u.id) AS apps
             FROM user_accounts u ORDER BY u.username');
$base = '../'; $area = 'admin'; $active = 'accounts'; $title = 'Tài khoản';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1>Quản lý tài khoản</h1></div>
<?php if (my_role() === 'admin'): ?>
<section class="card"><h2>Danh sách tài khoản quản trị</h2><div class="table-wrap"><table><thead><tr><th>Tên đăng nhập</th><th>Họ tên</th><th>Trạng thái</th><th>Đăng nhập gần nhất</th><th>Đặt lại mật khẩu</th><th></th></tr></thead><tbody>
<?php foreach ($list as $r): $self = (int)$r['id'] === $me['id']; ?>
  <tr><td><?= e($r['username']) ?><?= $self ? ' <span class="badge badge-info">Bạn</span>' : '' ?></td><td><?= e($r['full_name']) ?><br><span class="muted"><?= e(ROLES[$r['role']] ?? $r['role']) ?></span></td>
    <td><?= (int)$r['active'] ? '<span class="badge badge-ok">Hoạt động</span>' : '<span class="badge">Đã khóa</span>' ?></td>
    <td><?= $r['last_login'] ? e(date('d/m/Y H:i', strtotime($r['last_login']))) : '—' ?></td>
    <td><form class="inline-form" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
      <input type="password" name="password" placeholder="Mật khẩu mới" minlength="6" required style="width:150px"> <button class="btn btn-sm btn-light" type="submit">Đặt lại</button></form></td>
    <td class="actions"><?php if (!$self): ?>
      <form class="inline-form" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-light" type="submit"><?= (int)$r['active'] ? 'Khóa' : 'Mở khóa' ?></button></form>
      <form class="inline-form" method="post" data-confirm="Xóa tài khoản này?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">Xóa</button></form>
    <?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div></section>

<?php endif; ?>
<div class="two-col">
<section class="card"><h2>Đổi mật khẩu của tôi</h2><form method="post" class="form-grid one-col"><?= csrf_field() ?><input type="hidden" name="action" value="change_my_password">
  <div class="field"><label>Mật khẩu hiện tại</label><input type="password" name="old" required autocomplete="current-password"></div>
  <div class="field"><label>Mật khẩu mới (tối thiểu 6 ký tự)</label><input type="password" name="new" required minlength="6" autocomplete="new-password"></div>
  <div class="field"><label>Nhập lại mật khẩu mới</label><input type="password" name="new2" required minlength="6" autocomplete="new-password"></div>
  <button class="btn" type="submit">Đổi mật khẩu</button></form></section>
<?php if (my_role() === 'admin'): ?>
<section class="card"><h2>Thêm tài khoản quản trị</h2><form method="post" class="form-grid one-col"><?= csrf_field() ?><input type="hidden" name="action" value="add">
  <div class="field"><label>Tên đăng nhập <span class="req">*</span></label><input name="username" required maxlength="50"></div>
  <div class="field"><label>Họ và tên</label><input name="full_name" maxlength="100"></div>
  <div class="field"><label>Mật khẩu (tối thiểu 6 ký tự) <span class="req">*</span></label><input type="password" name="password" required minlength="6" autocomplete="new-password"></div>
  <div class="field"><label>Vai trò</label><select name="role"><?php foreach (ROLES as $k => $t): ?><option value="<?= e($k) ?>"><?= e($t) ?></option><?php endforeach; ?></select></div>
  <button class="btn" type="submit">Thêm tài khoản</button></form></section>
<?php endif; ?>
</div>
<?php if (my_role() === 'admin'): ?>
<h2 id="nguoi-dung" style="margin-top:28px">Tài khoản người dùng (sinh viên nộp hồ sơ)</h2>
<p class="muted">Người dùng chỉ được đăng nhập để nộp hồ sơ và xem kết quả; hồ sơ do quản trị viên duyệt ở mục "Hồ sơ xét duyệt". Trang đăng nhập chung: <code>login.php</code>.</p>
<section class="card"><div class="table-wrap"><table><thead><tr><th>Tên đăng nhập</th><th>Họ tên / MSSV</th><th>Email nhận thông báo</th><th>Hồ sơ</th><th>Trạng thái</th><th>Đặt lại mật khẩu</th><th></th></tr></thead><tbody>
<?php foreach ($ulist as $r): ?>
  <tr><td><?= e($r['username']) ?></td>
    <td><?= e($r['full_name']) ?><br><span class="muted"><?= e(trim($r['student_code'] . ' · ' . $r['faculty'], ' ·')) ?></span></td>
    <td><form class="inline-form" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="user_email"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
      <input type="email" name="email" value="<?= e($r['email']) ?>" placeholder="ten@gmail.com" maxlength="150" required style="width:170px"> <button class="btn btn-sm btn-light" type="submit">Lưu</button></form></td>
    <td><?= (int)$r['apps'] ?></td>
    <td><?= (int)$r['active'] ? '<span class="badge badge-ok">Hoạt động</span>' : '<span class="badge">Đã khóa</span>' ?><br><span class="muted">Đăng nhập: <?= $r['last_login'] ? e(date('d/m/Y H:i', strtotime($r['last_login']))) : '—' ?></span></td>
    <td><form class="inline-form" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="user_reset"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
      <input type="password" name="password" placeholder="Mật khẩu mới" minlength="6" required style="width:130px" autocomplete="new-password"> <button class="btn btn-sm btn-light" type="submit">Đặt lại</button></form></td>
    <td class="actions">
      <form class="inline-form" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="user_toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-light" type="submit"><?= (int)$r['active'] ? 'Khóa' : 'Mở khóa' ?></button></form>
      <form class="inline-form" method="post" data-confirm="Xóa tài khoản này và toàn bộ hồ sơ đã nộp của họ?"><?= csrf_field() ?><input type="hidden" name="action" value="user_delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">Xóa</button></form>
    </td></tr>
<?php endforeach; if (!$ulist): ?><tr><td colspan="7" class="empty">Chưa có tài khoản người dùng nào.</td></tr><?php endif; ?></tbody></table></div></section>
<section class="card"><h2>Thêm tài khoản người dùng</h2><form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="user_add">
  <div class="field"><label>Tên đăng nhập <span class="req">*</span></label><input name="username" required maxlength="50"></div>
  <div class="field"><label>Mật khẩu (tối thiểu 6 ký tự) <span class="req">*</span></label><input type="password" name="password" required minlength="6" autocomplete="new-password"></div>
  <div class="field"><label>Họ và tên <span class="req">*</span></label><input name="full_name" required maxlength="100"></div>
  <div class="field"><label>Mã sinh viên <span class="req">*</span></label><input name="student_code" required maxlength="20"></div>
  <div class="field"><label>Khoa</label><input name="faculty" maxlength="100"></div>
  <div class="field"><label>Lớp</label><input name="class_name" maxlength="50"></div>
  <div class="field full"><label>Email nhận thông báo kết quả duyệt hồ sơ (nên nhập, ví dụ Gmail)</label><input type="email" name="email" maxlength="150"></div>
  <div class="field full"><button class="btn" type="submit">Thêm tài khoản người dùng</button></div></form></section>
<p class="muted">Tài khoản được lưu trong bảng <code>admins</code> của MySQL; có thể sửa trực tiếp bằng phpMyAdmin (cột <code>password</code> gõ mật khẩu thường, hệ thống tự mã hóa ở lần đăng nhập kế tiếp).</p>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
