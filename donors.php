<?php
/* Trang công khai "Nhà tài trợ": ai cũng gửi được thông tin tài trợ; khoản chỉ hiển thị công khai sau khi quản trị viên duyệt. */
$base = ''; $area = 'public'; $active = 'donors';
require __DIR__ . '/includes/functions.php';
ensure_user_schema();
$programs = qa("SELECT id, name, program_year FROM programs WHERE status IN ('dang_trien_khai','sap_trien_khai') ORDER BY program_year DESC, name");
$open = [];
foreach ($programs as $p) $open[(int)$p['id']] = true;

$old = ['sender_name' => '', 'donor_name' => '', 'sdt' => '', 'email' => '', 'is_anonymous' => 0, 'program_id' => 0,
        'amount' => '', 'received_date' => date('Y-m-d'), 'content' => ''];
$errs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $errs[] = 'Phiên làm việc đã hết hạn, vui lòng thử lại.';
    } elseif (trim((string)($_POST['website'] ?? '')) !== '') {
        // Ô ẩn dành cho robot: giả vờ thành công, không lưu.
        flash_set('ok', 'Đã gửi thông tin tài trợ. Vui lòng chờ quản trị viên xác nhận.');
        redirect('donors.php');
    } else {
        $old = [
            'sender_name'     => trim((string)($_POST['sender_name'] ?? '')),
            'donor_name'      => trim((string)($_POST['donor_name'] ?? '')),
            'sdt'             => clean_phone(trim((string)($_POST['sdt'] ?? ''))),
            'email'           => trim((string)($_POST['email'] ?? '')),
            'is_anonymous'    => empty($_POST['is_anonymous']) ? 0 : 1,
            'program_id'      => (int)($_POST['program_id'] ?? 0),
            'amount'          => trim((string)($_POST['amount'] ?? '')),
            'received_date'   => trim((string)($_POST['received_date'] ?? '')),
            'content'         => trim((string)($_POST['content'] ?? '')),
        ];
        $amount = (int)preg_replace('/\D/', '', $old['amount']);
        $donor  = $old['donor_name'] !== '' ? $old['donor_name'] : $old['sender_name'];
        $dt = DateTime::createFromFormat('Y-m-d', $old['received_date']);
        $dateOk = $dt && $dt->format('Y-m-d') === $old['received_date'] && $old['received_date'] >= '2000-01-01' && $old['received_date'] <= date('Y-m-d', strtotime('+1 year'));

        if ($old['sender_name'] === '' || mb_strlen($old['sender_name']) > 100) $errs[] = 'Vui lòng nhập họ và tên (tối đa 100 ký tự).';
        if (mb_strlen($donor) > 150) $errs[] = 'Tên nhà tài trợ tối đa 150 ký tự.';
        if (!valid_phone($old['sdt'])) $errs[] = 'Vui lòng nhập số điện thoại hợp lệ (VD: 0901234567).';
        if (mb_strlen($old['email']) > 150 || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errs[] = 'Vui lòng nhập email liên hệ hợp lệ.';
        if (!$dateOk) $errs[] = 'Ngày nhận không hợp lệ.';
        if ($amount < 1 || $amount > 999999999999) $errs[] = 'Số tiền không hợp lệ.';
        if ($old['program_id'] !== 0 && !isset($open[$old['program_id']])) $errs[] = 'Chương trình không hợp lệ.';
        if (mb_strlen($old['content']) > 255) $errs[] = 'Nội dung tối đa 255 ký tự.';
        if (!$errs && (int)qv('SELECT COUNT(*) FROM donation_requests WHERE ip = ? AND created_at > (NOW() - INTERVAL 1 HOUR)', [(string)($_SERVER['REMOTE_ADDR'] ?? '')]) >= 5)
            $errs[] = 'Bạn đã gửi quá nhiều lần trong 1 giờ. Vui lòng thử lại sau.';
        if (!$errs) {
          q('INSERT INTO donation_requests (sender_name, donor_name, sdt, email, is_anonymous, program_id, amount, received_date, content, donation_status, ip) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
              [$old['sender_name'], $donor, $old['sdt'], $old['email'], $old['is_anonymous'], $old['program_id'] ?: null, $amount, $old['received_date'], $old['content'], 'cam_ket', (string)($_SERVER['REMOTE_ADDR'] ?? '')]);          
         flash_set('ok', 'Đã gửi thông tin tài trợ. Vui lòng chờ quản trị viên xác nhận; khoản tài trợ chỉ hiển thị công khai sau khi được duyệt.');
            redirect('donors.php');
        }
    }
}
$title = 'Nhà tài trợ';
include __DIR__ . '/includes/header.php';
?>
<section class="hero"><h1>Nhà tài trợ</h1><p>Gửi thông tin khoản tài trợ để quản trị viên xác nhận. Khoản được duyệt sẽ xuất hiện ở trang <a href="donations.php">Tài trợ</a>.</p></section>
<?php foreach ($errs as $m): ?><div class="alert alert-err"><?= e($m) ?></div><?php endforeach; ?>
<section class="card">
  <h2>Gửi thông tin tài trợ</h2>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
    <div class="field"><label>Họ và tên <span class="req">*</span></label><input name="sender_name" required maxlength="100" value="<?= e($old['sender_name']) ?>"></div>
    <div class="field"><label>Nhà tài trợ (tên hiển thị – để trống sẽ dùng họ và tên)</label><input name="donor_name" maxlength="150" value="<?= e($old['donor_name']) ?>"></div>
    <div class="field"><label>Ngày nhận <span class="req">*</span></label><input type="date" name="received_date" required value="<?= e($old['received_date']) ?>"></div>
    <div class="field"><label>Chương trình</label>
      <select name="program_id"><option value="0">— Quỹ chung (không chỉ định) —</option>
      <?php foreach ($programs as $p): ?><option value="<?= (int)$p['id'] ?>"<?= $old['program_id'] === (int)$p['id'] ? ' selected' : '' ?>><?= e($p['name']) ?> (<?= (int)$p['program_year'] ?>)</option><?php endforeach; ?></select></div>
    <div class="field"><label>Số tiền (VNĐ) <span class="req">*</span></label><input name="amount" required inputmode="numeric" placeholder="VD: 5000000" value="<?= e($old['amount']) ?>"></div>
    <div class="field"><label>Nội dung</label><input name="content" maxlength="255" placeholder="VD: Ủng hộ học bổng Khuyến học" value="<?= e($old['content']) ?>"></div>
    <div class="field"><label>Số điện thoại (không công khai) <span class="req">*</span></label><input type="tel" name="sdt" required maxlength="20" placeholder="VD: 0901234567" value="<?= e($old['sdt']) ?>"></div>
    <div class="field"><label>Email liên hệ (nhận xác nhận, không công khai) <span class="req">*</span></label><input type="email" name="email" required maxlength="150" placeholder="VD: ten@gmail.com" value="<?= e($old['email']) ?>"></div>
    <div class="field"><label>&nbsp;</label><label style="font-weight:400"><input type="checkbox" name="is_anonymous" value="1" style="width:auto"<?= $old['is_anonymous'] ? ' checked' : '' ?>> Hiển thị là "Nhà tài trợ ẩn danh"</label></div>
    <div class="field full pay-box" id="payBox" hidden>
      <h3>Thông tin chuyển khoản</h3>
      <div class="pay-grid">
        <div class="pay-qr"><img src="assets/qr_vietcombank.png" alt="Mã QR chuyển khoản Vietcombank"></div>
        <dl class="pay-info">
          <dt>Ngân hàng</dt><dd><?= e(BANK_NAME) ?></dd>
          <dt>Chủ tài khoản</dt><dd><?= e(BANK_HOLDER) ?></dd>
          <dt>Số tài khoản</dt><dd><span id="payAcc"><?= e(BANK_ACCOUNT) ?></span> <button type="button" class="btn-copy" data-copy="payAcc">Sao chép</button></dd>
          <dt>Số tiền (VNĐ)</dt><dd><strong id="payAmount">0</strong> <button type="button" class="btn-copy" data-copy="payAmount" data-digits="1">Sao chép</button></dd>
          <dt>Nội dung chuyển khoản</dt><dd><span id="payContent"></span> <button type="button" class="btn-copy" data-copy="payContent">Sao chép</button></dd>
        </dl>
      </div>
      <p class="muted">Quét mã QR bằng ứng dụng ngân hàng, nhập đúng số tiền và nội dung ở trên, rồi bấm "Gửi đến quản trị viên" để quỹ đối chiếu.</p>
    </div>
    <div class="field full"><button class="btn" type="submit">Gửi đến quản trị viên</button></div>
  </form>
  <p class="muted">Thông tin sẽ được quản trị viên kiểm tra; khoản tài trợ chỉ hiển thị công khai và tính vào số liệu sau khi được duyệt.</p>
</section>
<script>
(function () {
  var f = document.querySelector('form.form-grid'); if (!f) return;
  var box = document.getElementById('payBox');
  var el = function (n) { return f.elements[n]; };
  function plain(t) { // bỏ dấu tiếng Việt để ngân hàng không làm mất chữ
    return t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/Đ/g, 'D');
  }
  function update() {
    var name = el('sender_name').value.trim();
    var date = el('received_date').value;
    var amount = parseInt(el('amount').value.replace(/\D/g, ''), 10) || 0;
    var ready = name !== '' && date !== '' && amount > 0;
    box.hidden = !ready;
    if (!ready) return;
    var donor = el('donor_name').value.trim();
    var anon = el('is_anonymous').checked;
    var opt = el('program_id').options[el('program_id').selectedIndex];
    var prog = el('program_id').value === '0' ? 'Quy chung' : opt.text;
    var parts = [plain(name).replace(/\s+/g, '') + '.', plain(donor || name) + '.', plain(prog)];
    document.getElementById('payAmount').textContent = amount.toLocaleString('vi-VN');
    document.getElementById('payContent').textContent = parts.join(' ');
  }
  f.addEventListener('input', update); f.addEventListener('change', update); update();
  box.querySelectorAll('.btn-copy').forEach(function (b) {
    b.addEventListener('click', function () {
      var t = document.getElementById(b.dataset.copy).textContent.trim();
      if (b.dataset.digits) t = t.replace(/\D/g, '');
      var done = function () { var o = b.textContent; b.textContent = 'Đã chép'; setTimeout(function () { b.textContent = o; }, 1500); };
      if (navigator.clipboard) navigator.clipboard.writeText(t).then(done); else { var x = document.createElement('textarea'); x.value = t; document.body.appendChild(x); x.select(); document.execCommand('copy'); x.remove(); done(); }
    });
  });
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>