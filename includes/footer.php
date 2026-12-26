<?php /* Chân trang dùng chung. */ $base = $base ?? ''; $area = $area ?? 'public'; ?>
</main>
<?php if ($area === 'public'): ?>
<footer class="footer no-print">
  <div class="footer-inner">
    <div class="footer-brand">
      <strong><?= e(SITE_NAME) ?></strong>
      <span>Minh bạch mọi khoản đóng góp, học bổng và chi tiêu hỗ trợ sinh viên.</span>
    </div>
    <div class="footer-links">
      <a href="<?= e($base) ?>news.php">Tin tức</a>
      <a href="<?= e($base) ?>scholarships.php">Chương trình</a>
      <a href="<?= e($base) ?>donations.php">Công khai tài trợ</a>
      <a href="<?= e($base) ?>expenses.php">Công khai chi tiêu</a>
      <a href="<?= e($base) ?>recipients.php">Sinh viên nhận HB</a>
      <a href="<?= e($base) ?>donors.php">Gửi tài trợ</a>
    </div>
  </div>
</footer>
<?php endif; ?>
</div>
<script src="<?= e($base) ?>assets/js/app.js?v=4"></script>
</body>
</html>
