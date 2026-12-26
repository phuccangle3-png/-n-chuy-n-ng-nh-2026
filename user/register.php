<?php
/* Sinh viên tự đăng ký tài khoản. Tên đăng nhập và mật khẩu do sinh viên tự chọn. */
$base = '../'; $area = 'public'; $active = '';
require __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/mailer.php';
ensure_user_schema();
if (is_user()) redirect('index.php');

$err = ''; $name = ''; $code = ''; $email = ''; $user = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim((string)($_POST['full_name'] ?? ''));
    $code  = trim((string)($_POST['student_code'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $user  = trim((string)($_POST['username'] ?? ''));
    $pass  = (string)($_POST['password'] ?? '');
    $subject = 'Tài khoản đăng ký học bổng của bạn';
    if (!csrf_ok()) $err = 'Phiên làm việc đã hết hạn, vui lòng thử lại.';
    elseif ($name === '' || mb_strlen($name) > 100) $err = 'Vui lòng nhập họ và tên (tối đa 100 ký tự).';
    elseif (!preg_match('/^[A-Za-z0-9]{6,20}$/', $code)) $err = 'Mã số sinh viên gồm 6–20 chữ hoặc số, không có khoảng trắng.';
    elseif (mb_strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Địa chỉ Gmail không hợp lệ.';
    elseif (!preg_match('/^[A-Za-z0-9._-]{4,50}$/', $user)) $err = 'Tên đăng nhập gồm 4–50 ký tự: chữ không dấu, số, dấu . _ -';
    elseif (strlen($pass) < 6 || strlen($pass) > 72) $err = 'Mật khẩu phải từ 6 đến 72 ký tự.';
    elseif (qv('SELECT COUNT(*) FROM user_accounts WHERE username=?', [$user])) $err = 'Tên đăng nhập đã tồn tại, hãy chọn tên khác.';
    elseif (qv('SELECT COUNT(*) FROM user_accounts WHERE student_code=?', [$code])) $err = 'Mã số sinh viên này đã có tài khoản. Nếu không phải bạn đăng ký, hãy liên hệ quản trị viên.';
    elseif (qv('SELECT COUNT(*) FROM user_accounts WHERE email=?', [$email])) $err = 'Gmail này đã được dùng cho một tài khoản khác.';
    elseif (qv('SELECT COUNT(*) FROM email_log WHERE subject=? AND created_at > NOW() - INTERVAL 1 HOUR', [$subject]) >= 30) $err = 'Có quá nhiều lượt đăng ký. Vui lòng thử lại sau.';
    else {
        q('INSERT INTO user_accounts (username, password, full_name, student_code, email) VALUES (?,?,?,?,?)',
          [$user, password_hash($pass, PASSWORD_DEFAULT), $name, $code, $email]);
        $text = "Chào $name,\n\nBạn đã đăng ký tài khoản thành công.\nTên đăng nhập: $user\n\nVì lý do bảo mật, mật khẩu không được gửi qua email.";
        $sent = false;
        if (mail_ready()) [$sent] = send_mail_logged($email, $subject, nl2br(e($text)), $text);
        flash_set('ok', 'Đăng ký thành công. Bạn có thể đăng nhập ngay. '
            . ($sent ? 'Thông tin đã được gửi đến ' . $email . '.' : 'Hiện chưa gửi được email.'));
        redirect('../login.php');
    }
}
$title = 'Đăng ký tài khoản';
include __DIR__ . '/../includes/header.php';
?>
<section class="card auth-card">
  <h1>Đăng ký tài khoản sinh viên</h1>
  <p class="muted">Tên đăng nhập sẽ được gửi đến Gmail của bạn.</p>
  <?php if ($err): ?><div class="alert alert-err"><?= e($err) ?></div><?php endif; ?>
  <form method="post" class="form-grid one-col">
    <?= csrf_field() ?>
    <div class="field"><label for="n">Họ và tên</label><input id="n" name="full_name" required maxlength="100" value="<?= e($name) ?>"></div>
    <div class="field"><label for="c">Mã số sinh viên</label><input id="c" name="student_code" required minlength="6" maxlength="20" value="<?= e($code) ?>"></div>
    <div class="field"><label for="u">Tên đăng nhập</label><input id="u" name="username" required minlength="4" maxlength="50" autocomplete="username" value="<?= e($user) ?>"></div>
    <div class="field"><label for="p">Mật khẩu (tối thiểu 6 ký tự)</label><input id="p" type="password" name="password" required minlength="6" maxlength="72" autocomplete="new-password"></div>
    <div class="field"><label for="m">Gmail</label><input id="m" type="email" name="email" required maxlength="150" value="<?= e($email) ?>"></div>
    <button class="btn btn-block" type="submit">Đăng ký</button>
  </form>
  <p class="muted center"><a href="../login.php">Đã có tài khoản? Đăng nhập</a></p>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
