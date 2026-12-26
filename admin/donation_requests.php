<?php
/* Duyệt thông tin tài trợ do người ngoài gửi từ trang công khai "Nhà tài trợ". */
require __DIR__ . '/../includes/functions.php';
require_admin();
$me = admin_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rid = (int)($_POST['id'] ?? 0);
    if (!csrf_ok()) { flash_set('err', 'Phiên làm việc đã hết hạn. Vui lòng thử lại.'); redirect('donation_requests.php'); }
    $decision = (string)($_POST['decision'] ?? '');
    $note     = trim((string)($_POST['note'] ?? ''));
    $final    = (string)($_POST['donation_status'] ?? '');
    $pdo = db();
    /* Sửa lại hồ sơ đã duyệt: cập nhật cả hồ sơ lẫn khoản tài trợ liên kết */
    if ($decision === 'update') {
        $amount = (int)preg_replace('/\D/', '', (string)($_POST['amount'] ?? ''));
        $date = (string)($_POST['received_date'] ?? '');
        $pid = (int)($_POST['program_id'] ?? 0) ?: null;
        $content = trim((string)($_POST['content'] ?? ''));
        $d = DateTime::createFromFormat('Y-m-d', $date);
        try {
            $pdo->beginTransaction();
            $req = q1('SELECT * FROM donation_requests WHERE id = ? FOR UPDATE', [$rid]);
            if (!$req || $req['status'] !== 'da_duyet' || !isset(ST_DONATION[$final]) || $amount <= 0 || $amount > 999999999999999
                || !$d || $d->format('Y-m-d') !== $date || mb_strlen($content) > 255 || mb_strlen($note) > 500) {
                throw new RuntimeException('invalid');
            }
            $old = $req['donation_id'] ? q1('SELECT id, donor_id FROM donations WHERE id = ?', [$req['donation_id']]) : null;
            if ($old) {
                $donationId = (int)$old['id'];
                q('UPDATE donations SET program_id=?, amount=?, received_date=?, content=?, status=? WHERE id=?', [$pid, $amount, $date, $content, $final, $donationId]);
            } else { // khoản tài trợ đã bị xóa: tạo lại
                $donor = q1('SELECT id FROM donors WHERE name = ?', [$req['donor_name']]);
                if (!$donor) throw new RuntimeException('nodonor');
                q('INSERT INTO donations (donor_id, program_id, amount, received_date, content, status) VALUES (?,?,?,?,?,?)', [$donor['id'], $pid, $amount, $date, $content, $final]);
                $donationId = (int)$pdo->lastInsertId();
            }
            q('UPDATE donation_requests SET program_id=?, amount=?, received_date=?, content=?, donation_status=?, admin_note=?, donation_id=? WHERE id=?',
              [$pid, $amount, $date, $content, $final, $note, $donationId, $rid]);
            $pdo->commit();
            log_action('Sửa tài trợ đã duyệt', 'donation_requests', $rid);
            $mailNote = '';
            if ($final === 'da_nhan' && $req['donation_status'] !== 'da_nhan') { // vừa xác nhận tiền đã về
                try { $mailNote = notify_donation(array_merge($req, ['program_id' => $pid, 'amount' => $amount, 'received_date' => $date, 'content' => $content]), $final, $note); }
                catch (Throwable $ex) { $mailNote = ' (Không gửi được email thông báo.)'; }
            }
            flash_set('ok', 'Đã lưu thay đổi. Số dư được cập nhật theo trạng thái mới.' . $mailNote);
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash_set('err', $ex->getMessage() === 'nodonor' ? 'Không tìm thấy nhà tài trợ, hãy thêm lại ở mục Nhà tài trợ.' : 'Không lưu được, vui lòng kiểm tra lại thông tin.');
        }
        redirect('donation_requests.php?id=' . $rid);
    }
    try {
        $pdo->beginTransaction();
        $req = q1('SELECT * FROM donation_requests WHERE id = ? FOR UPDATE', [$rid]);
        $err = '';
        if (!$req || $req['status'] !== 'cho_duyet') $err = 'Thông tin không tồn tại hoặc đã được xử lý.';
        elseif ($decision !== 'approve' && $decision !== 'reject') $err = 'Thao tác không hợp lệ.';
        elseif (mb_strlen($note) > 500) $err = 'Ghi chú tối đa 500 ký tự.';
        elseif ($decision === 'reject' && $note === '') $err = 'Vui lòng nhập lý do không duyệt.';
        elseif ($decision === 'approve' && !isset(ST_DONATION[$final])) $err = 'Vui lòng chọn trạng thái khoản tài trợ.';

        $donationId = null; $mailNote = '';
        if ($err === '' && $decision === 'approve') {
            // Duyệt = tạo (hoặc dùng lại) nhà tài trợ cùng tên + tạo khoản tài trợ
            $donor = q1('SELECT id FROM donors WHERE name = ?', [$req['donor_name']]);
            if ($donor) {
                $did = (int)$donor['id'];
                // Chỉ bổ sung ô còn trống, không ghi đè thông tin đã có
                q("UPDATE donors SET sdt = IF(sdt='', ?, sdt), email = IF(email='', ?, email) WHERE id = ?", [$req['sdt'], $req['email'], $did]);
            } else {
                $max = 0;
                foreach (qa("SELECT code FROM donors WHERE code LIKE 'NTT%'") as $c) $max = max($max, (int)substr($c['code'], 3));
                q('INSERT INTO donors (code, name, sdt, email, is_anonymous, note) VALUES (?,?,?,?,?,?)',
                  ['NTT' . str_pad((string)($max + 1), 3, '0', STR_PAD_LEFT), $req['donor_name'], $req['sdt'], $req['email'], (int)$req['is_anonymous'], '']);
                $did = (int)$pdo->lastInsertId();
            }
            q('INSERT INTO donations (donor_id, program_id, amount, received_date, content, status) VALUES (?,?,?,?,?,?)',
              [$did, $req['program_id'], $req['amount'], $req['received_date'], $req['content'], $final]);
            $donationId = (int)$pdo->lastInsertId();
        }
        if ($err === '') {
            q('UPDATE donation_requests SET status=?, admin_note=?, reviewed_by=?, reviewed_at=NOW(), donation_id=? WHERE id=?',
              [$decision === 'approve' ? 'da_duyet' : 'tu_choi', $note, $me['id'], $donationId, $rid]);
            $pdo->commit();
            log_action($decision === 'approve' ? 'Duyệt tài trợ' : 'Từ chối tài trợ', 'donation_requests', $rid);
            // Gửi sau khi đã lưu xong: lỗi gửi thư không làm hỏng việc duyệt
            if ($decision === 'approve') {
                try { $mailNote = notify_donation($req, $final, $note); }
                catch (Throwable $ex) { $mailNote = ' (Không gửi được email thông báo.)'; }
            }
            flash_set('ok', $decision === 'approve' ? 'Đã duyệt và thêm vào danh sách khoản tài trợ.' . $mailNote : 'Đã từ chối thông tin tài trợ.');
        } else {
            $pdo->rollBack();
            flash_set('err', $err);
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash_set('err', 'Không xử lý được, vui lòng thử lại.');
    }
    redirect('donation_requests.php?id=' . $rid);
}

$base = '../'; $area = 'admin'; $active = 'donation_requests'; $title = 'Tài trợ chờ duyệt';

/* ----- Chi tiết ----- */
$id = (int)gstr('id');
if ($id > 0) {
    $r = q1('SELECT d.*, p.name AS pname, p.program_year FROM donation_requests d LEFT JOIN programs p ON p.id = d.program_id WHERE d.id = ?', [$id]);
    if (!$r) { flash_set('err', 'Không tìm thấy thông tin tài trợ.'); redirect('donation_requests.php'); }
    include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1>Thông tin tài trợ #<?= (int)$r['id'] ?> <?= badge(ST_APP, $r['status']) ?></h1><a class="btn btn-light" href="donation_requests.php">← Danh sách</a></div>
<section class="card">
  <dl class="detail">
    <dt>Họ và tên người gửi</dt><dd><?= e($r['sender_name']) ?></dd>
    <dt>Nhà tài trợ</dt><dd><?= e($r['donor_name']) ?><?= (int)$r['is_anonymous'] ? ' (đề nghị hiển thị ẩn danh)' : '' ?></dd>
    <dt>Số điện thoại</dt><dd><?= e($r['sdt']) ?: '—' ?></dd>
    <dt>Email</dt><dd><?= e($r['email']) ?: '—' ?></dd>
    <dt>Ngày nhận</dt><dd><?= e(fdate($r['received_date'])) ?></dd>
    <dt>Chương trình</dt><dd><?= $r['pname'] ? e($r['pname']) . ' (' . (int)$r['program_year'] . ')' : 'Quỹ chung (không chỉ định)' ?></dd>
    <dt>Nội dung</dt><dd><?= e($r['content']) ?: '—' ?></dd>
    <dt>Trạng thái do người gửi chọn</dt><dd><?= e(ST_DONATION[$r['donation_status']] ?? $r['donation_status']) ?></dd>
    <dt>Số tiền</dt><dd><strong><?= e(money($r['amount'])) ?></strong></dd>
    <dt>Gửi lúc</dt><dd><?= e(date('d/m/Y H:i', strtotime($r['created_at']))) ?></dd>
  </dl>
</section>
<?php if ($r['status'] === 'cho_duyet'): ?>
<section class="card">
  <h2>Xử lý</h2>
  <form method="post" class="form-grid one-col"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
    <div class="field"><label>Trạng thái khoản tài trợ khi duyệt (chỉ chọn "Đã nhận" khi bạn đã kiểm tra tiền về)</label>
      <select name="donation_status"><?php foreach (ST_DONATION as $k => $v): ?><option value="<?= e($k) ?>"<?= $r['donation_status'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Ghi chú (bắt buộc khi từ chối)</label><textarea name="note" rows="3" maxlength="500"></textarea></div>
    <div>
      <button class="btn" type="submit" name="decision" value="approve" data-confirm-btn="Duyệt và thêm vào danh sách khoản tài trợ?">Duyệt</button>
      <button class="btn btn-danger" type="submit" name="decision" value="reject">Từ chối</button>
    </div>
  </form>
  <p class="muted">Khi duyệt, hệ thống dùng lại nhà tài trợ cùng tên (hoặc tạo mới) và thêm khoản vào mục Khoản tài trợ; có thể chỉnh tiếp ở đó.</p>
</section>
<?php else: ?>
<?php if ($r['status'] === 'da_duyet'):
    $dn = $r['donation_id'] ? q1('SELECT program_id, amount, received_date, content, status FROM donations WHERE id = ?', [$r['donation_id']]) : null;
    $v = $dn ?: ['status' => $r['donation_status']] + $r; ?>
<section class="card">
  <h2>Sửa hồ sơ đã duyệt</h2>
  <?php if (!$dn): ?><p class="muted">Khoản tài trợ của hồ sơ này đã bị xóa. Bấm Lưu sẽ tạo lại.</p><?php endif; ?>
  <form method="post" class="form-grid one-col"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
    <div class="field"><label>Trạng thái (chỉ chọn "Đã nhận" khi tiền đã về)</label>
      <select name="donation_status"><?php foreach (ST_DONATION as $k => $t): ?><option value="<?= e($k) ?>"<?= $v['status'] === $k ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Số tiền (VNĐ)</label><input type="number" name="amount" min="1" step="1" required value="<?= (int)$v['amount'] ?>"></div>
    <div class="field"><label>Ngày nhận</label><input type="date" name="received_date" required value="<?= e($v['received_date']) ?>"></div>
    <div class="field"><label>Chương trình</label><select name="program_id"><option value="0">Quỹ chung</option><?php foreach (qa('SELECT id, name, program_year FROM programs ORDER BY program_year DESC, name') as $pr): ?><option value="<?= (int)$pr['id'] ?>"<?= (int)$v['program_id'] === (int)$pr['id'] ? ' selected' : '' ?>><?= e($pr['name']) ?> (<?= (int)$pr['program_year'] ?>)</option><?php endforeach; ?></select></div>
    <div class="field"><label>Nội dung</label><input type="text" name="content" maxlength="255" value="<?= e($v['content']) ?>"></div>
    <div class="field"><label>Ghi chú</label><textarea name="note" rows="3" maxlength="500"><?= e($r['admin_note']) ?></textarea></div>
    <div><button class="btn" type="submit" name="decision" value="update">Lưu thay đổi</button></div>
  </form>
</section>
<?php endif; ?>
<section class="card">
  <h2>Kết quả xử lý</h2>
  <dl class="detail">
    <dt>Thời điểm</dt><dd><?= $r['reviewed_at'] ? e(date('d/m/Y H:i', strtotime($r['reviewed_at']))) : '—' ?></dd>
    <dt>Ghi chú</dt><dd><?= e($r['admin_note']) ?: '—' ?></dd>
  </dl>
</section>
<?php endif;
    include __DIR__ . '/../includes/footer.php';
    exit;
}

/* ----- Danh sách ----- */
$st = gstr('status'); $q = gstr('q');
$where = ['1=1']; $p = [];
if ($st !== '' && isset(ST_APP[$st])) { $where[] = 'd.status = ?'; $p[] = $st; }
if ($q !== '') { $where[] = '(d.sender_name LIKE ? OR d.donor_name LIKE ? OR d.content LIKE ?)'; $like = '%' . $q . '%'; array_push($p, $like, $like, $like); }
$from = ' FROM donation_requests d LEFT JOIN programs pr ON pr.id = d.program_id WHERE ' . implode(' AND ', $where);
[$rows, $total, $page, $pages] = paginate('SELECT COUNT(*)' . $from,
    'SELECT d.id, d.status, d.sender_name, d.donor_name, d.received_date, d.content, d.donation_status, d.amount, d.created_at, pr.name AS pname' . $from
    . " ORDER BY (d.status = 'cho_duyet') DESC, d.created_at DESC, d.id DESC", $p);
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1>Tài trợ chờ duyệt</h1></div>
<form class="filter-bar no-print" method="get" data-autosubmit>
  <label>Trạng thái<select name="status"><option value="">Tất cả</option>
    <?php foreach (ST_APP as $k => $v): ?><option value="<?= e($k) ?>"<?= $st === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
  <label>Tìm kiếm<input type="search" name="q" value="<?= e($q) ?>" placeholder="Họ tên, nhà tài trợ, nội dung..."></label>
  <button class="btn" type="submit">Lọc</button><a class="btn btn-light" href="donation_requests.php">Xóa lọc</a>
</form>
<section class="card">
  <p class="muted"><?= (int)$total ?> mục · thông tin chờ duyệt được xếp lên đầu. Đây là thông tin người ngoài gửi từ trang công khai "Nhà tài trợ".</p>
  <div class="table-wrap"><table><thead><tr><th>Ngày nhận</th><th>Người gửi</th><th>Nhà tài trợ</th><th>Chương trình</th><th>Nội dung</th><th>Trạng thái khoản</th><th class="num">Số tiền</th><th>Duyệt</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= e(fdate($r['received_date'])) ?></td><td><?= e($r['sender_name']) ?></td><td><?= e($r['donor_name']) ?></td><td><?= e($r['pname'] ?: 'Quỹ chung') ?></td><td><?= e($r['content']) ?></td>
      <td><?= badge(ST_DONATION, $r['donation_status']) ?></td><td class="num"><?= e(money($r['amount'])) ?></td><td><?= badge(ST_APP, $r['status']) ?></td>
      <td class="actions"><a class="btn btn-sm btn-light" href="donation_requests.php?id=<?= (int)$r['id'] ?>"><?= $r['status'] === 'cho_duyet' ? 'Xem & duyệt' : ($r['status'] === 'da_duyet' ? 'Xem & sửa' : 'Xem') ?></a></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="9" class="empty">Chưa có thông tin nào.</td></tr><?php endif; ?>
  </tbody></table></div>
  <?= pager_html($page, $pages) ?>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
