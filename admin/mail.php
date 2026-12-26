<?php
/* Liên kết tài khoản Gmail để gửi thông báo kết quả duyệt hồ sơ cho người dùng. */
require __DIR__ . '/../includes/functions.php';
require_admin();
$me = admin_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { flash_set('err', 'Phiên làm việc đã hết hạn. Vui lòng thử lại.'); redirect('mail.php'); }
    $a = (string)($_POST['action'] ?? '');
    if ($a === 'save') {
        $user = trim((string)($_POST['gmail_user'] ?? ''));
        $name = trim((string)($_POST['gmail_name'] ?? ''));
        $pass = str_replace(' ', '', trim((string)($_POST['gmail_pass'] ?? '')));   // Google hiển thị mật khẩu ứng dụng có dấu cách
        if (!filter_var($user, FILTER_VALIDATE_EMAIL) || mb_strlen($user) > 150) flash_set('err', 'Địa chỉ Gmail không hợp lệ.');
        elseif (mb_strlen($name) > 100) flash_set('err', 'Tên hiển thị tối đa 100 ký tự.');
        elseif ($pass === '' && setting_get('gmail_pass') === '') flash_set('err', 'Vui lòng nhập Mật khẩu ứng dụng (App Password).');
        elseif ($pass !== '' && !preg_match('/^[A-Za-z0-9]{8,64}$/', $pass)) flash_set('err', 'Mật khẩu ứng dụng gồm 16 ký tự chữ/số (có thể dán cả dấu cách, hệ thống tự bỏ).');
        else {
            setting_set('gmail_user', $user);
            setting_set('gmail_name', $name !== '' ? $name : SITE_NAME);
            if ($pass !== '') setting_set('gmail_pass', $pass);
            setting_set('mail_enabled', empty($_POST['mail_enabled']) ? '0' : '1');
            setting_set('gmail_insecure', empty($_POST['gmail_insecure']) ? '0' : '1');
            log_action('Cập nhật cấu hình Gmail', 'app_settings', 0);
            flash_set('ok', 'Đã lưu cấu hình Gmail. Hãy bấm "Gửi email thử" để kiểm tra.');
        }
    } elseif ($a === 'test') {
        $to = trim((string)($_POST['to'] ?? ''));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) flash_set('err', 'Địa chỉ nhận thử không hợp lệ.');
        else {
            [$ok, $err] = send_mail_logged($to, '[Thử nghiệm] Email từ ' . SITE_NAME,
                '<p>Đây là email thử nghiệm từ <strong>' . e(SITE_NAME) . '</strong>. Nếu bạn nhận được thư này, việc liên kết Gmail đã thành công.</p>',
                'Đây là email thử nghiệm từ ' . SITE_NAME . '. Nếu bạn nhận được thư này, việc liên kết Gmail đã thành công.');
            if ($ok) flash_set('ok', 'Đã gửi email thử tới ' . $to . '. Hãy kiểm tra hộp thư (cả mục Spam).');
            else flash_set('err', 'Gửi thử thất bại: ' . $err);
        }
    }
    redirect('mail.php');
}

$cur  = ['user' => setting_get('gmail_user'), 'name' => setting_get('gmail_name', SITE_NAME), 'has_pass' => setting_get('gmail_pass') !== '',
         'enabled' => setting_get('mail_enabled', '1') === '1', 'insecure' => setting_get('gmail_insecure') === '1'];
$log  = qa('SELECT to_email, subject, status, error, created_at FROM email_log ORDER BY id DESC LIMIT 20');
$base = '../'; $area = 'admin'; $active = 'mail'; $title = 'Email (Gmail)';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1>Email thông báo (Gmail)</h1>
  <span class="badge <?= mail_ready() ? 'badge-ok' : 'badge-warn' ?>"><?= mail_ready() ? 'Đã liên kết – đang bật' : 'Chưa sẵn sàng' ?></span></div>
<section class="card">
  <h2>Cách liên kết Gmail</h2>
  <ol>
    <li>Đăng nhập Gmail dùng để gửi thư, vào <strong>myaccount.google.com/security</strong> và bật <strong>Xác minh 2 bước</strong>.</li>
    <li>Mở <strong>myaccount.google.com/apppasswords</strong>, tạo một <strong>Mật khẩu ứng dụng</strong> (App Password) tên tùy ý – Google cho một dãy 16 ký tự.</li>
    <li>Dán địa chỉ Gmail và dãy 16 ký tự đó vào form bên dưới (<em>không</em> dùng mật khẩu Gmail thường vì Google không cho phép), bấm Lưu rồi Gửi email thử.</li>
  </ol>
  <p class="muted">Máy chạy XAMPP cần có Internet và PHP bật extension <code>openssl</code> (mặc định đã bật). Khi quản trị viên duyệt hoặc từ chối hồ sơ, hệ thống gửi email tới địa chỉ email của tài khoản người dùng (đặt ở mục Tài khoản).</p>
</section>
<section class="card">
  <h2>Cấu hình</h2>
  <form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="save">
    <div class="field"><label>Địa chỉ Gmail gửi thư <span class="req">*</span></label><input type="email" name="gmail_user" required maxlength="150" placeholder="quyhocbong@gmail.com" value="<?= e($cur['user']) ?>"></div>
    <div class="field"><label>Mật khẩu ứng dụng (16 ký tự) <span class="req">*</span></label><input type="password" name="gmail_pass" autocomplete="new-password" placeholder="<?= $cur['has_pass'] ? 'Đã lưu – để trống nếu không đổi' : 'xxxx xxxx xxxx xxxx' ?>"></div>
    <div class="field"><label>Tên người gửi hiển thị</label><input name="gmail_name" maxlength="100" value="<?= e($cur['name']) ?>"></div>
    <div class="field"><label>&nbsp;</label>
      <label style="font-weight:400"><input type="checkbox" name="mail_enabled" value="1" style="width:auto"<?= $cur['enabled'] ? ' checked' : '' ?>> Tự động gửi email khi duyệt/từ chối hồ sơ và khi duyệt tài trợ</label></div>
    <div class="field full"><label style="font-weight:400"><input type="checkbox" name="gmail_insecure" value="1" style="width:auto"<?= $cur['insecure'] ? ' checked' : '' ?>> Không kiểm tra chứng chỉ SSL (chỉ bật nếu gửi thử báo lỗi chứng chỉ trên máy cá nhân)</label></div>
    <div class="field full"><button class="btn" type="submit">Lưu cấu hình</button></div>
  </form>
</section>
<section class="card">
  <h2>Gửi email thử</h2>
  <form method="post" class="form-grid one-col" style="max-width:520px"><?= csrf_field() ?><input type="hidden" name="action" value="test">
    <div class="field"><label>Gửi tới địa chỉ</label><input type="email" name="to" required maxlength="150" placeholder="email-cua-ban@gmail.com"></div>
    <button class="btn" type="submit">Gửi email thử</button></form>
</section>
<section class="card">
  <h2>Nhật ký gửi gần đây</h2>
  <div class="table-wrap"><table><thead><tr><th>Thời gian</th><th>Người nhận</th><th>Tiêu đề</th><th>Kết quả</th></tr></thead><tbody>
  <?php foreach ($log as $r): ?>
    <tr><td><?= e(date('d/m/Y H:i', strtotime($r['created_at']))) ?></td><td><?= e($r['to_email']) ?></td><td><?= e($r['subject']) ?></td>
      <td><?= $r['status'] === 'sent' ? '<span class="badge badge-ok">Đã gửi</span>' : '<span class="badge badge-err">Lỗi</span> ' . e($r['error']) ?></td></tr>
  <?php endforeach; if (!$log): ?><tr><td colspan="4" class="empty">Chưa gửi email nào.</td></tr><?php endif; ?>
  </tbody></table></div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
