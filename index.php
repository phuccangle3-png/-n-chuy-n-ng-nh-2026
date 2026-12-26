<?php
$base = ''; $area = 'public'; $active = 'index'; $banner = false;
require __DIR__ . '/includes/functions.php';
ensure_user_schema();
$f = read_filters();
$t = totals($f['year'], $f['prog']);
$ys = years_summary();
$rd = qa("SELECT d.received_date, d.amount, CASE WHEN dn.is_anonymous=1 THEN 'Nhà tài trợ ẩn danh' ELSE dn.name END AS donor_name
          FROM donations d JOIN donors dn ON dn.id=d.donor_id WHERE d.status='da_nhan' ORDER BY d.received_date DESC, d.id DESC LIMIT 5");
$rc = qa('SELECT expense_date, content, amount FROM expenses ORDER BY expense_date DESC, id DESC LIMIT 5');
$news = qa('SELECT name, program_year, start_date, status FROM programs ORDER BY program_year DESC, id DESC LIMIT 4');
$articles = qa('SELECT n.id, n.title, n.summary, n.image_path, n.published_at, n.views, p.name AS pname, p.slots AS pslots FROM news n LEFT JOIN programs p ON p.id = n.program_id WHERE n.is_published = 1 ORDER BY n.published_at DESC, n.id DESC LIMIT 3');
$title = 'Trang chủ';
include __DIR__ . '/includes/header.php';
?>
<section class="hero-banner no-print">
  <div class="hero-banner-content">
    <span class="hero-kicker">Cổng công khai minh bạch</span>
    <h1>Quỹ học bổng sinh viên</h1>
    <p>Kết nối nhà tài trợ đồng hành cùng sinh viên vượt khó và đạt thành tích cao. Mọi khoản đóng góp và chi tiêu đều được công khai minh bạch.</p>
    <div class="hero-actions">
      <a class="btn btn-emerald" href="user/apply.php">Đăng ký xét học bổng</a>
      <a class="btn btn-ghost" href="donors.php">Đồng hành tài trợ</a>
    </div>
  </div>
</section>

<div class="notice-grid no-print">
  <section class="card" style="margin-bottom:0">
    <div class="section-head">
      <h2>Tham gia cùng quỹ</h2>
    </div>
    <div class="action-tiles">
      <a class="action-tile primary" href="user/apply.php">
        <span class="tile-icon" aria-hidden="true">🎓</span>
        <div>
          <strong>Nộp hồ sơ học bổng</strong>
          <span>Dành cho sinh viên đăng ký trực tuyến</span>
        </div>
      </a>
      <a class="action-tile emerald" href="donors.php">
        <span class="tile-icon" aria-hidden="true">🤝</span>
        <div>
          <strong>Đồng hành tài trợ</strong>
          <span>Gửi thông tin đóng góp cho quỹ</span>
        </div>
      </a>
      <a class="action-tile" href="scholarships.php">
        <span class="tile-icon" aria-hidden="true">📋</span>
        <div>
          <strong>Chương trình mở</strong>
          <span>Xem điều kiện từng đợt</span>
        </div>
      </a>
      <a class="action-tile" href="recipients.php">
        <span class="tile-icon" aria-hidden="true">🏅</span>
        <div>
          <strong>Sinh viên nhận HB</strong>
          <span>Danh sách công khai các suất đã trao</span>
        </div>
      </a>
    </div>
  </section>

  <section class="card" style="margin-bottom:0">
    <div class="section-head">
      <h2>Thông báo chương trình</h2>
      <a class="section-link" href="scholarships.php">Xem tất cả →</a>
    </div>
    <ul class="notice-list">
      <?php foreach ($news as $n): ?>
        <li>
          <div>
            <a href="scholarships.php"><?= e($n['name']) ?></a>
            <div class="muted" style="font-size:0.8rem"><?= badge(ST_PROGRAM, $n['status']) ?></div>
          </div>
          <time><?= e($n['start_date'] ? fdate($n['start_date']) : $n['program_year']) ?></time>
        </li>
      <?php endforeach; ?>
      <?php if (!$news): ?><li class="empty">Chưa có thông báo.</li><?php endif; ?>
    </ul>
  </section>
</div>

<?php filter_bar($f, ['q' => false]); ?>
<div class="stats">
  <div class="stat stat-blue"><span>Tổng tiền tài trợ (đã nhận)</span><strong><?= e(money($t['T'])) ?></strong></div>
  <div class="stat stat-green"><span>Tổng tiền đã sử dụng</span><strong><?= e(money($t['C'])) ?></strong></div>
  <div class="stat stat-teal"><span>Số dư hiện tại</span><strong><?= e(money($t['S'])) ?></strong></div>
  <div class="stat"><span>Chương trình học bổng</span><strong><?= $t['programs'] ?></strong></div>
  <div class="stat"><span>Sinh viên nhận học bổng</span><strong><?= $t['recipients'] ?></strong></div>
</div>
<p class="muted" style="margin-bottom:20px">Số dư = tổng tiền tài trợ đã nhận − tổng tiền đã chi thực tế. Các khoản chỉ mới cam kết hoặc mới phê duyệt chưa được tính.</p>

<section class="card no-print" id="tin-tuc">
  <div class="section-head">
    <h2>Tin tức &amp; Sự kiện</h2>
    <div class="toolbar">
      <?php if (is_admin()): ?><a class="btn btn-sm btn-light" href="admin/news.php?new=1">+ Đăng tin</a><?php endif; ?>
      <a class="section-link" href="news.php" style="align-self:center">Xem tất cả →</a>
    </div>
  </div>
  <?php if (!$articles): ?>
    <p class="empty">Chưa có bài viết tin tức nào.</p>
  <?php else: ?>
    <div class="news-grid">
      <?php foreach ($articles as $ar) echo news_card_html($ar); ?>
    </div>
  <?php endif; ?>
</section>

<section class="card no-print" id="anh-hoc-bong">
  <div class="section-head">
    <h2>Ảnh người nhận học bổng</h2>
    <?php if (is_admin()): ?><a class="btn btn-sm btn-light" href="admin/photos.php">Quản lý ảnh</a><?php endif; ?>
  </div>
  <?php $photos = recipient_photos(); if (!$photos): ?>
    <p class="empty">Chưa có ảnh được công bố.</p>
  <?php else: ?>
    <div class="gallery">
    <?php $arts = photo_articles(); foreach ($photos as $p): $bao = $arts[(int)$p['id']] ?? null; $src = 'anh_hoc_bong/' . e($p['file_path']); $alt = e($p['caption'] ?: 'Ảnh người nhận học bổng'); ?>
      <figure>
      <?php if ($bao): ?>
        <details class="photo-news">
          <summary><img src="<?= $src ?>" alt="<?= $alt ?>" loading="lazy"><figcaption><?= e($p['caption']) ?><strong>Đọc bài báo</strong></figcaption></summary>
          <article><h3><?= e($bao['title']) ?></h3><p><?= nl2br(e($bao['body'])) ?></p></article>
        </details>
      <?php else: ?>
        <a href="<?= $src ?>" target="_blank" rel="noopener"><img src="<?= $src ?>" alt="<?= $alt ?>" loading="lazy"></a>
        <?php if ($p['caption'] !== ''): ?><figcaption><?= e($p['caption']) ?></figcaption><?php endif; ?>
      <?php endif; ?>
      </figure>
    <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<section class="card">
  <div class="section-head">
    <h2>Báo cáo thu – chi theo năm</h2>
    <button class="btn btn-sm btn-light no-print" type="button" data-print>In báo cáo</button>
  </div>
  <?= svg_chart($ys) ?>
  <div class="table-wrap"><table><thead><tr><th>Năm</th><th class="num">Tài trợ đã nhận</th><th class="num">Đã chi</th><th class="num">Chênh lệch</th></tr></thead><tbody>
  <?php $sT = 0; $sC = 0; foreach ($ys as $r): $sT += $r['thu']; $sC += $r['chi']; ?>
    <tr><td><?= e($r['label']) ?></td><td class="num"><?= e(money($r['thu'])) ?></td><td class="num"><?= e(money($r['chi'])) ?></td><td class="num"><?= e(money($r['thu'] - $r['chi'])) ?></td></tr>
  <?php endforeach; if (!$ys): ?><tr><td colspan="4" class="empty">Chưa có dữ liệu.</td></tr><?php endif; ?>
  </tbody><?php if ($ys): ?><tfoot><tr><td>Tổng</td><td class="num"><?= e(money($sT)) ?></td><td class="num"><?= e(money($sC)) ?></td><td class="num"><?= e(money($sT - $sC)) ?></td></tr></tfoot><?php endif; ?></table></div>
</section>

<div class="two-col">
  <section class="card">
    <div class="section-head"><h2>Tài trợ gần đây</h2><a class="section-link" href="donations.php">Xem tất cả →</a></div>
    <div class="table-wrap"><table><thead><tr><th>Ngày</th><th>Nhà tài trợ</th><th class="num">Số tiền</th></tr></thead><tbody>
      <?php foreach ($rd as $r): ?><tr><td><?= e(fdate($r['received_date'])) ?></td><td><?= e($r['donor_name']) ?></td><td class="num"><?= e(money($r['amount'])) ?></td></tr><?php endforeach; ?>
      <?php if (!$rd): ?><tr><td colspan="3" class="empty">Chưa có dữ liệu.</td></tr><?php endif; ?>
    </tbody></table></div>
  </section>
  <section class="card">
    <div class="section-head"><h2>Chi tiêu gần đây</h2><a class="section-link" href="expenses.php">Xem tất cả →</a></div>
    <div class="table-wrap"><table><thead><tr><th>Ngày</th><th>Nội dung</th><th class="num">Số tiền</th></tr></thead><tbody>
      <?php foreach ($rc as $r): ?><tr><td><?= e(fdate($r['expense_date'])) ?></td><td><?= e($r['content']) ?></td><td class="num"><?= e(money($r['amount'])) ?></td></tr><?php endforeach; ?>
      <?php if (!$rc): ?><tr><td colspan="3" class="empty">Chưa có dữ liệu.</td></tr><?php endif; ?>
    </tbody></table></div>
  </section>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
