<?php
require __DIR__ . '/../includes/functions.php';
require_user();
$u = current_user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) flash_set('err', 'Phiên làm việc đã hết hạn. Vui lòng thử lại.');
    else {
        $act = (string)($_POST['action'] ?? 'password');
        if ($act === 'avatar_upload' || $act === 'avatar_remove') {
            $cur = (string)qv('SELECT avatar FROM user_accounts WHERE id=?', [$u['id']]);
            if ($act === 'avatar_remove') {
                if ($cur !== '' && avatar_url($cur) !== '') @unlink(AVATAR_DIR . $cur);
                q('UPDATE user_accounts SET avatar=NULL WHERE id=?', [$u['id']]);
                flash_set('ok', 'Đã xóa ảnh đại diện.');
            } else {
                $f = $_FILES['avatar'] ?? null;
                $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
                if (!is_array($f) || is_array($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) flash_set('err', 'Bạn chưa chọn ảnh.');
                elseif ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > AVATAR_MAX) flash_set('err', 'Không tải được ảnh. Chỉ nhận JPG, PNG, WEBP, tối đa 2 MB.');
                else {
                    $info = is_uploaded_file($f['tmp_name']) ? @getimagesize($f['tmp_name']) : false;
                    if (!$info || !isset($types[$info[2]])) flash_set('err', 'Tệp không phải ảnh hợp lệ. Chỉ nhận JPG, PNG, WEBP.');
                    else {
                        if (!is_dir(AVATAR_DIR)) @mkdir(AVATAR_DIR, 0755, true);
                        $file = bin2hex(random_bytes(16)) . '.' . $types[$info[2]];
                        if (!@move_uploaded_file($f['tmp_name'], AVATAR_DIR . $file)) flash_set('err', 'Không lưu được ảnh trên máy chủ.');
                        else {
                            if ($cur !== '' && avatar_url($cur) !== '') @unlink(AVATAR_DIR . $cur);
                            q('UPDATE user_accounts SET avatar=? WHERE id=?', [$file, $u['id']]);
                            flash_set('ok', 'Đã cập nhật ảnh đại diện.');
                        }
                    }
                }
            }
            redirect('index.php');
        }
        $old = (string)($_POST['old'] ?? ''); $new = (string)($_POST['new'] ?? ''); $new2 = (string)($_POST['new2'] ?? '');
        $row = q1('SELECT password FROM user_accounts WHERE id=?', [$u['id']]);
        if (!$row || !password_matches($old, $row['password'])) flash_set('err', 'Mật khẩu hiện tại không đúng.');
        elseif (mb_strlen($new) < 6) flash_set('err', 'Mật khẩu mới tối thiểu 6 ký tự.');
        elseif ($new !== $new2) flash_set('err', 'Nhập lại mật khẩu mới không khớp.');
        else { q('UPDATE user_accounts SET password=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]); flash_set('ok', 'Đã đổi mật khẩu.'); }
    }
    redirect('index.php');
}
$apps = qa('SELECT a.id, a.status, a.gpa, a.conduct_score, a.admin_note, a.created_at, a.reviewed_at, a.file_name, p.name AS pname, p.program_year
            FROM applications a JOIN programs p ON p.id = a.program_id WHERE a.user_id = ? ORDER BY a.created_at DESC, a.id DESC', [$u['id']]);
$base = '../'; $area = 'user'; $active = 'index'; $title = 'Hồ sơ của tôi';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1>Hồ sơ của tôi</h1><a class="btn" href="apply.php">+ Nộp hồ sơ mới</a></div>
<?php $av = avatar_url($u['avatar'] ?? null); ?>
<section class="card">
  <h2>Thông tin sinh viên</h2>
  <div class="avatar-box">
    <?php if ($av): ?><img class="avatar-lg" src="../<?= e($av) ?>" alt="Ảnh đại diện">
    <?php else: ?><span class="avatar-lg avatar-ph"><?= e(mb_strtoupper(mb_substr($u['full_name'] ?: $u['username'], 0, 1))) ?></span><?php endif; ?>
    <div>
      <form method="post" enctype="multipart/form-data" class="avatar-form"><?= csrf_field() ?>
        <input type="hidden" name="action" value="avatar_upload">
        <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required>
        <button class="btn" type="submit"><?= $av ? 'Đổi ảnh' : 'Tải ảnh lên' ?></button>
      </form>
      <?php if ($av): ?>
      <form method="post" class="avatar-form" onsubmit="return confirm('Xóa ảnh đại diện?')"><?= csrf_field() ?>
        <input type="hidden" name="action" value="avatar_remove"><button class="btn btn-light" type="submit">Xóa ảnh</button>
      </form>
      <?php endif; ?>
      <p class="muted">JPG, PNG hoặc WEBP, tối đa 2 MB. Nên dùng ảnh vuông.</p>
    </div>
  </div>
  <dl class="detail">
    <dt>Họ và tên</dt><dd><?= e($u['full_name']) ?></dd>
    <dt>Mã sinh viên</dt><dd><?= e($u['student_code']) ?></dd>
    <dt>Khoa / Lớp</dt><dd><?= e(trim($u['faculty'] . ' / ' . $u['class_name'], ' /')) ?: '—' ?></dd>
    <dt>Email</dt><dd><?= e($u['email']) ?: '—' ?></dd>
  </dl>
  <p class="muted">Thông tin do quản trị viên cập nhật. Nếu có sai sót, vui lòng liên hệ quản trị viên.</p>
</section>
<section class="card">
  <h2>Hồ sơ đã nộp</h2>
  <p class="muted">Hồ sơ mới nộp ở trạng thái <strong>Chờ duyệt</strong> cho đến khi quản trị viên xử lý.</p>
  <div class="table-wrap"><table><thead><tr><th>Ngày nộp</th><th>Chương trình</th><th>GPA</th><th>Điểm rèn luyện</th><th>Trạng thái</th><th>Phản hồi của quản trị</th></tr></thead><tbody>
  <?php foreach ($apps as $r): ?>
    <tr><td><?= e(date('d/m/Y H:i', strtotime($r['created_at']))) ?></td>
      <td><?= e($r['pname']) ?> (<?= (int)$r['program_year'] ?>)</td>
      <td><?= e(number_format((float)$r['gpa'], 2)) ?></td><td><?= (int)$r['conduct_score'] ?></td>
      <td><?= badge(ST_APP, $r['status']) ?></td>
      <td><?php if ($r['status'] === 'cho_duyet'): ?><span class="muted">Đang chờ xử lý</span>
        <?php elseif ($r['status'] === 'tu_choi'): ?><strong>Bạn không đủ điều kiện xét duyệt.</strong><?php if ($r['admin_note'] !== ''): ?><br>Lý do: <?= e($r['admin_note']) ?><?php endif; ?>
        <?php else: ?><?= $r['admin_note'] !== '' ? e($r['admin_note']) . '<br>' : '' ?><a href="../assets/ho_so_can_chuan_bi.docx" download>Tải danh sách hồ sơ cần chuẩn bị</a><br><strong><?= e(SUBMIT_PLACE) ?></strong><?php endif; ?></td></tr>
  <?php endforeach; if (!$apps): ?><tr><td colspan="6" class="empty">Bạn chưa nộp hồ sơ nào.</td></tr><?php endif; ?>
  </tbody></table></div>
</section>
<section class="card" style="max-width:520px"><h2>Đổi mật khẩu</h2>
  <form method="post" class="form-grid one-col"><?= csrf_field() ?><input type="hidden" name="action" value="password">
    <div class="field"><label>Mật khẩu hiện tại</label><input type="password" name="old" required autocomplete="current-password"></div>
    <div class="field"><label>Mật khẩu mới (tối thiểu 6 ký tự)</label><input type="password" name="new" required minlength="6" autocomplete="new-password"></div>
    <div class="field"><label>Nhập lại mật khẩu mới</label><input type="password" name="new2" required minlength="6" autocomplete="new-password"></div>
    <button class="btn" type="submit">Đổi mật khẩu</button></form></section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
