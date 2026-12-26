<?php
require __DIR__ . '/../includes/functions.php';
require_admin();
$me = admin_user();

/* ----- Xử lý duyệt / từ chối ----- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aid = (int)($_POST['id'] ?? 0);
    if (!csrf_ok()) { flash_set('err', 'Phiên làm việc đã hết hạn. Vui lòng thử lại.'); redirect('applications.php'); }
    $decision = (string)($_POST['decision'] ?? '');
    $note     = trim((string)($_POST['note'] ?? ''));
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $app = q1('SELECT a.id, a.status, a.program_id, u.full_name, u.student_code, u.faculty, u.class_name, u.email
                   FROM applications a JOIN user_accounts u ON u.id = a.user_id WHERE a.id = ? FOR UPDATE', [$aid]);
        $err = '';
        if (!$app || $app['status'] !== 'cho_duyet') $err = 'Hồ sơ không tồn tại hoặc đã được xử lý.';
        elseif ($decision !== 'approve' && $decision !== 'reject') $err = 'Thao tác không hợp lệ.';
        elseif (mb_strlen($note) > 500) $err = 'Ghi chú tối đa 500 ký tự.';
        elseif ($decision === 'reject' && $note === '') $err = 'Vui lòng nhập lý do không duyệt để sinh viên biết.';
        elseif ($decision === 'approve' && $app['student_code'] === '') $err = 'Tài khoản này chưa có mã sinh viên. Hãy bổ sung ở mục Tài khoản.';

        if ($err === '' && $decision === 'approve') {
            // Duyệt = tạo (hoặc liên kết) hồ sơ sinh viên. Không nhập số tiền vì quỹ không chi trực tuyến.
            $sid = (int)qv('SELECT id FROM students WHERE code = ?', [$app['student_code']]);
            $slots = (int)qv('SELECT slots FROM programs WHERE id = ?', [$app['program_id']]);
            if ($slots > 0 && (int)qv('SELECT COUNT(*) FROM awards WHERE program_id = ?', [$app['program_id']]) >= $slots) {
                $err = 'Chương trình đã đủ ' . $slots . ' suất học bổng, không thể duyệt thêm.';
            } elseif ($sid && qv('SELECT COUNT(*) FROM awards WHERE student_id = ? AND program_id = ?', [$sid, $app['program_id']])) {
                $err = 'Sinh viên này đã có học bổng ở chương trình này.';
            } else {
                if (!$sid) {
                    q('INSERT INTO students (code, name, faculty, class_name, email) VALUES (?,?,?,?,?)',
                      [$app['student_code'], $app['full_name'], $app['faculty'], $app['class_name'], $app['email']]);
                    $sid = (int)$pdo->lastInsertId();
                }
                // Số tiền 0 = trao trực tiếp, để sinh viên có tên trong danh sách nhận học bổng
                q('INSERT INTO awards (student_id, program_id, amount, award_date, status) VALUES (?,?,0,CURDATE(),?)',
                  [$sid, $app['program_id'], 'phe_duyet']);
            }
        }
        if ($err === '') {
            q('UPDATE applications SET status=?, admin_note=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?',
              [$decision === 'approve' ? 'da_duyet' : 'tu_choi', $note, $me['id'], $aid]);
            $pdo->commit();
            log_action($decision === 'approve' ? 'Duyệt hồ sơ' : 'Từ chối hồ sơ', 'applications', $aid);
            $msg = $decision === 'approve' ? 'Đã duyệt hồ sơ.' : 'Đã từ chối hồ sơ.';
            try {   // gửi email thông báo tới người nộp (lỗi gửi thư không ảnh hưởng việc duyệt)
                $msg .= notify_application((string)$app['email'], (string)$app['full_name'], (string)qv('SELECT name FROM programs WHERE id = ?', [$app['program_id']]), $decision, $note);
            } catch (Throwable $mx) { $msg .= ' (Không gửi được email thông báo.)'; }
            flash_set('ok', $msg);
        } else {
            $pdo->rollBack();
            flash_set('err', $err);
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash_set('err', 'Không xử lý được hồ sơ, vui lòng thử lại.');
    }
    redirect('applications.php?id=' . $aid);
}

$base = '../'; $area = 'admin'; $active = 'applications'; $title = 'Hồ sơ xét duyệt';

/* ----- Chi tiết một hồ sơ ----- */
$id = (int)gstr('id');
if ($id > 0) {
    $a = q1('SELECT a.*, u.username, u.full_name, u.student_code, u.faculty, u.class_name, u.email, pr.name AS pname, pr.program_year, pr.conditions
             FROM applications a JOIN user_accounts u ON u.id = a.user_id JOIN programs pr ON pr.id = a.program_id WHERE a.id = ?', [$id]);
    if (!$a) { flash_set('err', 'Không tìm thấy hồ sơ.'); redirect('applications.php'); }
    include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1>Hồ sơ #<?= (int)$a['id'] ?> <?= badge(ST_APP, $a['status']) ?></h1><a class="btn btn-light" href="applications.php">← Danh sách</a></div>
<section class="card">
  <h2>Thông tin người nộp</h2>
  <dl class="detail">
    <dt>Họ và tên</dt><dd><?= e($a['full_name']) ?> (<?= e($a['username']) ?>)</dd>
    <dt>Mã sinh viên</dt><dd><?= e($a['student_code']) ?: '—' ?></dd>
    <dt>Khoa / Lớp</dt><dd><?= e(trim($a['faculty'] . ' / ' . $a['class_name'], ' /')) ?: '—' ?></dd>
    <dt>Email</dt><dd><?= e($a['email']) ?: '—' ?></dd>
    <dt>Ngày nộp</dt><dd><?= e(date('d/m/Y H:i', strtotime($a['created_at']))) ?></dd>
  </dl>
</section>
<section class="card">
  <h2>Nội dung hồ sơ</h2>
  <dl class="detail">
    <dt>Chương trình</dt><dd><?= e($a['pname']) ?> (<?= (int)$a['program_year'] ?>)</dd>
    <dt>Điều kiện xét nhận</dt><dd><?= e($a['conditions'] ?: '—') ?></dd>
    <dt>GPA</dt><dd><?= e(number_format((float)$a['gpa'], 2)) ?></dd>
    <dt>Điểm rèn luyện</dt><dd><?= (int)$a['conduct_score'] ?></dd>
    <dt>Hoàn cảnh / thành tích</dt><dd><?= e($a['situation']) ?></dd>
    <dt>Lý do, nguyện vọng</dt><dd><?= e($a['reason'] ?? '') ?: '—' ?></dd>
    <dt>Tệp minh chứng</dt><dd><?= $a['file_path'] ? '<a href="download.php?id=' . (int)$a['id'] . '">' . e($a['file_name'] ?: 'Tải về') . '</a>' : '—' ?></dd>
  </dl>
</section>
<?php if ($a['status'] === 'cho_duyet'): ?>
<section class="card">
  <h2>Xử lý hồ sơ</h2>
  <form method="post" class="form-grid one-col"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
    <div class="field"><label>Ghi chú gửi sinh viên (bắt buộc khi từ chối)</label><textarea name="note" rows="3" maxlength="500"></textarea></div>
    <div>
      <button class="btn" type="submit" name="decision" value="approve" data-confirm-btn="Duyệt hồ sơ này?">Duyệt hồ sơ</button>
      <button class="btn btn-danger" type="submit" name="decision" value="reject">Từ chối</button>
    </div>
  </form>
  <p class="muted">Khi duyệt, hệ thống tự tạo hồ sơ sinh viên (nếu chưa có), đưa vào danh sách nhận học bổng (trao trực tiếp) và gửi email thông báo.</p>
</section>
<?php else: ?>
<section class="card">
  <h2>Kết quả xử lý</h2>
  <dl class="detail">
    <dt>Trạng thái</dt><dd><?= badge(ST_APP, $a['status']) ?></dd>
    <dt>Thời điểm xử lý</dt><dd><?= $a['reviewed_at'] ? e(date('d/m/Y H:i', strtotime($a['reviewed_at']))) : '—' ?></dd>
    <dt>Ghi chú</dt><dd><?= e($a['admin_note']) ?: '—' ?></dd>
  </dl>
</section>
<?php endif;
    include __DIR__ . '/../includes/footer.php';
    exit;
}

/* ----- Danh sách ----- */
$st = gstr('status'); $q = gstr('q');
$where = ['1=1']; $p = [];
if ($st !== '' && isset(ST_APP[$st])) { $where[] = 'a.status = ?'; $p[] = $st; }
if ($q !== '') { $where[] = '(u.full_name LIKE ? OR u.student_code LIKE ? OR pr.name LIKE ?)'; $like = '%' . $q . '%'; array_push($p, $like, $like, $like); }
$from = ' FROM applications a JOIN user_accounts u ON u.id = a.user_id JOIN programs pr ON pr.id = a.program_id WHERE ' . implode(' AND ', $where);
[$rows, $total, $page, $pages] = paginate('SELECT COUNT(*)' . $from,
    'SELECT a.id, a.status, a.gpa, a.conduct_score, a.created_at, u.full_name, u.student_code, pr.name AS pname' . $from
    . " ORDER BY (a.status = 'cho_duyet') DESC, a.created_at DESC, a.id DESC", $p);
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1>Hồ sơ xét duyệt</h1></div>
<form class="filter-bar no-print" method="get" data-autosubmit>
  <label>Trạng thái<select name="status"><option value="">Tất cả</option>
    <?php foreach (ST_APP as $k => $v): ?><option value="<?= e($k) ?>"<?= $st === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
  <label>Tìm kiếm<input type="search" name="q" value="<?= e($q) ?>" placeholder="Họ tên, MSSV, chương trình..."></label>
  <button class="btn" type="submit">Lọc</button><a class="btn btn-light" href="applications.php">Xóa lọc</a>
</form>
<section class="card">
  <p class="muted"><?= (int)$total ?> hồ sơ · hồ sơ chờ duyệt được xếp lên đầu.</p>
  <div class="table-wrap"><table><thead><tr><th>Ngày nộp</th><th>Sinh viên</th><th>MSSV</th><th>Chương trình</th><th>GPA</th><th>ĐRL</th><th>Trạng thái</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= e(date('d/m/Y H:i', strtotime($r['created_at']))) ?></td><td><?= e($r['full_name']) ?></td><td><?= e($r['student_code']) ?></td><td><?= e($r['pname']) ?></td>
      <td><?= e(number_format((float)$r['gpa'], 2)) ?></td><td><?= (int)$r['conduct_score'] ?></td><td><?= badge(ST_APP, $r['status']) ?></td>
      <td class="actions"><a class="btn btn-sm btn-light" href="applications.php?id=<?= (int)$r['id'] ?>"><?= $r['status'] === 'cho_duyet' ? 'Xem & duyệt' : 'Xem' ?></a></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="8" class="empty">Chưa có hồ sơ nào.</td></tr><?php endif; ?>
  </tbody></table></div>
  <?= pager_html($page, $pages) ?>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
