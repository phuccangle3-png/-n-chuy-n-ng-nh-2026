document.addEventListener('DOMContentLoaded', function () {
  var toggle = document.querySelector('.nav-toggle');
  var backdrop = document.querySelector('.side-backdrop');

  function closeDrawer() {
    document.body.classList.remove('nav-open');
    if (toggle && window.innerWidth <= 960) toggle.setAttribute('aria-expanded', 'false');
  }

  if (toggle) {
    toggle.addEventListener('click', function () {
      if (window.innerWidth <= 960) {
        var open = document.body.classList.toggle('nav-open');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      } else {
        var collapsed = document.body.classList.toggle('side-toggled');
        toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
      }
    });
  }

  if (backdrop) {
    backdrop.addEventListener('click', closeDrawer);
  }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeDrawer();
  });

  // Xác nhận trước khi xóa
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (!confirm(f.getAttribute('data-confirm'))) e.preventDefault();
    });
  });

  // Xác nhận khi bấm nút (data-confirm-btn)
  document.querySelectorAll('button[data-confirm-btn]').forEach(function (b) {
    b.addEventListener('click', function (e) {
      if (!confirm(b.getAttribute('data-confirm-btn'))) e.preventDefault();
    });
  });

  // Tự động lọc khi đổi ô chọn
  document.querySelectorAll('form[data-autosubmit] select').forEach(function (s) {
    s.addEventListener('change', function () { s.form.submit(); });
  });

  // In báo cáo
  document.querySelectorAll('[data-print]').forEach(function (b) {
    b.addEventListener('click', function () { window.print(); });
  });

  // Thông báo tự ẩn sau 6 giây
  setTimeout(function () {
    document.querySelectorAll('.alert-ok').forEach(function (a) { a.style.display = 'none'; });
  }, 6000);
});

// Chuông thông báo (chỉ có trên trang khi đã đăng nhập)
document.addEventListener('DOMContentLoaded', function () {
  var bell = document.querySelector('[data-bell]');
  if (!bell) return;
  var btn = bell.querySelector('.bell-btn');
  var panel = bell.querySelector('.bell-panel');
  var marked = false;

  function setOpen(open) {
    panel.hidden = !open;
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open && !marked && bell.getAttribute('data-kind') === 'user') {
      marked = true;
      var badge = bell.querySelector('.bell-badge');
      var body = new URLSearchParams();
      body.set('csrf', bell.getAttribute('data-csrf') || '');
      fetch(bell.getAttribute('data-seen-url'), { method: 'POST', body: body, credentials: 'same-origin' })
        .then(function (r) { if (r.ok && badge) badge.remove(); })
        .catch(function () {});
    }
  }
  btn.addEventListener('click', function (e) { e.stopPropagation(); setOpen(panel.hidden); });
  document.addEventListener('click', function (e) { if (!bell.contains(e.target)) setOpen(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });
});
