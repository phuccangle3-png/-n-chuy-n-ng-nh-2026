<?php
/* Tài khoản người dùng (sinh viên): đăng nhập, phân quyền, tự tạo bảng khi nâng cấp từ bản cũ. */
const UPLOAD_DIR = __DIR__ . '/../uploads/';
const UPLOAD_MAX = 3145728;   // 3 MB
const AVATAR_DIR = __DIR__ . '/../anh_dai_dien/';
const AVATAR_MAX = 2097152;   // 2 MB

function is_user(): bool { return !empty($_SESSION['user']['id']); }
function current_user(): ?array { return is_user() ? $_SESSION['user'] : null; }

// Câu lệnh tạo bảng cho chức năng tài khoản người dùng + hồ sơ (giống file database/quy_hoc_bong.sql).
function user_schema_sql(): array {
    return [
        "CREATE TABLE IF NOT EXISTS user_accounts (
            id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            username     VARCHAR(50)  NOT NULL UNIQUE,
            password     VARCHAR(255) NOT NULL,
            full_name    VARCHAR(100) NOT NULL DEFAULT '',
            student_code VARCHAR(20)  NOT NULL DEFAULT '',
            faculty      VARCHAR(100) NOT NULL DEFAULT '',
            class_name   VARCHAR(50)  NOT NULL DEFAULT '',
            email        VARCHAR(150) NOT NULL DEFAULT '',
            avatar       VARCHAR(60)  NULL,
            active       TINYINT(1)   NOT NULL DEFAULT 1,
            last_login   DATETIME     NULL,
            notif_seen_at DATETIME    NULL,
            created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS applications (
            id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            user_id       INT UNSIGNED NOT NULL,
            program_id    INT UNSIGNED NOT NULL,
            gpa           DECIMAL(3,2) NOT NULL DEFAULT 0,
            conduct_score TINYINT UNSIGNED NOT NULL DEFAULT 0,
            situation     TEXT NOT NULL,
            reason        TEXT NULL,
            file_name     VARCHAR(150) NULL,
            file_path     VARCHAR(60)  NULL,
            status        ENUM('cho_duyet','da_duyet','tu_choi') NOT NULL DEFAULT 'cho_duyet',
            admin_note    VARCHAR(500) NOT NULL DEFAULT '',
            reviewed_by   INT UNSIGNED NULL,
            reviewed_at   DATETIME NULL,
            created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_app_user (user_id),
            KEY idx_app_status (status),
            CONSTRAINT fk_app_user    FOREIGN KEY (user_id)    REFERENCES user_accounts(id) ON DELETE CASCADE,
            CONSTRAINT fk_app_program FOREIGN KEY (program_id) REFERENCES programs(id)      ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS donation_requests (
            id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            sender_name     VARCHAR(100) NOT NULL,
            donor_name      VARCHAR(150) NOT NULL,
            contact         VARCHAR(150) NOT NULL DEFAULT '',
            sdt             VARCHAR(20)  NOT NULL DEFAULT '',
            email           VARCHAR(150) NOT NULL DEFAULT '',
            is_anonymous    TINYINT(1)   NOT NULL DEFAULT 0,
            program_id      INT UNSIGNED NULL,
            amount          DECIMAL(15,0) NOT NULL,
            received_date   DATE         NOT NULL,
            content         VARCHAR(255) NOT NULL DEFAULT '',
            donation_status ENUM('cam_ket','da_nhan') NOT NULL DEFAULT 'da_nhan',
            status          ENUM('cho_duyet','da_duyet','tu_choi') NOT NULL DEFAULT 'cho_duyet',
            admin_note      VARCHAR(500) NOT NULL DEFAULT '',
            reviewed_by     INT UNSIGNED NULL,
            reviewed_at     DATETIME     NULL,
            donation_id     INT UNSIGNED NULL,
            ip              VARCHAR(45)  NOT NULL DEFAULT '',
            created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_dr_status (status),
            KEY idx_dr_ip (ip, created_at),
            CONSTRAINT fk_dr_program FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS recipient_photos (
            id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            file_path  VARCHAR(60)  NOT NULL,
            caption    VARCHAR(200) NOT NULL DEFAULT '',
            created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS app_settings (
            k VARCHAR(50) NOT NULL PRIMARY KEY,
            v TEXT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS email_log (
            id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            to_email   VARCHAR(150) NOT NULL,
            subject    VARCHAR(200) NOT NULL,
            status     ENUM('sent','failed') NOT NULL,
            error      VARCHAR(255) NOT NULL DEFAULT '',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS news (
            id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            title        VARCHAR(200) NOT NULL,
            summary      VARCHAR(400) NOT NULL DEFAULT '',
            content      TEXT         NOT NULL,
            image_path   VARCHAR(60)  NULL,
            published_at DATE         NOT NULL,
            is_published TINYINT(1)   NOT NULL DEFAULT 1,
            views        INT UNSIGNED NOT NULL DEFAULT 0,
            author_id    INT UNSIGNED NULL,
            created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_news_pub (is_published, published_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS news_images (
            id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            news_id    INT UNSIGNED NOT NULL,
            file_path  VARCHAR(60)  NOT NULL,
            caption    VARCHAR(200) NOT NULL DEFAULT '',
            created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_ni_news (news_id),
            CONSTRAINT fk_ni_news FOREIGN KEY (news_id) REFERENCES news(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];
}

// Nâng cấp CSDL cũ: thêm cột sdt, email cho nhà tài trợ và chuyển dữ liệu "liên hệ" cũ sang.
function upgrade_donor_contacts(): void {
    foreach (['donors', 'donation_requests'] as $t) {
        $added = false;
        foreach (['sdt' => 20, 'email' => 150] as $col => $len) {
            if (db()->query("SHOW COLUMNS FROM `$t` LIKE '$col'")->fetch()) continue;
            db()->exec("ALTER TABLE `$t` ADD COLUMN `$col` VARCHAR($len) NOT NULL DEFAULT ''");
            $added = true;
        }
        if (!$added) continue;
        foreach (qa("SELECT id, contact FROM `$t` WHERE contact <> ''") as $r) {
            $email = preg_match('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', $r['contact'], $m) ? $m[0] : '';
            $rest  = $email !== '' ? str_replace($email, '', $r['contact']) : $r['contact'];
            $sdt   = preg_match('/(\+84|0)[0-9 .-]{8,13}[0-9]/', $rest, $m) ? clean_phone($m[0]) : '';
            q("UPDATE `$t` SET sdt=?, email=? WHERE id=?", [valid_phone($sdt) ? $sdt : '', $email, $r['id']]);
        }
    }
}

// Nâng cấp CSDL cũ: thêm cột ảnh đại diện cho tài khoản người dùng.
function upgrade_avatar(): void {
    if (!db()->query("SHOW COLUMNS FROM user_accounts LIKE 'avatar'")->fetch())
        db()->exec("ALTER TABLE user_accounts ADD COLUMN avatar VARCHAR(60) NULL AFTER email");
}

// Đường dẫn (tính từ gốc site) tới ảnh đại diện, hoặc '' nếu chưa có / tệp không hợp lệ.
function avatar_url(?string $file): string {
    return ($file && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $file) && is_file(AVATAR_DIR . $file)) ? 'anh_dai_dien/' . $file : '';
}

// Nâng cấp CSDL cũ: programs.slots (số suất) và news.program_id (bài viết gắn với chương trình).
function upgrade_slots_news(): void {
    if (!db()->query("SHOW COLUMNS FROM programs LIKE 'slots'")->fetch())
        db()->exec("ALTER TABLE programs ADD COLUMN slots INT UNSIGNED NOT NULL DEFAULT 0 AFTER budget");
    if (!db()->query("SHOW COLUMNS FROM news LIKE 'program_id'")->fetch()) {
        db()->exec("ALTER TABLE news ADD COLUMN program_id INT UNSIGNED NULL AFTER image_path");
        try { db()->exec("ALTER TABLE news ADD CONSTRAINT fk_news_program FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE SET NULL"); }
        catch (PDOException $ex) {}
    }
}

// Nâng cấp CSDL cũ: thêm cột notif_seen_at (lần cuối sinh viên mở chuông thông báo).
function upgrade_notifications(): void {
    if (!empty($_SESSION['notif_schema'])) return;
    try {
        if (!db()->query("SHOW COLUMNS FROM user_accounts LIKE 'notif_seen_at'")->fetch()) {
            db()->exec("ALTER TABLE user_accounts ADD COLUMN notif_seen_at DATETIME NULL AFTER last_login");
            // Kết quả đã có từ trước coi như đã xem, tránh báo ồ ạt ngay lần đầu nâng cấp.
            db()->exec("UPDATE user_accounts SET notif_seen_at = NOW()");
        }
        $_SESSION['notif_schema'] = 1;
    } catch (Throwable $ex) {}
}

// Dữ liệu cho chuông thông báo: ['kind' => 'admin'|'user', 'count' => số chưa xử lý/chưa xem, 'items' => [[icon, nội dung, thời gian, liên kết], ...]].
// Trả về null nếu chưa đăng nhập. $area: khu vực của trang hiện tại (ưu tiên quản trị viên khi đang ở khu quản trị).
function notifications_for(string $area = 'public'): ?array {
    $admin = admin_user();
    $usr   = current_user();
    if (!$admin && !$usr) return null;
    try {
        if ($admin && ($area === 'admin' || !$usr)) {
            $apps = (int)qv("SELECT COUNT(*) FROM applications WHERE status='cho_duyet'");
            $dons = (int)qv("SELECT COUNT(*) FROM donation_requests WHERE status='cho_duyet'");
            $items = [];
            foreach (qa("SELECT a.id, a.created_at, u.full_name, p.name AS pname FROM applications a
                         JOIN user_accounts u ON u.id=a.user_id JOIN programs p ON p.id=a.program_id
                         WHERE a.status='cho_duyet' ORDER BY a.created_at DESC LIMIT 5") as $r)
                $items[] = ['📝', ($r['full_name'] ?: 'Sinh viên') . ' nộp hồ sơ "' . $r['pname'] . '" đang chờ duyệt', $r['created_at'], 'admin/applications.php'];
            foreach (qa("SELECT donor_name, amount, created_at FROM donation_requests WHERE status='cho_duyet' ORDER BY created_at DESC LIMIT 5") as $r)
                $items[] = ['💝', $r['donor_name'] . ' gửi thông tin tài trợ ' . money($r['amount']) . ' chờ duyệt', $r['created_at'], 'admin/donation_requests.php'];
            usort($items, fn($x, $y) => strcmp((string)$y[2], (string)$x[2]));
            return ['kind' => 'admin', 'count' => $apps + $dons, 'items' => array_slice($items, 0, 8), 'empty' => 'Không có mục nào đang chờ duyệt.'];
        }
        upgrade_notifications();
        $uid  = (int)$usr['id'];
        $seen = (string)qv('SELECT notif_seen_at FROM user_accounts WHERE id=?', [$uid]);
        $items = []; $count = 0;
        foreach (qa("SELECT a.status, a.reviewed_at, p.name AS pname FROM applications a JOIN programs p ON p.id=a.program_id
                     WHERE a.user_id=? AND a.status <> 'cho_duyet' AND a.reviewed_at IS NOT NULL
                     ORDER BY a.reviewed_at DESC LIMIT 8", [$uid]) as $r) {
            $new = $seen === '' || strcmp((string)$r['reviewed_at'], $seen) > 0;
            if ($new) $count++;
            $items[] = [$r['status'] === 'da_duyet' ? '✅' : '❌',
                'Hồ sơ "' . $r['pname'] . '" ' . ($r['status'] === 'da_duyet' ? 'đã được duyệt' : 'không được duyệt'),
                $r['reviewed_at'], 'user/index.php', $new];
        }
        return ['kind' => 'user', 'count' => $count, 'items' => $items, 'empty' => 'Chưa có thông báo nào.'];
    } catch (Throwable $ex) {
        return null;
    }
}

// Tự tạo các bảng mới nếu CSDL cũ chưa có (không đụng tới dữ liệu hiện có).
function ensure_user_schema(): void {
    if (!empty($_SESSION['schema_v9'])) return;
    try {
        $hadNews = (bool)db()->query("SHOW TABLES LIKE 'news'")->fetchColumn();
        foreach (user_schema_sql() as $sql) db()->exec($sql);
        upgrade_donor_contacts();
        upgrade_slots_news();
        upgrade_avatar();
        upgrade_notifications();
        // Chạy một lần: bổ sung tên cho các hồ sơ đã duyệt trước đây nhưng chưa có trong danh sách
        if (setting_get('awards_backfill') === '') {
            q("INSERT IGNORE INTO awards (student_id, program_id, amount, award_date, status)
               SELECT s.id, a.program_id, 0, DATE(COALESCE(a.reviewed_at, NOW())), 'phe_duyet'
               FROM applications a JOIN user_accounts u ON u.id = a.user_id JOIN students s ON s.code = u.student_code
               WHERE a.status = 'da_duyet'");
            setting_set('awards_backfill', '1');
        }
        if (!$hadNews && (int)qv('SELECT COUNT(*) FROM news') === 0) {
            q('INSERT INTO news (title, summary, content, published_at, is_published) VALUES (?,?,?,?,1), (?,?,?,?,1)', [
                'Lễ trao học bổng Khuyến học năm 2026 dành cho sinh viên vượt khó',
                'Quỹ học bổng sinh viên phối hợp cùng các nhà tài trợ tổ chức lễ trao học bổng đợt 1 năm 2026, tiếp sức cho các bạn sinh viên có thành tích học tập xuất sắc và hoàn cảnh khó khăn.',
                "Sáng ngày 10/10/2026, tại hội trường lớn Trường Đại học Trà Vinh, Ban điều hành Quỹ học bổng sinh viên đã long trọng tổ chức Lễ trao học bổng Khuyến học năm 2026.\n\nTại buổi lễ, đại diện các doanh nghiệp, cựu sinh viên và mạnh thường quân đã trực tiếp trao các suất học bổng trị giá 10.000.000 đồng/suất đến những sinh viên có điểm trung bình tích lũy cao và nỗ lực vươn lên trong học tập.\n\nQuỹ học bổng sinh viên cam kết công khai minh bạch toàn bộ nguồn tài trợ đã tiếp nhận cũng như các khoản chi trao học bổng trên hệ thống, tạo cầu nối tin cậy giữa nhà tài trợ và sinh viên.",
                '2026-10-12',
                'Mở cổng tiếp nhận hồ sơ xét học bổng Khuyến học học kỳ mới',
                'Sinh viên có thể đăng nhập tài khoản để nộp hồ sơ xét học bổng trực tuyến kèm minh chứng học tập và rèn luyện trước ngày kết thúc đợt xét duyệt.',
                "Ban quản lý Quỹ học bổng sinh viên thông báo mở cổng tiếp nhận hồ sơ trực tuyến cho chương trình Học bổng Khuyến học năm 2026.\n\nĐối tượng áp dụng là sinh viên chính quy có điểm trung bình học tập từ 3.2/4.0 trở lên hoặc có hoàn cảnh gia đình khó khăn, điểm rèn luyện đạt loại Khá trở lên.\n\nSinh viên vui lòng đăng nhập vào mục Đăng nhập người dùng, điền đầy đủ thông tin hoàn cảnh/thành tích và đính kèm tệp minh chứng (PDF/JPG/PNG dung lượng tối đa 3 MB). Kết quả xét duyệt sẽ được cập nhật trực tiếp trên hệ thống và gửi thông báo qua email.",
                '2026-09-05',
            ]);
        }
        $_SESSION['schema_v9'] = 1;
    } catch (PDOException $ex) {
        http_response_code(500);
        exit('<!DOCTYPE html><meta charset="utf-8"><body style="font-family:sans-serif;max-width:640px;margin:40px auto;line-height:1.6">'
            . '<h2>Không tạo được bảng tài khoản người dùng</h2><p>Hãy import lại file <code>database/quy_hoc_bong.sql</code> bằng phpMyAdmin '
            . '(lưu ý: file này xóa và tạo lại toàn bộ dữ liệu).</p><p><small>' . e($ex->getMessage()) . '</small></p></body>');
    }
}

// Gọi ở đầu mọi trang trong thư mục user/ .
function require_user(): void {
    ensure_user_schema();
    if (!is_user()) redirect('../login.php');
    $row = q1('SELECT id, username, full_name, student_code, faculty, class_name, email, avatar, active FROM user_accounts WHERE id=?', [(int)$_SESSION['user']['id']]);
    if (!$row || !(int)$row['active']) { unset($_SESSION['user']); redirect('../login.php'); }
    $_SESSION['user'] = ['id' => (int)$row['id'], 'username' => $row['username'], 'full_name' => $row['full_name'],
        'student_code' => $row['student_code'], 'faculty' => $row['faculty'], 'class_name' => $row['class_name'], 'email' => $row['email'], 'avatar' => $row['avatar'] ?? null];
}

// Trả về chuỗi lỗi, hoặc null nếu đăng nhập thành công.
function user_login_attempt(string $user, string $pass): ?string {
    if (($_SESSION['ulock'] ?? 0) > time()) return 'Thử sai quá nhiều lần. Vui lòng đợi ' . ($_SESSION['ulock'] - time()) . ' giây.';
    $row = q1('SELECT * FROM user_accounts WHERE username=?', [$user]);
    if ($row && (int)$row['active'] && password_matches($pass, $row['password'])) {
        session_regenerate_id(true);
        $_SESSION['ufails'] = 0;
        $_SESSION['user'] = ['id' => (int)$row['id'], 'username' => $row['username'], 'full_name' => $row['full_name'],
            'student_code' => $row['student_code'], 'faculty' => $row['faculty'], 'class_name' => $row['class_name'], 'email' => $row['email'], 'avatar' => $row['avatar'] ?? null];
        if (!password_is_hashed($row['password']) || password_needs_rehash($row['password'], PASSWORD_DEFAULT))
            q('UPDATE user_accounts SET password=? WHERE id=?', [password_hash($pass, PASSWORD_DEFAULT), $row['id']]);
        q('UPDATE user_accounts SET last_login=NOW() WHERE id=?', [$row['id']]);
        return null;
    }
    $_SESSION['ufails'] = ($_SESSION['ufails'] ?? 0) + 1;
    if ($_SESSION['ufails'] >= 5) { $_SESSION['ulock'] = time() + 60; $_SESSION['ufails'] = 0; }
    usleep(400000);
    return ($row && !(int)$row['active']) ? 'Tài khoản này đã bị khóa.' : 'Sai tên đăng nhập hoặc mật khẩu.';
}
