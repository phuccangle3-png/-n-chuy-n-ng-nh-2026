<?php
/* Tạo tài khoản quản trị đầu tiên. Trang chỉ hoạt động khi bảng admins còn trống. */
$base = ''; $area = 'public'; $active = '';
require __DIR__ . '/includes/functions.php';
$empty = ((int)qv('SELECT COUNT(*) FROM admins')) === 0;
$err = [];
if ($empty && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim((string)($_POST['username'] ?? '')); $n = trim((string)($_POST['full_name'] ?? ''));
    $p = (string)($_POST['password'] ?? ''); $p2 = (string)($_POST['password2'] ?? '');
    if (!csrf_ok()) $err[] = 'Phiên làm việc đã hết hạn, vui lòng thử lại.';
    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $u)) $err[] = 'Tên đăng nhập 3–50 ký tự: chữ, số, dấu . _ -';
    if (mb_strlen($n) > 100) $err[] = 'Họ tên quá dài.';
    if (mb_strlen($p) < 6) $err[] = 'Mật khẩu tối thiểu 6 ký tự.';
    if ($p !== $p2) $err[] = 'Nhập lại mật khẩu không khớp.';
    if (!$err) {
        q('INSERT INTO admins (username, password, full_name) VALUES (?,?,?)', [$u, password_hash($p, PASSWORD_DEFAULT), $n]);
        flash_set('ok', 'Đã tạo tài khoản quản trị. Hãy đăng nhập.');
        redirect('login.php');
    }
}
$title = 'Thiết lập quản trị';
include __DIR__ . '/includes/header.php';
?>
<section class="card auth-card">
  <h1>Thiết lập quản trị</h1>
<?php if (!$empty): ?>
  <div class="alert alert-info">Hệ thống đã có tài khoản quản trị nên trang này bị khóa. Nếu quên mật khẩu: mở phpMyAdmin → CSDL <code>quy_hoc_bong</code> → bảng <code>admins</code> → sửa cột <code>password</code> thành mật khẩu mới (gõ bình thường, hệ thống tự mã hóa khi đăng nhập).</div>
  <p class="center"><a class="btn" href="login.php">Đến trang đăng nhập</a></p>
<?php else: ?>
  <?php foreach ($err as $m): ?><div class="alert alert-err"><?= e($m) ?></div><?php endforeach; ?>
  <form method="post" class="form-grid one-col">
    <?= csrf_field() ?>
    <div class="field"><label>Tên đăng nhập <span class="req">*</span></label><input name="username" required maxlength="50" value="<?= e($_POST['username'] ?? '') ?>"></div>
    <div class="field"><label>Họ và tên</label><input name="full_name" maxlength="100" value="<?= e($_POST['full_name'] ?? '') ?>"></div>
    <div class="field"><label>Mật khẩu (tối thiểu 6 ký tự) <span class="req">*</span></label><input name="password" type="password" required minlength="6"></div>
    <div class="field"><label>Nhập lại mật khẩu <span class="req">*</span></label><input name="password2" type="password" required minlength="6"></div>
    <button class="btn btn-block" type="submit">Tạo tài khoản</button>
  </form>
<?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
