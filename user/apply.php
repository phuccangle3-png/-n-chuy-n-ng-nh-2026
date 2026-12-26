<?php
require __DIR__ . '/../includes/functions.php';
require_user();
$u = current_user();
$programs = qa("SELECT id, name, program_year, conditions, start_date, end_date, status, slots, (SELECT COUNT(*) FROM awards a WHERE a.program_id=programs.id) AS awarded FROM programs WHERE status IN ('dang_trien_khai','sap_trien_khai') ORDER BY program_year DESC, name");
$open = [];
foreach ($programs as $p) $open[(int)$p['id']] = $p;

$old = ['program_id' => (int)gstr('prog'), 'gpa' => '', 'conduct_score' => '', 'situation' => '', 'reason' => ''];
$errs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $errs[] = 'Dữ liệu gửi lên quá lớn (có thể do tệp đính kèm). Hãy chọn tệp nhỏ hơn 3 MB.';
    } elseif (!csrf_ok()) {
        $errs[] = 'Phiên làm việc đã hết hạn, vui lòng thử lại.';
    } else {
        $old = [
            'program_id'    => (int)($_POST['program_id'] ?? 0),
            'gpa'           => trim((string)($_POST['gpa'] ?? '')),
            'conduct_score' => trim((string)($_POST['conduct_score'] ?? '')),
            'situation'     => trim((string)($_POST['situation'] ?? '')),
            'reason'        => trim((string)($_POST['reason'] ?? '')),
        ];
        $gpa = str_replace(',', '.', $old['gpa']);
        if (!isset($open[$old['program_id']])) $errs[] = 'Vui lòng chọn chương trình đang mở nhận hồ sơ.';
        if (!is_numeric($gpa) || (float)$gpa < 0 || (float)$gpa > 4) $errs[] = 'Điểm trung bình (GPA) phải từ 0 đến 4.';
        if (!ctype_digit($old['conduct_score']) || (int)$old['conduct_score'] > 100) $errs[] = 'Điểm rèn luyện phải là số nguyên từ 0 đến 100.';
        if (mb_strlen($old['situation']) < 10) $errs[] = 'Vui lòng mô tả hoàn cảnh/thành tích (tối thiểu 10 ký tự).';
        if (mb_strlen($old['situation']) > 2000 || mb_strlen($old['reason']) > 2000) $errs[] = 'Nội dung tối đa 2000 ký tự mỗi mục.';
        if (!$errs) {
            if (qv("SELECT COUNT(*) FROM applications WHERE user_id=? AND program_id=? AND status IN ('cho_duyet','da_duyet')", [$u['id'], $old['program_id']]))
                $errs[] = 'Bạn đã có hồ sơ đang chờ duyệt hoặc đã được duyệt ở chương trình này.';
            elseif (qv('SELECT COUNT(*) FROM awards a JOIN students s ON s.id = a.student_id WHERE s.code = ? AND a.program_id = ?', [$u['student_code'], $old['program_id']]))
                $errs[] = 'Bạn đã nhận học bổng ở chương trình này.';
        }

        // Tệp đính kèm (không bắt buộc): PDF/JPG/PNG, tối đa 3 MB
        $store = null; $orig = null; $tmp = null;
        $f = $_FILES['file'] ?? null;
        if (!$errs && is_array($f) && !is_array($f['error']) && $f['error'] !== UPLOAD_ERR_NO_FILE) {
            $ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
            if ($f['error'] !== UPLOAD_ERR_OK) $errs[] = 'Không tải được tệp đính kèm (mã lỗi ' . (int)$f['error'] . ').';
            elseif ($f['size'] > UPLOAD_MAX) $errs[] = 'Tệp đính kèm tối đa 3 MB.';
            elseif (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) $errs[] = 'Chỉ nhận tệp PDF, JPG hoặc PNG.';
            elseif (!is_uploaded_file($f['tmp_name'])) $errs[] = 'Tệp tải lên không hợp lệ.';
            else {
                $mimeOk = true;
                if (function_exists('finfo_open')) {
                    $fi = finfo_open(FILEINFO_MIME_TYPE);
                    $mt = $fi ? finfo_file($fi, $f['tmp_name']) : '';
                    if ($fi) finfo_close($fi);
                    $mimeOk = in_array($mt, ['application/pdf', 'image/jpeg', 'image/png'], true);
                }
                if (!$mimeOk) $errs[] = 'Nội dung tệp không phải PDF/JPG/PNG hợp lệ.';
                else { $store = bin2hex(random_bytes(16)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext); $orig = mb_substr(basename((string)$f['name']), 0, 150); $tmp = $f['tmp_name']; }
            }
        }
        if (!$errs && $store !== null) {
            if (!is_dir(UPLOAD_DIR)) @mkdir(UPLOAD_DIR, 0755, true);
            if (!@move_uploaded_file($tmp, UPLOAD_DIR . $store)) { $errs[] = 'Không lưu được tệp đính kèm trên máy chủ.'; $store = null; }
        }
        if (!$errs) {
            q('INSERT INTO applications (user_id, program_id, gpa, conduct_score, situation, reason, file_name, file_path) VALUES (?,?,?,?,?,?,?,?)',
              [$u['id'], $old['program_id'], round((float)$gpa, 2), (int)$old['conduct_score'], $old['situation'], $old['reason'] !== '' ? $old['reason'] : null, $orig, $store]);
            flash_set('ok', 'Đã gửi hồ sơ. Vui lòng chờ quản trị viên xét duyệt.');
            redirect('index.php');
        }
    }
}
$base = '../'; $area = 'user'; $active = 'apply'; $title = 'Nộp hồ sơ';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1>Nộp hồ sơ xét học bổng</h1></div>
<?php foreach ($errs as $m): ?><div class="alert alert-err"><?= e($m) ?></div><?php endforeach; ?>
<?php if (!$programs): ?>
  <section class="card"><p class="empty">Hiện chưa có chương trình nào đang mở nhận hồ sơ.</p></section>
<?php else: ?>
<section class="card">
  <h2>Chương trình đang mở</h2>
  <?php foreach ($programs as $p): ?>
    <p><strong><?= e($p['name']) ?></strong> (<?= (int)$p['program_year'] ?>) <?= badge(ST_PROGRAM, $p['status']) ?><br>
      <span class="muted"><?= e(slots_text($p)) ?></span><br>
      <span class="muted">Điều kiện: <?= e($p['conditions'] ?: 'Chưa cập nhật.') ?></span></p>
  <?php endforeach; ?>
</section>
<section class="card">
  <h2>Thông tin hồ sơ</h2>
  <p class="muted">Người nộp: <strong><?= e($u['full_name']) ?></strong> · MSSV <?= e($u['student_code']) ?></p>
  <form method="post" enctype="multipart/form-data" class="form-grid">
    <?= csrf_field() ?>
    <div class="field full"><label>Chương trình <span class="req">*</span></label>
      <select name="program_id" required><option value="">— Chọn chương trình —</option>
      <?php foreach ($programs as $p): ?><option value="<?= (int)$p['id'] ?>"<?= $old['program_id'] === (int)$p['id'] ? ' selected' : '' ?>><?= e($p['name']) ?> (<?= (int)$p['program_year'] ?>)</option><?php endforeach; ?>
      </select></div>
    <div class="field"><label>Điểm trung bình (GPA, thang 4) <span class="req">*</span></label><input name="gpa" required inputmode="decimal" placeholder="VD: 3.40" value="<?= e($old['gpa']) ?>"></div>
    <div class="field"><label>Điểm rèn luyện (0–100) <span class="req">*</span></label><input name="conduct_score" required inputmode="numeric" maxlength="3" value="<?= e($old['conduct_score']) ?>"></div>
    <div class="field full"><label>Hoàn cảnh / thành tích <span class="req">*</span></label><textarea name="situation" rows="5" required maxlength="2000"><?= e($old['situation']) ?></textarea></div>
    <div class="field full"><label>Lý do, nguyện vọng (không bắt buộc)</label><textarea name="reason" rows="3" maxlength="2000"><?= e($old['reason']) ?></textarea></div>
    <div class="field full"><label>Tệp minh chứng (PDF/JPG/PNG, tối đa 3 MB – không bắt buộc)</label><input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png"></div>
    <div class="field full"><button class="btn" type="submit">Gửi hồ sơ</button> <a class="btn btn-light" href="index.php">Hủy</a></div>
  </form>
</section>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
