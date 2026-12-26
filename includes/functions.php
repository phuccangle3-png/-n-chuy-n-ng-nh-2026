<?php
/* Khởi tạo chung: phiên làm việc, cấu hình, kết nối CSDL, hàm tiện ích dùng cho mọi trang. */
if (session_status() === PHP_SESSION_NONE) {
    session_name('qhb_session');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
require_once __DIR__ . '/../config/config.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');
mb_internal_encoding('UTF-8');

const ST_PROGRAM  = ['sap_trien_khai' => 'Sắp triển khai', 'dang_trien_khai' => 'Đang triển khai', 'da_ket_thuc' => 'Đã kết thúc'];
const ST_DONATION = ['cam_ket' => 'Cam kết (chưa nhận)', 'da_nhan' => 'Đã nhận'];
const ST_AWARD    = ['phe_duyet' => 'Đã phê duyệt (chưa chi)', 'da_chi' => 'Đã chi'];
// Học bổng không nhập số tiền (lưu 0) được hiểu là trao trực tiếp.
function award_money($v): string { return (float)$v > 0 ? money($v) : 'Trao trực tiếp'; }
const ST_APP      = ['cho_duyet' => 'Chờ duyệt', 'da_duyet' => 'Đã duyệt', 'tu_choi' => 'Không duyệt'];

/* ---------- CSDL ---------- */
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('<!DOCTYPE html><meta charset="utf-8"><title>Lỗi kết nối</title><body style="font-family:sans-serif;max-width:640px;margin:40px auto;line-height:1.6">'
                . '<h2>Không kết nối được cơ sở dữ liệu</h2><ol><li>Bật <b>MySQL</b> trong XAMPP Control Panel.</li>'
                . '<li>Vào phpMyAdmin → tab <b>Nhập</b> → chọn file <code>database/quy_hoc_bong.sql</code>.</li>'
                . '<li>Kiểm tra tài khoản MySQL trong <code>config/config.php</code>.</li></ol></body>');
        }
    }
    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement { $st = db()->prepare($sql); $st->execute($p); return $st; }
function qa(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function q1(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r === false ? null : $r; }
function qv(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }

/* ---------- Tiện ích ---------- */
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($n): string { return number_format((float)$n, 0, ',', '.') . ' ₫'; }
function fdate($d): string { $t = $d ? strtotime((string)$d) : false; return $t ? date('d/m/Y', $t) : ''; }
function mask_code(string $s): string { $n = mb_strlen($s); return $n > 4 ? mb_substr($s, 0, 4) . str_repeat('*', $n - 4) : $s; }
function gstr(string $k): string { return (isset($_GET[$k]) && is_string($_GET[$k])) ? trim($_GET[$k]) : ''; }
function redirect(string $url): void { header('Location: ' . $url); exit; }
function badge_class(string $k): string {
    if ($k === 'da_nhan' || $k === 'da_chi') return 'badge-ok';
    if ($k === 'cam_ket' || $k === 'phe_duyet') return 'badge-warn';
    if ($k === 'dang_trien_khai') return 'badge-info';
    if ($k === 'cho_duyet') return 'badge-warn';
    if ($k === 'da_duyet') return 'badge-ok';
    if ($k === 'tu_choi') return 'badge-err';
    return '';
}
function badge(array $map, $k): string { return '<span class="badge ' . badge_class((string)$k) . '">' . e($map[$k] ?? $k) . '</span>'; }

function clean_phone(string $s): string { return preg_replace('/[\s.\-()]/', '', $s); }
function valid_phone(string $s): bool { return (bool)preg_match('/^(\+84|0)\d{9,10}$/', $s); }

/* ---------- CSRF & thông báo ---------- */
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_ok(): bool { return isset($_POST['csrf'], $_SESSION['csrf']) && is_string($_POST['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']); }
function flash_set(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function flash_show(): void {
    foreach ($_SESSION['flash'] ?? [] as $f) echo '<div class="alert alert-' . e($f[0]) . '">' . e($f[1]) . '</div>';
    unset($_SESSION['flash']);
}

/* ---------- Số liệu dùng chung ---------- */
// T = tổng tài trợ ĐÃ NHẬN, C = tổng ĐÃ CHI, S = T − C
function totals(?int $year = null, ?int $prog = null): array {
    $wd = ["status='da_nhan'"]; $pd = []; $we = ['1=1']; $pe = []; $wp = ['1=1']; $pp = []; $wa = ['1=1']; $pa = [];
    if ($year) { $wd[] = 'YEAR(received_date)=?'; $pd[] = $year; $we[] = 'YEAR(expense_date)=?'; $pe[] = $year; $wp[] = 'program_year=?'; $pp[] = $year; $wa[] = 'YEAR(award_date)=?'; $pa[] = $year; }
    if ($prog) { $wd[] = 'program_id=?'; $pd[] = $prog; $we[] = 'program_id=?'; $pe[] = $prog; $wp[] = 'id=?'; $pp[] = $prog; $wa[] = 'program_id=?'; $pa[] = $prog; }
    $T = (float)qv('SELECT COALESCE(SUM(amount),0) FROM donations WHERE ' . implode(' AND ', $wd), $pd);
    $C = (float)qv('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE ' . implode(' AND ', $we), $pe);
    return [
        'T' => $T, 'C' => $C, 'S' => $T - $C,
        'programs'   => (int)qv('SELECT COUNT(*) FROM programs WHERE ' . implode(' AND ', $wp), $pp),
        'recipients' => (int)qv('SELECT COUNT(DISTINCT student_id) FROM awards WHERE ' . implode(' AND ', $wa), $pa),
    ];
}
function years(): array {
    return array_map('intval', array_column(qa('SELECT y FROM (SELECT YEAR(received_date) AS y FROM donations UNION SELECT YEAR(expense_date) FROM expenses UNION SELECT YEAR(award_date) FROM awards UNION SELECT program_year FROM programs) t WHERE y IS NOT NULL ORDER BY y DESC'), 'y'));
}
function years_summary(): array {
    return qa("SELECT y AS label, SUM(thu) AS thu, SUM(chi) AS chi FROM (SELECT YEAR(received_date) AS y, amount AS thu, 0 AS chi FROM donations WHERE status='da_nhan' UNION ALL SELECT YEAR(expense_date), 0, amount FROM expenses) t GROUP BY y ORDER BY y");
}
function program_report(): array {
    return qa("SELECT p.id, p.name, p.program_year, p.budget,
        COALESCE((SELECT SUM(d.amount) FROM donations d WHERE d.program_id=p.id AND d.status='da_nhan'),0) AS thu,
        COALESCE((SELECT SUM(x.amount) FROM expenses x WHERE x.program_id=p.id),0) AS chi,
        (SELECT COUNT(*) FROM awards a WHERE a.program_id=p.id) AS sv,
        COALESCE((SELECT SUM(a.amount) FROM awards a WHERE a.program_id=p.id AND a.status='phe_duyet'),0) AS cho
        FROM programs p ORDER BY p.program_year DESC, p.name");
}

/* ---------- Ảnh người nhận học bổng ---------- */
const PHOTO_DIR = __DIR__ . '/../anh_hoc_bong/';
const PHOTO_MAX = 5242880;   // 5 MB
function recipient_photos(): array {
    try { return qa('SELECT id, file_path, caption FROM recipient_photos ORDER BY id DESC'); }
    catch (PDOException $e) { return []; }   // CSDL cũ: bảng được tạo khi quản trị mở trang quản trị
}
/* Bài báo của từng ảnh, lưu trong app_settings (không cần sửa CSDL). */
function photo_articles(): array {
    $out = [];
    try {
        foreach (qa("SELECT k, v FROM app_settings WHERE k LIKE 'photo_news_%'") as $r) {
            $a = json_decode($r['v'], true);
            if (is_array($a)) $out[(int)substr($r['k'], 11)] = $a;
        }
    } catch (PDOException $e) {}
    return $out;
}
/* Số suất / đã trao / còn lại của chương trình (đã trao = số sinh viên có tên trong danh sách nhận). */
function program_slots(int $pid): ?array {
    $p = q1('SELECT id, name, program_year, slots, status, start_date, end_date, budget FROM programs WHERE id = ?', [$pid]);
    if (!$p) return null;
    $p['awarded']   = (int)qv('SELECT COUNT(*) FROM awards WHERE program_id = ?', [$pid]);
    $p['remaining'] = max(0, (int)$p['slots'] - $p['awarded']);
    return $p;
}
function slots_text(array $p): string {
    if ((int)$p['slots'] <= 0) return 'Chưa công bố số suất';
    return (int)$p['slots'] . ' suất · đã trao ' . (int)$p['awarded'] . ' · còn ' . (int)$p['remaining'];
}
function news_image_ok($path): bool { return is_string($path) && preg_match('/^[a-z0-9_]+\.(jpg|png|webp)$/i', $path) && is_file(PHOTO_DIR . $path); }
function news_cover_url(?string $path, string $base = ''): string {
    $ok = is_string($path) && preg_match('/^[a-z0-9_]+\.(jpg|png|webp)$/i', $path) && is_file(PHOTO_DIR . $path);
    return $base . ($ok ? 'anh_hoc_bong/' . $path : 'assets/campus.jpg');
}
function news_card_html(array $r, string $base = ''): string {
    $tag = !empty($r['pname']) ? '<span class="badge badge-info">' . e($r['pname']) . (!empty($r['pslots']) ? ' · ' . (int)$r['pslots'] . ' suất' : '') . '</span>' : '';
    $url = e($base . 'news.php?id=' . (int)$r['id']);
    $img = e(news_cover_url($r['image_path'] ?? null, $base));
    $sum = trim((string)($r['summary'] ?? ''));
    return '<article class="card news-card">'
        . '<a class="news-thumb" href="' . $url . '"><img src="' . $img . '" alt="' . e($r['title']) . '" loading="lazy"></a>'
        . '<div class="news-card-body">'
        . '<div class="news-meta"><time>' . e(fdate($r['published_at'])) . '</time><span>' . number_format((int)$r['views']) . ' lượt xem</span></div>'
        . ($tag !== '' ? '<div>' . $tag . '</div>' : '')
        . '<h3><a href="' . $url . '">' . e($r['title']) . '</a></h3>'
        . ($sum !== '' ? '<p class="news-excerpt">' . e($sum) . '</p>' : '')
        . '<a class="news-readmore" href="' . $url . '">Đọc bài viết →</a>'
        . '</div></article>';
}

/* ---------- Bộ lọc, phân trang, biểu đồ ---------- */
function read_filters(): array {
    return ['year' => (int)gstr('year') ?: null, 'prog' => (int)gstr('prog') ?: null, 'status' => gstr('status'), 'q' => gstr('q')];
}
function filter_bar(array $f, array $o = []): void {
    echo '<form class="filter-bar no-print" method="get" data-autosubmit>';
    echo '<label>Năm<select name="year"><option value="">Tất cả</option>';
    foreach (years() as $y) echo '<option' . ($f['year'] === $y ? ' selected' : '') . '>' . $y . '</option>';
    echo '</select></label>';
    if (($o['prog'] ?? true) !== false) {
        echo '<label>Chương trình<select name="prog"><option value="">Tất cả</option>';
        foreach (qa('SELECT id, name, program_year FROM programs ORDER BY program_year DESC, name') as $p)
            echo '<option value="' . (int)$p['id'] . '"' . ($f['prog'] === (int)$p['id'] ? ' selected' : '') . '>' . e($p['name']) . ' (' . (int)$p['program_year'] . ')</option>';
        echo '</select></label>';
    }
    if (!empty($o['status'])) {
        echo '<label>Trạng thái<select name="status"><option value="">Tất cả</option>';
        foreach ($o['status'] as $k => $v) echo '<option value="' . e($k) . '"' . ($f['status'] === (string)$k ? ' selected' : '') . '>' . e($v) . '</option>';
        echo '</select></label>';
    }
    if (!empty($o['q'])) echo '<label>Tìm kiếm<input type="search" name="q" value="' . e($f['q']) . '" placeholder="Từ khóa..."></label>';
    echo '<button class="btn" type="submit">Lọc</button><a class="btn btn-light" href="' . e(basename($_SERVER['SCRIPT_NAME'])) . '">Xóa lọc</a></form>';
}
function paginate(string $countSql, string $selectSql, array $p, int $per = 15): array {
    $total = (int)qv($countSql, $p);
    $pages = max(1, (int)ceil($total / $per));
    $page  = min(max(1, (int)(isset($_GET['page']) && is_string($_GET['page']) ? $_GET['page'] : 1)), $pages);
    return [qa($selectSql . ' LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), $p), $total, $page, $pages];
}
function pager_html(int $page, int $pages): string {
    if ($pages <= 1) return '';
    $qs = $_GET; unset($qs['page']);
    $link = function (int $n, string $label, bool $cur = false) use ($qs) {
        return '<a class="' . ($cur ? 'cur' : '') . '" href="?' . e(http_build_query($qs + ['page' => $n])) . '">' . $label . '</a>';
    };
    $h = '<nav class="pager no-print">';
    if ($page > 1) $h .= $link($page - 1, '‹ Trước');
    for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++) $h .= $link($i, (string)$i, $i === $page);
    if ($page < $pages) $h .= $link($page + 1, 'Sau ›');
    return $h . '</nav>';
}
function svg_chart(array $rows): string {
    if (!$rows) return '<p class="empty">Chưa có dữ liệu.</p>';
    $W = 680; $H = 290; $L = 62; $R = 16; $B = 34; $T = 18; $ph = $H - $T - $B; $max = 1;
    foreach ($rows as $r) $max = max($max, (float)$r['thu'], (float)$r['chi']);
    $gw = ($W - $L - $R) / count($rows); $bw = min(38, max(14, $gw / 3.2)); $gap = 6;
    $s = '<svg class="chart-svg" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="Biểu đồ thu chi theo năm">';
    for ($i = 0; $i <= 4; $i++) {
        $y = round($T + $ph * (1 - $i / 4), 1);
        $dash = $i === 0 ? '' : ' stroke-dasharray="4 4"';
        $s .= '<line x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . $y . '" y2="' . $y . '" stroke="' . ($i === 0 ? '#cbd5e1' : '#e2e8f0') . '"' . $dash . '/>'
            . '<text x="' . ($L - 10) . '" y="' . ($y + 4) . '" font-size="11" font-weight="500" text-anchor="end" fill="#64748b">'
            . number_format(round($max * $i / 4 / 1e6), 0, ',', '.') . ' tr</text>';
    }
    foreach (array_values($rows) as $i => $r) {
        $cx = round($L + $gw * $i + $gw / 2, 1);
        $bars = [
            [(float)$r['thu'], '#2563eb', -($bw + $gap / 2), 'Tài trợ đã nhận'],
            [(float)$r['chi'], '#10b981', $gap / 2, 'Đã chi'],
        ];
        foreach ($bars as $b) {
            $h = max($b[0] > 0 ? 3 : 0, round($ph * $b[0] / $max, 1));
            $bx = round($cx + $b[2], 1);
            $by = round($T + $ph - $h, 1);
            $s .= '<rect x="' . $bx . '" y="' . $by . '" width="' . round($bw, 1) . '" height="' . $h . '" fill="' . $b[1] . '" rx="5">'
                . '<title>' . e($r['label'] . ' · ' . $b[3] . ': ' . money($b[0])) . '</title></rect>';
        }
        $s .= '<text x="' . $cx . '" y="' . ($H - 10) . '" font-size="12" font-weight="600" text-anchor="middle" fill="#334155">' . e($r['label']) . '</text>';
    }
    return $s . '</svg><div class="legend"><span><i style="background:#1d73cd"></i>Tài trợ đã nhận</span><span><i style="background:#165597"></i>Đã chi</span></div>';
}

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/user_auth.php';
require_once __DIR__ . '/checklist.php';
require_once __DIR__ . '/mailer.php';
