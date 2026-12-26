<?php
/* Ảnh người nhận học bổng hiển thị ở trang chủ – chỉ quản trị viên được thêm, sửa, xóa. */
require __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) { flash_set('err', 'Tổng dung lượng ảnh quá lớn. Hãy chọn ít ảnh hơn.'); redirect('photos.php'); }
    if (!csrf_ok()) { flash_set('err', 'Phiên làm việc đã hết hạn. Vui lòng thử lại.'); redirect('photos.php'); }
    $a = (string)($_POST['action'] ?? '');
    $caption = mb_substr(trim((string)($_POST['caption'] ?? '')), 0, 200);
    $id = (int)($_POST['id'] ?? 0);

    if ($a === 'upload') {
        $f = $_FILES['photos'] ?? null;
        $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        $ok = 0; $bad = [];
        if (!is_dir(PHOTO_DIR)) @mkdir(PHOTO_DIR, 0755, true);
        foreach ((array)($f['name'] ?? []) as $i => $name) {
            if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
            $tmp = $f['tmp_name'][$i];
            $info = ($f['error'][$i] === UPLOAD_ERR_OK && is_uploaded_file($tmp)) ? @getimagesize($tmp) : false;
            if (!$info || !isset($types[$info[2]]) || $f['size'][$i] > PHOTO_MAX) { $bad[] = basename((string)$name); continue; }
            $file = bin2hex(random_bytes(16)) . '.' . $types[$info[2]];
            if (!@move_uploaded_file($tmp, PHOTO_DIR . $file)) { $bad[] = basename((string)$name); continue; }
            q('INSERT INTO recipient_photos (file_path, caption) VALUES (?,?)', [$file, $caption]);
            log_action('Thêm ảnh', 'recipient_photos', (int)db()->lastInsertId(), $caption);
            $ok++;
        }
        if ($ok) flash_set('ok', 'Đã đăng ' . $ok . ' ảnh lên trang chủ.');
        if ($bad) flash_set('err', 'Không đăng được: ' . implode(', ', $bad) . '. Chỉ nhận JPG, PNG, WEBP, tối đa 5 MB mỗi ảnh.');
        if (!$ok && !$bad) flash_set('err', 'Bạn chưa chọn ảnh.');
    } elseif ($a === 'article') {
        $t = trim((string)($_POST['title'] ?? ''));
        $t = mb_substr($t, 0, 200);
        $b = mb_substr(trim((string)($_POST['body'] ?? '')), 0, 10000);
        if (!q1('SELECT id FROM recipient_photos WHERE id=?', [$id])) flash_set('err', 'Hãy chọn một ảnh.');
        elseif ($t === '' || $b === '') flash_set('err', 'Hãy nhập đủ tiêu đề và nội dung.');
        else {
            q('REPLACE INTO app_settings (k, v) VALUES (?,?)', ['photo_news_' . $id, json_encode(['title' => $t, 'body' => $b], JSON_UNESCAPED_UNICODE)]);
            log_action('Lưu bài báo', 'recipient_photos', $id, $t);
            flash_set('ok', 'Đã lưu bài báo.');
        }
    } elseif ($a === 'article_delete' && $id) {
        q('DELETE FROM app_settings WHERE k=?', ['photo_news_' . $id]);
        log_action('Xóa bài báo', 'recipient_photos', $id);
        flash_set('ok', 'Đã xóa bài báo.');
    } elseif ($a === 'caption' && $id) {
        q('UPDATE recipient_photos SET caption=? WHERE id=?', [$caption, $id]);
        log_action('Sửa ảnh', 'recipient_photos', $id, $caption);
        flash_set('ok', 'Đã lưu chú thích.');
    } elseif ($a === 'delete' && $id) {
        $row = q1('SELECT file_path FROM recipient_photos WHERE id=?', [$id]);
        if ($row) {
            q('DELETE FROM recipient_photos WHERE id=?', [$id]);
            q('DELETE FROM app_settings WHERE k=?', ['photo_news_' . $id]);
            $path = PHOTO_DIR . basename($row['file_path']);
            if (is_file($path)) @unlink($path);
            log_action('Xóa ảnh', 'recipient_photos', $id);
            flash_set('ok', 'Đã xóa ảnh.');
        }
    }
    redirect('photos.php');
}

$photos = recipient_photos();
$arts = photo_articles();
$edit = (int)($_GET['edit'] ?? 0);
$cur = $arts[$edit] ?? ['title' => '', 'body' => ''];
$base = '../'; $area = 'admin'; $active = 'photos'; $title = 'Ảnh học bổng';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1>Ảnh người nhận học bổng</h1><a class="btn btn-light" href="../index.php#anh-hoc-bong">Xem trên trang chủ</a></div>
<section class="card">
  <h2>Thêm ảnh</h2>
  <form method="post" enctype="multipart/form-data" class="form-grid one-col">
    <?= csrf_field() ?><input type="hidden" name="action" value="upload">
    <div class="field"><label>Chọn ảnh (có thể chọn nhiều ảnh) <span class="req">*</span></label><input type="file" name="photos[]" accept=".jpg,.jpeg,.png,.webp" multiple required>
      <span class="muted">JPG, PNG hoặc WEBP, tối đa 5 MB mỗi ảnh.</span></div>
    <div class="field"><label>Chú thích</label><input name="caption" maxlength="200" placeholder="VD: Lễ trao học bổng Khuyến học 2026"></div>
    <div><button class="btn" type="submit">Đăng ảnh</button></div>
  </form>
</section>
<section class="card" id="bai-bao">
  <h2>Tạo bài báo cho ảnh</h2>
  <form method="post" class="form-grid one-col">
    <?= csrf_field() ?><input type="hidden" name="action" value="article">
    <div class="field"><label>Ảnh <span class="req">*</span></label><select name="id" required><option value="">Chọn ảnh</option>
      <?php foreach ($photos as $p): $pid = (int)$p['id']; ?><option value="<?= $pid ?>"<?= $pid === $edit ? ' selected' : '' ?>><?= e($p['caption'] ?: 'Ảnh số ' . $pid) ?><?= isset($arts[$pid]) ? ' (đã có bài)' : '' ?></option><?php endforeach; ?>
    </select></div>
    <div class="field"><label>Tiêu đề <span class="req">*</span></label><input name="title" maxlength="200" required value="<?= e($cur['title']) ?>"></div>
    <div class="field"><label>Nội dung <span class="req">*</span></label><textarea name="body" rows="8" maxlength="10000" required><?= e($cur['body']) ?></textarea></div>
    <div><button class="btn" type="submit">Lưu bài báo</button></div>
  </form>
</section>
<section class="card">
  <h2>Ảnh đã đăng (<?= count($photos) ?>)</h2>
  <?php if (!$photos): ?><p class="empty">Chưa có ảnh nào.</p><?php endif; ?>
  <div class="gallery">
  <?php foreach ($photos as $p): ?>
    <figure>
      <img src="../anh_hoc_bong/<?= e($p['file_path']) ?>" alt="<?= e($p['caption'] ?: 'Ảnh người nhận học bổng') ?>" loading="lazy">
      <figcaption>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="caption"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
          <input name="caption" maxlength="200" aria-label="Chú thích" placeholder="Chú thích" value="<?= e($p['caption']) ?>"><button class="btn btn-sm" type="submit">Lưu</button></form>
        <?php if (isset($arts[(int)$p['id']])): ?>
        <form method="post" data-confirm="Xóa bài báo của ảnh này?"><?= csrf_field() ?><input type="hidden" name="action" value="article_delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
          <a class="btn btn-sm btn-light" href="photos.php?edit=<?= (int)$p['id'] ?>#bai-bao">Sửa bài báo</a><button class="btn btn-sm btn-light" type="submit">Xóa bài báo</button></form>
        <?php endif; ?>
        <form method="post" data-confirm="Xóa ảnh này?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
          <button class="btn btn-sm btn-danger" type="submit">Xóa ảnh</button></form>
      </figcaption>
    </figure>
  <?php endforeach; ?>
  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
