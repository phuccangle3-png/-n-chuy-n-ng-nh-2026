<?php
/* Trang công khai: danh sách tin tức & chi tiết bài báo tin tức (news.php?id=...). */
$base = ''; $area = 'public'; $active = 'news';
require __DIR__ . '/includes/functions.php';
ensure_user_schema();

$id = (int)gstr('id');
if ($id > 0) {
    $cond = is_admin() ? '' : ' AND n.is_published = 1';
    $art = q1("SELECT n.*, a.full_name AS author_name FROM news n LEFT JOIN admins a ON a.id = n.author_id WHERE n.id = ?$cond", [$id]);
    if (!$art) {
        flash_set('err', 'Không tìm thấy bài viết.');
        redirect('news.php');
    }
    if ((int)$art['is_published'] === 1) {
        try { q('UPDATE news SET views = views + 1 WHERE id = ?', [$id]); $art['views'] = (int)$art['views'] + 1; } catch (Throwable $ex) {}
    }
    $prog = $art['program_id'] ? program_slots((int)$art['program_id']) : null;
    $gallery = qa('SELECT file_path, caption FROM news_images WHERE news_id = ? ORDER BY id', [$id]);
    $others = qa('SELECT n.id, n.title, n.summary, n.image_path, n.published_at, n.views, p.name AS pname, p.slots AS pslots FROM news n LEFT JOIN programs p ON p.id = n.program_id WHERE n.is_published = 1 AND n.id <> ? ORDER BY n.published_at DESC, n.id DESC LIMIT 3', [$id]);
    $title = $art['title'];
    include __DIR__ . '/includes/header.php';
    $coverOk = is_string($art['image_path']) && preg_match('/^[a-z0-9_]+\.(jpg|png|webp)$/i', $art['image_path']) && is_file(PHOTO_DIR . $art['image_path']);
    $paras = preg_split("/\r?\n\s*\r?\n/", trim((string)$art['content'])) ?: [];
?>
<nav class="breadcrumb no-print" aria-label="Đường dẫn">
  <a href="index.php">Trang chủ</a> <span>›</span> <a href="news.php">Tin tức</a> <span>›</span> <span><?= e($art['title']) ?></span>
</nav>

<article class="card article-shell">
  <header class="article-header">
    <div class="article-tags">
      <span class="badge badge-info">Tin tức quỹ học bổng</span>
      <?php if (!(int)$art['is_published']): ?><span class="badge badge-warn">Bản nháp (chỉ quản trị thấy)</span><?php endif; ?>
    </div>
    <h1><?= e($art['title']) ?></h1>
    <div class="article-meta">
      <span>📅 Đăng ngày <?= e(fdate($art['published_at'])) ?></span>
      <span>✍️ <?= e($art['author_name'] ?: 'Ban quản lý Quỹ') ?></span>
      <span>👁️ <?= number_format((int)$art['views']) ?> lượt xem</span>
    </div>
  </header>

  <?php if ($art['summary'] !== ''): ?>
    <p class="article-lead"><?= e($art['summary']) ?></p>
  <?php endif; ?>

  <?php if ($coverOk): ?>
    <figure class="article-cover">
      <img src="anh_hoc_bong/<?= e($art['image_path']) ?>" alt="<?= e($art['title']) ?>">
    </figure>
  <?php endif; ?>

  <?php if ($prog): ?>
    <aside class="slot-box">
      <h3><?= e($prog['name']) ?> (<?= (int)$prog['program_year'] ?>) <?= badge(ST_PROGRAM, $prog['status']) ?></h3>
      <?php if ((int)$prog['slots'] > 0): ?>
      <div class="slot-stats">
        <div><strong><?= (int)$prog['slots'] ?></strong><span>Số suất</span></div>
        <div><strong><?= (int)$prog['awarded'] ?></strong><span>Đã trao</span></div>
        <div><strong><?= (int)$prog['remaining'] ?></strong><span>Còn lại</span></div>
      </div>
      <?php else: ?><p class="muted">Chưa công bố số suất.</p><?php endif; ?>
      <a href="recipients.php?prog=<?= (int)$prog['id'] ?>">Xem sinh viên nhận học bổng →</a>
    </aside>
  <?php endif; ?>

  <div class="article-body">
    <?php foreach ($paras as $para): $para = trim($para); if ($para === '') continue; ?>
      <p><?= nl2br(e($para)) ?></p>
    <?php endforeach; ?>
  </div>

  <?php if ($gallery): ?>
    <div class="gallery article-gallery">
      <?php foreach ($gallery as $g): if (!news_image_ok($g['file_path'])) continue; ?>
        <figure><a href="anh_hoc_bong/<?= e($g['file_path']) ?>" target="_blank" rel="noopener"><img src="anh_hoc_bong/<?= e($g['file_path']) ?>" alt="<?= e($g['caption'] ?: $art['title']) ?>" loading="lazy"></a>
        <?php if ($g['caption'] !== ''): ?><figcaption><?= e($g['caption']) ?></figcaption><?php endif; ?></figure>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <footer class="article-footer no-print">
    <a class="btn btn-light" href="news.php">← Tất cả tin tức</a>
    <div class="toolbar">
      <?php if (is_admin()): ?><a class="btn btn-light" href="admin/news.php?edit=<?= (int)$art['id'] ?>">Sửa bài viết</a><?php endif; ?>
      <button class="btn" type="button" data-print>In bài viết</button>
    </div>
  </footer>
</article>

<?php if ($others): ?>
<section class="no-print">
  <div class="section-head">
    <h2>Tin tức khác</h2>
    <a class="section-link" href="news.php">Xem tất cả →</a>
  </div>
  <div class="news-grid">
    <?php foreach ($others as $o) echo news_card_html($o); ?>
  </div>
</section>
<?php endif; ?>

<?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

/* ----- Danh sách tin tức ----- */
$q = gstr('q');
$w = ['n.is_published = 1']; $p = [];
if ($q !== '') {
    $w[] = '(n.title LIKE ? OR n.summary LIKE ? OR n.content LIKE ?)';
    $like = '%' . $q . '%';
    array_push($p, $like, $like, $like);
}
$where = ' WHERE ' . implode(' AND ', $w);
[$rows, $total, $pg, $pages] = paginate(
    "SELECT COUNT(*) FROM news n $where",
    "SELECT n.id, n.title, n.summary, n.image_path, n.published_at, n.views, p.name AS pname, p.slots AS pslots FROM news n LEFT JOIN programs p ON p.id = n.program_id $where ORDER BY n.published_at DESC, n.id DESC",
    $p,
    9
);
$title = 'Tin tức';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <h1>Tin tức &amp; Sự kiện</h1>
  <?php if (is_admin()): ?><a class="btn" href="admin/news.php?new=1">+ Đăng tin mới</a><?php endif; ?>
</div>
<?php
$progs = qa("SELECT p.id, p.name, p.program_year, p.slots, p.status, p.start_date, p.end_date,
             (SELECT COUNT(*) FROM awards a WHERE a.program_id = p.id) AS awarded
             FROM programs p ORDER BY FIELD(p.status,'dang_trien_khai','sap_trien_khai','da_ket_thuc'), p.program_year DESC, p.name LIMIT 6");
if ($progs && $q === ''): ?>
<section class="no-print">
  <div class="section-head">
    <h2>Chương trình học bổng &amp; số suất</h2>
    <div class="toolbar">
      <?php if (is_admin()): ?><a class="btn btn-sm btn-light" href="admin/programs.php?new=1">+ Thêm chương trình</a><?php endif; ?>
      <a class="section-link" href="scholarships.php">Xem tất cả →</a>
    </div>
  </div>
  <div class="cards">
  <?php foreach ($progs as $pr): $rem = max(0, (int)$pr['slots'] - (int)$pr['awarded']); ?>
    <article class="card program">
      <h3><?= e($pr['name']) ?> <?= badge(ST_PROGRAM, $pr['status']) ?></h3>
      <p class="muted">Năm <?= (int)$pr['program_year'] ?><?= $pr['start_date'] ? ' · ' . e(fdate($pr['start_date'])) . ' – ' . e(fdate($pr['end_date'])) : '' ?></p>
      <?php if ((int)$pr['slots'] > 0): ?>
      <div class="slot-stats">
        <div><strong><?= (int)$pr['slots'] ?></strong><span>Số suất</span></div>
        <div><strong><?= (int)$pr['awarded'] ?></strong><span>Đã trao</span></div>
        <div><strong><?= $rem ?></strong><span>Còn lại</span></div>
      </div>
      <?php else: ?><p class="muted">Chưa công bố số suất.</p><?php endif; ?>
      <a href="recipients.php?prog=<?= (int)$pr['id'] ?>">Xem sinh viên nhận học bổng →</a>
    </article>
  <?php endforeach; ?>
  </div>
</section>
<div class="section-head"><h2>Tin tức &amp; thông báo trao học bổng</h2></div>
<?php endif; ?>
<form class="search-bar no-print" method="get">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm bài viết, từ khóa...">
  <button class="btn" type="submit">Tìm</button>
  <?php if ($q !== ''): ?><a class="btn btn-light" href="news.php">Xóa tìm</a><?php endif; ?>
</form>
<p class="muted"><?= (int)$total ?> bài viết</p>

<?php if (!$rows): ?>
  <section class="card"><p class="empty">Chưa có bài viết tin tức nào phù hợp.</p></section>
<?php else: ?>
  <div class="news-grid">
    <?php foreach ($rows as $r) echo news_card_html($r); ?>
  </div>
  <?= pager_html($pg, $pages) ?>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
