<?php
$base = ''; $area = 'public'; $active = '';
require __DIR__ . '/includes/functions.php';
ensure_user_schema();
if (is_admin()) redirect('admin/index.php');
if (is_user()) redirect('user/index.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) $err = 'Phiên làm việc đã hết hạn, vui lòng thử lại.';
    else {
        $r = unified_login_attempt(trim((string)($_POST['username'] ?? '')), (string)($_POST['password'] ?? ''));
        if ($r['role'] === 'admin') redirect('admin/index.php');
        if ($r['role'] === 'user') redirect('user/index.php');
        $err = (string)$r['err'];
    }
}
$hintAdmin = ((int)qv("SELECT COUNT(*) FROM admins WHERE username='admin' AND password='admin123'")) > 0;
$hintUser  = ((int)qv("SELECT COUNT(*) FROM user_accounts WHERE username='sinhvien01' AND password='sinhvien123'")) > 0;
$noAdmin = ((int)qv('SELECT COUNT(*) FROM admins')) === 0;
$title = 'Đăng nhập';
include __DIR__ . '/includes/header.php';
?>
<section class="card auth-card">
  <h1>Đăng nhập</h1>
  <p class="muted">Dành cho sinh viên và quản trị viên. Hệ thống tự nhận biết loại tài khoản.</p>
  <?php if ($err): ?><div class="alert alert-err"><?= e($err) ?></div><?php endif; ?>
  <?php if ($noAdmin): ?><div class="alert alert-info">Chưa có tài khoản quản trị. <a href="setup_admin.php">Tạo tài khoản quản trị đầu tiên</a>.</div><?php endif; ?>
  <?php if ($hintAdmin): ?><div class="alert alert-info">Quản trị mặc định: <strong>admin</strong> / <strong>admin123</strong>. Hãy đổi mật khẩu sau khi đăng nhập.</div><?php endif; ?>
  <?php if ($hintUser): ?><div class="alert alert-info">Người dùng mẫu: <strong>sinhvien01</strong> / <strong>sinhvien123</strong>. Hãy đổi mật khẩu sau khi đăng nhập.</div><?php endif; ?>
  <form method="post" class="form-grid one-col">
    <?= csrf_field() ?>
    <div class="field"><label for="u">Tên đăng nhập</label><input id="u" name="username" required autofocus autocomplete="username" maxlength="50"></div>
    <div class="field"><label for="p">Mật khẩu</label><input id="p" name="password" type="password" required autocomplete="current-password"></div>
    <button class="btn btn-block" type="submit">Đăng nhập</button>
    <a class="btn btn-light btn-block" href="user/register.php">Đăng ký tài khoản sinh viên</a>
  </form>
  <p class="muted center"><a href="index.php">← Về trang công khai</a></p>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
