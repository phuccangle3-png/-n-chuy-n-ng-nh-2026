<?php
/* Đầu trang dùng chung. Trang gọi cần đặt trước: $base ('' hoặc '../'), $area ('public' | 'admin' | 'user'), $active, $title. */
$base   = $base ?? '';
$area   = $area ?? 'public';
$active = $active ?? '';
$banner = $banner ?? false;
$me     = admin_user();
$usr    = current_user();
$_pending = 0; $_pendingD = 0;
if ($area === 'admin') {
    try { $_pending = (int)qv("SELECT COUNT(*) FROM applications WHERE status='cho_duyet'"); } catch (Throwable $_e) { $_pending = 0; }
    try { $_pendingD = (int)qv("SELECT COUNT(*) FROM donation_requests WHERE status='cho_duyet'"); } catch (Throwable $_e) { $_pendingD = 0; }
}
$_tabs  = ['index' => 'Tổng quan', 'donors' => 'Nhà tài trợ', 'donations' => 'Khoản tài trợ', 'donation_requests' => 'Tài trợ chờ duyệt', 'programs' => 'Chương trình',
           'applications' => 'Hồ sơ xét duyệt', 'students' => 'Sinh viên', 'awards' => 'Học bổng', 'expenses' => 'Khoản chi', 'news' => 'Tin tức', 'photos' => 'Ảnh học bổng', 'accounts' => 'Tài khoản', 'mail' => 'Email'];
$_utabs = ['index' => 'Hồ sơ của tôi', 'apply' => 'Nộp hồ sơ'];
$_links = ['index' => 'Trang chủ', 'news' => 'Tin tức', 'donations' => 'Tài trợ', 'donors' => 'Nhà tài trợ', 'expenses' => 'Chi tiêu', 'scholarships' => 'Chương trình', 'recipients' => 'Sinh viên nhận học bổng'];
$_home  = $area === 'admin' ? 'admin/index.php' : ($area === 'user' ? 'user/index.php' : 'index.php');

if ($area === 'admin') {
    $_menu = []; foreach ($_tabs as $_k => $_l) if (can_page($_k)) $_menu[$_k] = ['admin/' . $_k . '.php', $_l];
    $_quick = ['donations' => 'Khoản tài trợ', 'applications' => 'Xét duyệt hồ sơ', 'expenses' => 'Khoản chi'];
    $_quick = array_filter($_quick, 'can_page', ARRAY_FILTER_USE_KEY);
$_quickDir = 'admin/';
} elseif ($area === 'user' && $usr) {
    $_menu = []; foreach ($_utabs as $_k => $_l) $_menu[$_k] = ['user/' . $_k . '.php', $_l];
    $_quick = ['apply' => 'Nộp hồ sơ học bổng'];
    $_quickDir = 'user/';
} else {
    $_menu = []; foreach ($_links as $_k => $_l) $_menu[$_k] = [$_k . '.php', $_l];
    $_quick = ['scholarships' => 'Chương trình học bổng', 'donations' => 'Công khai tài trợ', 'expenses' => 'Công khai chi tiêu'];
    $_quickDir = '';
}
$_who = $area === 'admin' ? $me : ($usr ?: null);
$_logoFile = '';
foreach (['logo.webp', 'logo.png', 'logo.jpg'] as $_lf) {
    if (is_file(__DIR__ . '/../assets/' . $_lf)) { $_logoFile = 'assets/' . $_lf; break; }
}
?><!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(isset($title) ? $title . ' – ' . SITE_NAME : SITE_NAME) ?></title>
<?php if ($_logoFile !== ''): ?><link rel="icon" href="<?= e($base . $_logoFile) ?>"><?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e($base) ?>assets/css/style.css?v=10">
</head>
<body class="layout-sidebar area-<?= e($area) ?>">
<header class="topbar no-print">
  <div class="topbar-inner">
    <button class="nav-toggle" type="button" aria-label="Ẩn hoặc hiện menu" aria-expanded="true">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    </button>
    <a class="brand" href="<?= e($base . $_home) ?>">
      <?php if ($_logoFile !== ''): ?><img src="<?= e($base . $_logoFile) ?>" alt="<?= e(SITE_NAME) ?>"><?php else: ?><span class="logo" aria-hidden="true">🎓</span><?php endif; ?>
      <span class="brand-text">
        <strong><?= e(SITE_NAME) ?></strong>
        <?php if ($area === 'admin'): ?><small>Cổng quản trị</small><?php elseif ($area === 'user' && $usr): ?><small>Cổng sinh viên</small><?php endif; ?>
      </span>
    </a>

    <?php if ($_quick): ?>
      <nav class="quick" aria-label="Lối tắt">
        <?php foreach ($_quick as $_k => $_l): ?>
          <a href="<?= e($base . $_quickDir . $_k) ?>.php" class="<?= $_k === $active ? 'active' : '' ?>"><?= e($_l) ?></a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>

    <div class="topbar-actions">
      <?php $_bell = notifications_for($area); if ($_bell): ?>
        <div class="bell" data-bell data-kind="<?= e($_bell['kind']) ?>" data-seen-url="<?= e($base) ?>user/notif_seen.php" data-csrf="<?= e(csrf_token()) ?>">
          <button class="bell-btn" type="button" aria-label="Thông báo" aria-haspopup="true" aria-expanded="false">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
            <?php if ($_bell['count'] > 0): ?><span class="bell-badge"><?= $_bell['count'] > 99 ? '99+' : (int)$_bell['count'] ?></span><?php endif; ?>
          </button>
          <div class="bell-panel" role="menu" hidden>
            <div class="bell-head"><b>Thông báo</b></div>
            <?php if (!$_bell['items']): ?>
              <p class="bell-empty"><?= e($_bell['empty']) ?></p>
            <?php else: ?>
              <ul class="bell-list">
                <?php foreach ($_bell['items'] as $_it): ?>
                  <li class="<?= !empty($_it[4]) ? 'is-new' : '' ?>">
                    <a href="<?= e($base . $_it[3]) ?>">
                      <span class="bell-ico" aria-hidden="true"><?= $_it[0] ?></span>
                      <span class="bell-txt"><?= e($_it[1]) ?><small><?= e(date('d/m/Y H:i', strtotime((string)$_it[2]))) ?></small></span>
                    </a>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>
      <?php if ($_who): ?>
        <div class="who">
          <?php $_av = ($area === 'user' && $usr) ? avatar_url($usr['avatar'] ?? null) : ''; ?>
          <?php if ($_av): ?><img class="avatar" src="<?= e($base . $_av) ?>" alt="" style="object-fit:cover">
          <?php else: ?><span class="avatar"><?= e(mb_strtoupper(mb_substr($_who['full_name'] ?: $_who['username'], 0, 1))) ?></span><?php endif; ?>
          <div class="who-info">
            <b><?= e($_who['full_name'] ?: $_who['username']) ?></b>
            <a href="<?= e($base . ($me && $area === 'admin' ? '' : ($me && !$usr ? '' : 'user/'))) ?>logout.php?t=<?= e(csrf_token()) ?>">Đăng xuất</a>
          </div>
        </div>
      <?php elseif (!$me): ?>
        <a class="who-login" href="<?= e($base) ?>login.php">Đăng nhập</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<div class="side-backdrop no-print" aria-hidden="true"></div>
<aside class="side no-print" aria-label="Menu điều hướng">
  <nav class="side-nav">
    <?php foreach ($_menu as $_k => $_m): ?>
      <a href="<?= e($base . $_m[0]) ?>" class="<?= $_k === $active ? 'active' : '' ?>">
        <span><?= $_k === 'index' ? '🏠 ' : '' ?><?= e($_m[1]) ?></span>
        <?php $_n = $_k === 'applications' ? $_pending : ($_k === 'donation_requests' ? $_pendingD : 0); if ($_n > 0): ?><em><?= $_n ?></em><?php endif; ?>
      </a>
    <?php endforeach; ?>
    <?php if ($area !== 'public'): ?>
      <a href="<?= e($base) ?>index.php"><span>Xem trang công khai</span></a>
    <?php else: ?>
      <?php if ($usr): ?>
        <a href="<?= e($base) ?>user/index.php"><span>Hồ sơ của tôi</span></a>
      <?php elseif ($me): ?>
        <a href="<?= e($base) ?>admin/index.php"><span>Trang quản trị</span></a>
      <?php else: ?>
        <a href="<?= e($base) ?>login.php"><span>Đăng nhập</span></a>
      <?php endif; ?>
    <?php endif; ?>
  </nav>
</aside>

<div class="page">
<main class="main">
<?php flash_show(); ?>
