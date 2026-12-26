<?php
/* Quản lý tin tức (đăng bài, sửa, xóa, ảnh bìa) – chỉ quản trị viên. */
require __DIR__ . '/../includes/functions.php';
require_admin();
$me = admin_user();
const NEWS_IMG_MAX_EXTRA = 10;

/* Lưu một tệp ảnh tải lên, trả về [tên tệp|null, lỗi|null]. */
function news_store_image(string $tmp, int $size): array {
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    $info = is_uploaded_file($tmp) ? @getimagesize($tmp) : false;
    if (!$info || !isset($types[$info[2]]) || $size > PHOTO_MAX) return [null, 'Ảnh không hợp lệ (chỉ JPG, PNG, WEBP, tối đa 5 MB mỗi ảnh).'];
    if (!is_dir(PHOTO_DIR)) @mkdir(PHOTO_DIR, 0755, true);
    $name = 'news_' . bin2hex(random_bytes(14)) . '.' . $types[$info[2]];
    return @move_uploaded_file($tmp, PHOTO_DIR . $name) ? [$name, null] : [null, 'Không lưu được ảnh trên máy chủ.'];
}
function news_unlink(?string $path): void {
    if ($path && is_file(PHOTO_DIR . basename($path))) @unlink(PHOTO_DIR . basename($path));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash_set('err', 'Dữ liệu tải lên quá lớn (ảnh bìa tối đa 5 MB).');
        redirect('news.php');
    }
    if (!csrf_ok()) {
        flash_set('err', 'Phiên làm việc đã hết hạn. Vui lòng thử lại.');
        redirect('news.php');
    }
    $action = (string)($_POST['action'] ?? '');
    $id     = (int)($_POST['id'] ?? 0);

    if ($action === 'delete' && $id > 0) {
        $row = q1('SELECT image_path FROM news WHERE id = ?', [$id]);
        if (!$row) {
            flash_set('err', 'Bài viết không tồn tại.');
        } else {
            $extra = array_column(qa('SELECT file_path FROM news_images WHERE news_id = ?', [$id]), 'file_path');
            q('DELETE FROM news WHERE id = ?', [$id]);
            foreach ($extra as $fp) news_unlink($fp);
            if ($row['image_path']) {
                $oldPath = PHOTO_DIR . basename($row['image_path']);
                if (is_file($oldPath)) @unlink($oldPath);
            }
            log_action('Xóa tin tức', 'news', $id);
            flash_set('ok', 'Đã xóa bài viết.');
        }
        redirect('news.php');
    }

    if ($action === 'del_image') {
        $iid = (int)($_POST['image_id'] ?? 0);
        $im = q1('SELECT file_path, news_id FROM news_images WHERE id = ?', [$iid]);
        if ($im) {
            q('DELETE FROM news_images WHERE id = ?', [$iid]);
            news_unlink($im['file_path']);
            log_action('Xóa ảnh tin tức', 'news', (int)$im['news_id']);
            flash_set('ok', 'Đã xóa ảnh.');
            redirect('news.php?edit=' . (int)$im['news_id']);
        }
        redirect('news.php');
    }

    if ($action === 'save') {
        $vals = [
            'title'        => trim((string)($_POST['title'] ?? '')),
            'summary'      => trim((string)($_POST['summary'] ?? '')),
            'content'      => trim((string)($_POST['content'] ?? '')),
            'published_at' => trim((string)($_POST['published_at'] ?? '')),
            'is_published' => empty($_POST['is_published']) ? 0 : 1,
            'program_id'   => (int)($_POST['program_id'] ?? 0) ?: null,
        ];
        $removeImg = !empty($_POST['remove_image']);
        $errs = [];

        $existing = $id > 0 ? q1('SELECT * FROM news WHERE id = ?', [$id]) : null;
        if ($id > 0 && !$existing) {
            flash_set('err', 'Không tìm thấy bài viết.');
            redirect('news.php');
        }

        if ($vals['title'] === '' || mb_strlen($vals['title']) > 200) $errs[] = 'Vui lòng nhập tiêu đề (tối đa 200 ký tự).';
        if (mb_strlen($vals['summary']) > 400) $errs[] = 'Tóm tắt tối đa 400 ký tự.';
        if ($vals['content'] === '' || mb_strlen($vals['content']) > 20000) $errs[] = 'Vui lòng nhập nội dung bài viết (tối đa 20.000 ký tự).';
        if ($vals['program_id'] !== null && !qv('SELECT COUNT(*) FROM programs WHERE id = ?', [$vals['program_id']])) $errs[] = 'Chương trình học bổng không tồn tại.';
        $dt = DateTime::createFromFormat('Y-m-d', $vals['published_at']);
        if (!$dt || $dt->format('Y-m-d') !== $vals['published_at']) $errs[] = 'Ngày đăng không hợp lệ.';

        $newImage = null;
        $f = $_FILES['image'] ?? null;
        if (!$errs && is_array($f) && !is_array($f['error']) && $f['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($f['error'] !== UPLOAD_ERR_OK) $errs[] = 'Ảnh bìa không hợp lệ. Chỉ nhận JPG, PNG, WEBP, tối đa 5 MB.';
            else { [$newImage, $ie] = news_store_image($f['tmp_name'], (int)$f['size']); if ($ie) $errs[] = 'Ảnh bìa: ' . $ie; }
        }

        // Ảnh chèn thêm (nhiều ảnh)
        $extraNew = []; $extraCaps = [];
        $fx = $_FILES['images'] ?? null;
        if (!$errs && $fx && is_array($fx['error'])) {
            $have = $id > 0 ? (int)qv('SELECT COUNT(*) FROM news_images WHERE news_id = ?', [$id]) : 0;
            $cnt = 0;
            foreach ($fx['error'] as $i => $er) {
                if ($er === UPLOAD_ERR_NO_FILE) continue;
                if (++$cnt + $have > NEWS_IMG_MAX_EXTRA) { $errs[] = 'Mỗi bài tối đa ' . NEWS_IMG_MAX_EXTRA . ' ảnh chèn thêm.'; break; }
                if ($er !== UPLOAD_ERR_OK) { $errs[] = 'Có ảnh chèn không tải lên được (tối đa 5 MB mỗi ảnh).'; break; }
                [$nm, $ie] = news_store_image($fx['tmp_name'][$i], (int)$fx['size'][$i]);
                if ($ie) { $errs[] = $ie; break; }
                $extraNew[] = $nm;
                $extraCaps[] = mb_substr(trim((string)($_POST['captions'][$i] ?? '')), 0, 200);
            }
            if ($errs) { foreach ($extraNew as $nm) news_unlink($nm); $extraNew = []; }
        }
        if ($errs && $newImage !== null) { news_unlink($newImage); $newImage = null; }

        if (!$errs) {
            $imgToSave = $existing ? $existing['image_path'] : null;
            if ($newImage !== null) {
                if ($imgToSave) {
                    $oldPath = PHOTO_DIR . basename($imgToSave);
                    if (is_file($oldPath)) @unlink($oldPath);
                }
                $imgToSave = $newImage;
            } elseif ($removeImg && $imgToSave) {
                $oldPath = PHOTO_DIR . basename($imgToSave);
                if (is_file($oldPath)) @unlink($oldPath);
                $imgToSave = null;
            }

            if ($id > 0) {
                q('UPDATE news SET title=?, summary=?, content=?, image_path=?, program_id=?, published_at=?, is_published=? WHERE id=?',
                  [$vals['title'], $vals['summary'], $vals['content'], $imgToSave, $vals['program_id'], $vals['published_at'], $vals['is_published'], $id]);
                log_action('Sửa tin tức', 'news', $id, $vals['title']);
                flash_set('ok', 'Đã cập nhật bài viết.');
            } else {
                q('INSERT INTO news (title, summary, content, image_path, program_id, published_at, is_published, author_id) VALUES (?,?,?,?,?,?,?,?)',
                  [$vals['title'], $vals['summary'], $vals['content'], $imgToSave, $vals['program_id'], $vals['published_at'], $vals['is_published'], $me['id']]);
                $id = (int)db()->lastInsertId();
                log_action('Đăng tin tức', 'news', $id, $vals['title']);
                flash_set('ok', 'Đã đăng bài viết mới.');
            }
            foreach ($extraNew as $i => $nm) q('INSERT INTO news_images (news_id, file_path, caption) VALUES (?,?,?)', [$id, $nm, $extraCaps[$i]]);
            redirect('news.php');
        }
        $form = ['id' => $id, 'values' => $vals + ['image_path' => $existing['image_path'] ?? null], 'errors' => $errs];
    }
}

if (!isset($form)) {
    if (isset($_GET['new'])) {
        $form = ['id' => 0, 'values' => ['title' => '', 'summary' => '', 'content' => '', 'published_at' => date('Y-m-d'), 'is_published' => 1, 'image_path' => null, 'program_id' => (int)($_GET['prog'] ?? 0) ?: null], 'errors' => []];
    } elseif (isset($_GET['edit'])) {
        $eid = (int)$_GET['edit'];
        $row = q1('SELECT * FROM news WHERE id = ?', [$eid]);
        if (!$row) { flash_set('err', 'Không tìm thấy bài viết.'); redirect('news.php'); }
        $form = ['id' => $eid, 'values' => $row, 'errors' => []];
    } else {
        $form = null;
    }
}

$kw = gstr('q');
$where = '1=1'; $params = [];
if ($kw !== '') {
    $where = '(n.title LIKE ? OR n.summary LIKE ?)';
    $params = ['%' . $kw . '%', '%' . $kw . '%'];
}
[$rows, $total, $pg, $pages] = paginate(
    "SELECT COUNT(*) FROM news n WHERE $where",
    "SELECT n.id, n.title, n.published_at, n.is_published, n.views, n.image_path, (SELECT name FROM programs p WHERE p.id=n.program_id) AS pname FROM news n WHERE $where ORDER BY n.published_at DESC, n.id DESC",
    $params,
    15
);

$base = '../'; $area = 'admin'; $active = 'news'; $title = 'Tin tức';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <h1>Quản lý tin tức</h1>
  <?php if (!$form): ?><a class="btn" href="news.php?new=1">+ Đăng tin mới</a><?php endif; ?>
</div>

<?php if ($form): $v = $form['values']; ?>
<section class="card">
  <h2><?= $form['id'] ? 'Sửa bài viết #' . (int)$form['id'] : 'Đăng bài viết mới' ?></h2>
  <?php foreach ($form['errors'] as $m): ?><div class="alert alert-err"><?= e($m) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data" class="form-grid">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">
    <div class="field full">
      <label>Tiêu đề bài viết <span class="req">*</span></label>
      <input name="title" required maxlength="200" value="<?= e($v['title']) ?>" placeholder="VD: Lễ trao học bổng năm học 2026–2027">
    </div>
    <div class="field">
      <label>Ngày đăng <span class="req">*</span></label>
      <input type="date" name="published_at" required value="<?= e($v['published_at']) ?>">
    </div>
    <div class="field">
      <label>Trạng thái hiển thị</label>
      <label style="font-weight:400;margin-top:8px"><input type="checkbox" name="is_published" value="1"<?= !empty($v['is_published']) ? ' checked' : '' ?>> Hiển thị công khai trên trang chủ &amp; mục Tin tức</label>
    </div>
    <div class="field full">
      <label>Gắn với chương trình học bổng (hiển thị công khai số suất, đã trao, còn lại)</label>
      <select name="program_id">
        <option value="">— Tin chung, không gắn chương trình —</option>
        <?php foreach (qa('SELECT id, name, program_year, slots FROM programs ORDER BY program_year DESC, name') as $pr): ?>
          <option value="<?= (int)$pr['id'] ?>"<?= (int)($v['program_id'] ?? 0) === (int)$pr['id'] ? ' selected' : '' ?>><?= e($pr['name']) ?> (<?= (int)$pr['program_year'] ?>) – <?= (int)$pr['slots'] > 0 ? (int)$pr['slots'] . ' suất' : 'chưa nhập số suất' ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field full">
      <label>Tóm tắt ngắn (Sapo hiển thị ở danh sách và đầu bài báo)</label>
      <textarea name="summary" rows="2" maxlength="400" placeholder="1–2 câu tóm tắt nội dung chính..."><?= e($v['summary']) ?></textarea>
    </div>
    <div class="field full">
      <label>Nội dung bài báo <span class="req">*</span></label>
      <textarea name="content" rows="10" required maxlength="20000" placeholder="Nhập nội dung bài viết. Xuống dòng 2 lần (Enter 2 lần) để tách đoạn văn bản rõ ràng."><?= e($v['content']) ?></textarea>
    </div>
    <div class="field full">
      <label>Ảnh bìa bài viết (JPG, PNG, WEBP – tối đa 5 MB, không bắt buộc)</label>
      <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp">
      <?php if (!empty($v['image_path']) && is_file(PHOTO_DIR . basename($v['image_path']))): ?>
        <div style="margin-top:10px;display:flex;align-items:center;gap:12px;flex-wrap:wrap">
          <img src="../anh_hoc_bong/<?= e($v['image_path']) ?>" alt="" style="width:140px;height:90px;object-fit:cover;border-radius:8px;border:1px solid var(--line)">
          <label style="font-weight:400"><input type="checkbox" name="remove_image" value="1"> Xóa ảnh bìa hiện tại</label>
        </div>
      <?php endif; ?>
    </div>
    <div class="field full">
      <label>Chèn thêm ảnh vào bài (chọn được nhiều ảnh, JPG/PNG/WEBP ≤ 5 MB mỗi ảnh, tối đa <?= NEWS_IMG_MAX_EXTRA ?> ảnh)</label>
      <input type="file" name="images[]" id="newsImages" accept=".jpg,.jpeg,.png,.webp" multiple>
      <div id="newsCaps"></div>
      <?php $gal = $form['id'] ? qa('SELECT id, file_path, caption FROM news_images WHERE news_id = ? ORDER BY id', [(int)$form['id']]) : []; ?>
      <?php if ($gal): ?>
        <div class="gallery" style="margin-top:12px">
        <?php foreach ($gal as $gi): if (!news_image_ok($gi['file_path'])) continue; ?>
          <figure>
            <img src="../anh_hoc_bong/<?= e($gi['file_path']) ?>" alt="<?= e($gi['caption']) ?>">
            <figcaption><?= e($gi['caption'] !== '' ? $gi['caption'] : 'Ảnh chèn') ?>
              <button class="btn btn-sm btn-danger" type="submit" name="action" value="del_image" formnovalidate formaction="news.php" onclick="document.getElementById('delImg').value=<?= (int)$gi['id'] ?>;return confirm('Xóa ảnh này?')">Xóa ảnh</button>
            </figcaption>
          </figure>
        <?php endforeach; ?>
        </div>
        <input type="hidden" name="image_id" id="delImg" value="">
      <?php endif; ?>
    </div>
    <div class="form-actions">
      <button class="btn" type="submit">Lưu bài viết</button>
      <a class="btn btn-light" href="news.php">Hủy</a>
    </div>
  </form>
</section>
<script>
(function(){var i=document.getElementById('newsImages'),c=document.getElementById('newsCaps');if(!i)return;
i.addEventListener('change',function(){c.innerHTML='';Array.prototype.forEach.call(i.files,function(f,n){
var l=document.createElement('label');l.style.cssText='display:block;font-weight:400;margin-top:6px';l.textContent='Chú thích cho '+f.name+': ';
var t=document.createElement('input');t.type='text';t.name='captions['+n+']';t.maxLength=200;t.style.maxWidth='420px';l.appendChild(t);c.appendChild(l);});});})();
</script>
<?php endif; ?>

<form class="search-bar no-print" method="get">
  <input type="search" name="q" value="<?= e($kw) ?>" placeholder="Tìm tiêu đề, tóm tắt...">
  <button class="btn" type="submit">Tìm</button>
  <?php if ($kw !== ''): ?><a class="btn btn-light" href="news.php">Xóa tìm</a><?php endif; ?>
</form>

<p class="muted"><?= (int)$total ?> bài viết</p>
<div class="table-wrap">
  <table>
    <thead>
      <tr><th>Ngày đăng</th><th>Tiêu đề</th><th>Trạng thái</th><th class="num">Lượt xem</th><th class="no-print"></th></tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e(fdate($r['published_at'])) ?></td>
        <td><strong><?= e($r['title']) ?></strong><?= $r['pname'] ? '<br><span class="muted">' . e($r['pname']) . '</span>' : '' ?></td>
        <td><?= (int)$r['is_published'] ? '<span class="badge badge-ok">Đã đăng</span>' : '<span class="badge badge-warn">Bản nháp</span>' ?></td>
        <td class="num"><?= number_format((int)$r['views']) ?></td>
        <td class="actions no-print">
          <a class="btn btn-sm btn-light" href="../news.php?id=<?= (int)$r['id'] ?>" target="_blank" rel="noopener">Xem</a>
          <a class="btn btn-sm btn-light" href="news.php?edit=<?= (int)$r['id'] ?>">Sửa</a>
          <form class="inline-form" method="post" data-confirm="Bạn chắc chắn muốn xóa bài viết này?">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="btn btn-sm btn-danger" type="submit">Xóa</button>
          </form>
        </td>
      </tr>
    <?php endforeach; if (!$rows): ?>
      <tr><td colspan="5" class="empty">Chưa có bài viết nào.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>
<?= pager_html($pg, $pages) ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
