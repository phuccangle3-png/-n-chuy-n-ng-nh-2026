<?php
/* Đăng nhập, phân quyền, nhật ký hoạt động của quản trị viên. */
const ROLES = ['admin' => 'Quản trị viên', 'quy' => 'Quản lý quỹ', 'hocbong' => 'Quản lý học bổng'];
// Trang mỗi vai trò được vào (admin được vào tất cả)
const ROLE_PAGES = [
    'quy'     => ['index', 'donors', 'donations', 'donation_requests', 'expenses', 'export', 'accounts'],
    'hocbong' => ['index', 'programs', 'students', 'applications', 'awards', 'download', 'accounts'],
];
function my_role(): string { return $_SESSION['admin']['role'] ?? 'admin'; }
function can_page(string $page): bool { return my_role() === 'admin' || in_array($page, ROLE_PAGES[my_role()] ?? [], true); }

// Chạy một lần: thêm cột vai trò và tạo 2 tài khoản quản lý
function ensure_roles(): void {
    if (q1("SHOW COLUMNS FROM admins LIKE 'role'")) return;
    q("ALTER TABLE admins ADD role VARCHAR(20) NOT NULL DEFAULT 'admin'");
    foreach ([['quanly1', 'Quản lý quỹ', 'quy'], ['quanly2', 'Quản lý học bổng', 'hocbong']] as [$u, $n, $r]) {
        q('INSERT IGNORE INTO admins (username, password, full_name, role) VALUES (?,?,?,?)', [$u, password_hash('123456', PASSWORD_DEFAULT), $n, $r]);
    }
}

function is_admin(): bool { return !empty($_SESSION['admin']['id']); }
function admin_user(): ?array { return is_admin() ? $_SESSION['admin'] : null; }

// Gọi ở đầu mọi trang trong thư mục admin/. Kiểm tra lại tài khoản còn tồn tại và còn hoạt động.
function require_admin(): void {
    if (!is_admin()) redirect('../login.php');
    ensure_roles();
    $row = q1('SELECT id, username, full_name, active, password, role FROM admins WHERE id=?', [(int)$_SESSION['admin']['id']]);
    if (!$row || !(int)$row['active']) { unset($_SESSION['admin']); redirect('../login.php'); }
    $_SESSION['admin'] = ['id' => (int)$row['id'], 'username' => $row['username'], 'full_name' => $row['full_name'], 'role' => $row['role']];
    ensure_user_schema();
    if (!can_page(basename($_SERVER['SCRIPT_NAME'], '.php'))) {
        flash_set('err', 'Tài khoản của bạn không có quyền vào mục này.');
        redirect('index.php');
    }
    // Còn dùng mật khẩu mặc định thì chỉ được vào trang Tài khoản để đổi mật khẩu
    if (admin_has_default_password($row['password'])) {
        $onAccounts = basename($_SERVER['SCRIPT_NAME']) === 'accounts.php';
        $changing = ($_POST['action'] ?? '') === 'change_my_password';
        if (!$onAccounts || ($_SERVER['REQUEST_METHOD'] === 'POST' && !$changing)) {
            redirect('accounts.php');
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') flash_set('err', 'Bạn đang dùng mật khẩu mặc định admin123. Hãy đổi mật khẩu ở mục "Đổi mật khẩu của tôi".');
    }
}

const DEFAULT_ADMIN_PASSWORD = 'admin123';
// Ghi nhớ kết quả theo chuỗi mã hóa để không phải kiểm tra lại ở mỗi trang
function admin_has_default_password(string $stored): bool {
    $key = hash('sha256', $stored);
    if (($_SESSION['pwcheck'][0] ?? '') !== $key)
        $_SESSION['pwcheck'] = [$key, password_matches(DEFAULT_ADMIN_PASSWORD, $stored)];
    return $_SESSION['pwcheck'][1];
}

function password_is_hashed(string $s): bool { return (bool)preg_match('/^\$(2[aby]|argon2)/', $s); }
// Cho phép mật khẩu lưu dạng thường (khi sửa trực tiếp trong phpMyAdmin); sẽ được mã hóa ở lần đăng nhập đó.
function password_matches(string $plain, string $stored): bool {
    return password_is_hashed($stored) ? password_verify($plain, $stored) : hash_equals($stored, $plain);
}

// Trả về chuỗi lỗi, hoặc null nếu đăng nhập thành công.
function login_attempt(string $user, string $pass): ?string {
    if (($_SESSION['lock'] ?? 0) > time()) return 'Thử sai quá nhiều lần. Vui lòng đợi ' . ($_SESSION['lock'] - time()) . ' giây.';
    $row = q1('SELECT * FROM admins WHERE username=?', [$user]);
    if ($row && (int)$row['active'] && password_matches($pass, $row['password'])) {
        session_regenerate_id(true);
        $_SESSION['fails'] = 0;
        $_SESSION['admin'] = ['id' => (int)$row['id'], 'username' => $row['username'], 'full_name' => $row['full_name']];
        if (!password_is_hashed($row['password']) || password_needs_rehash($row['password'], PASSWORD_DEFAULT))
            q('UPDATE admins SET password=? WHERE id=?', [password_hash($pass, PASSWORD_DEFAULT), $row['id']]);
        q('UPDATE admins SET last_login=NOW() WHERE id=?', [$row['id']]);
        log_action('Đăng nhập', 'admins', (int)$row['id']);
        return null;
    }
    $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
    if ($_SESSION['fails'] >= 5) { $_SESSION['lock'] = time() + 60; $_SESSION['fails'] = 0; }
    usleep(400000);
    return ($row && !(int)$row['active']) ? 'Tài khoản này đã bị khóa.' : 'Sai tên đăng nhập hoặc mật khẩu.';
}

// Đăng nhập chung cho cả quản trị viên và người dùng. Trả về ['err'=>?string, 'role'=>'admin'|'user'|null].
// (vai trò được nạp lại ở require_admin)
// Thử bảng admins trước, nếu không khớp thì thử user_accounts; dùng chung một bộ đếm khóa.
function unified_login_attempt(string $user, string $pass): array {
    if (($_SESSION['lock'] ?? 0) > time())
        return ['err' => 'Thử sai quá nhiều lần. Vui lòng đợi ' . ($_SESSION['lock'] - time()) . ' giây.', 'role' => null];
    ensure_roles();
    $locked = false;
    $a = q1('SELECT * FROM admins WHERE username=?', [$user]);
    if ($a && password_matches($pass, $a['password'])) {
        if ((int)$a['active']) {
            session_regenerate_id(true);
            unset($_SESSION['user']);
            $_SESSION['fails'] = 0;
            $_SESSION['admin'] = ['id' => (int)$a['id'], 'username' => $a['username'], 'full_name' => $a['full_name']];
            if (!password_is_hashed($a['password']) || password_needs_rehash($a['password'], PASSWORD_DEFAULT))
                q('UPDATE admins SET password=? WHERE id=?', [password_hash($pass, PASSWORD_DEFAULT), $a['id']]);
            q('UPDATE admins SET last_login=NOW() WHERE id=?', [$a['id']]);
            log_action('Đăng nhập', 'admins', (int)$a['id']);
            return ['err' => null, 'role' => 'admin'];
        }
        $locked = true;
    }
    $u = q1('SELECT * FROM user_accounts WHERE username=?', [$user]);
    if ($u && password_matches($pass, $u['password'])) {
        if ((int)$u['active']) {
            session_regenerate_id(true);
            unset($_SESSION['admin']);
            $_SESSION['fails'] = 0;
            $_SESSION['user'] = ['id' => (int)$u['id'], 'username' => $u['username'], 'full_name' => $u['full_name'],
                'student_code' => $u['student_code'], 'faculty' => $u['faculty'], 'class_name' => $u['class_name'], 'email' => $u['email'], 'avatar' => $u['avatar'] ?? null];
            if (!password_is_hashed($u['password']) || password_needs_rehash($u['password'], PASSWORD_DEFAULT))
                q('UPDATE user_accounts SET password=? WHERE id=?', [password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
            q('UPDATE user_accounts SET last_login=NOW() WHERE id=?', [$u['id']]);
            return ['err' => null, 'role' => 'user'];
        }
        $locked = true;
    }
    $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
    if ($_SESSION['fails'] >= 5) { $_SESSION['lock'] = time() + 60; $_SESSION['fails'] = 0; }
    usleep(400000);
    return ['err' => $locked ? 'Tài khoản này đã bị khóa.' : 'Sai tên đăng nhập hoặc mật khẩu.', 'role' => null];
}

function log_action(string $action, string $table = '', ?int $rid = null, string $detail = ''): void {
    try {
        q('INSERT INTO activity_log (admin_id, action, table_name, record_id, detail) VALUES (?,?,?,?,?)',
          [$_SESSION['admin']['id'] ?? null, $action, $table, $rid, mb_substr($detail, 0, 300)]);
    } catch (PDOException $e) { /* nhật ký lỗi không được làm hỏng thao tác chính */ }
}
