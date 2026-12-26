/* Dựng thanh menu và chân trang dùng chung cho mọi trang. */
(function () {
  const page = document.body.dataset.page, isAdminArea = document.body.dataset.area === 'admin';
  const loggedIn = sessionStorage.getItem('qhb_admin') === '1';
  const links = [['index.html', 'Trang chủ'], ['donations.html', 'Tài trợ'], ['expenses.html', 'Chi tiêu'], ['scholarships.html', 'Chương trình'], ['recipients.html', 'Sinh viên nhận học bổng']];
  let nav = '';
  if (isAdminArea) {
    nav = '<a href="index.html">Xem trang công khai</a><button class="nav-btn" id="logoutBtn" type="button">Đăng xuất</button>';
  } else {
    nav = links.map(l => `<a href="${l[0]}" class="${l[0] === page ? 'active' : ''}">${l[1]}</a>`).join('') +
      (loggedIn ? '<a href="admin.html" class="nav-cta">Trang quản trị</a>' : '<a href="login.html" class="nav-cta">Đăng nhập quản trị</a>');
  }
  document.getElementById('site-header').innerHTML =
    `<header class="topbar"><div class="container topbar-inner"><a class="brand" href="index.html">🎓 Quỹ học bổng sinh viên</a>
     <button class="nav-toggle" type="button" aria-label="Mở menu" aria-expanded="false">☰</button><nav class="nav" id="mainNav">${nav}</nav></div></header>` +
    (document.body.dataset.banner ? '<img class="banner" src="images/campus.jpg" alt="Khuôn viên trường">' : '');
  const f = document.getElementById('site-footer');
  if (f) f.innerHTML = '<footer class="footer"><div class="container">© ' + new Date().getFullYear() + ' Quỹ học bổng sinh viên · Số liệu tính tự động từ dữ liệu của hệ thống</div></footer>';
  const t = document.querySelector('.nav-toggle'), n = document.getElementById('mainNav');
  t.addEventListener('click', () => { const o = n.classList.toggle('open'); t.setAttribute('aria-expanded', o); });
  const lb = document.getElementById('logoutBtn');
  if (lb) lb.addEventListener('click', () => { sessionStorage.removeItem('qhb_admin'); location.href = 'login.html'; });
  // Đồng bộ: khi tab khác (vd. trang quản trị) thay đổi dữ liệu, trang này tự tải lại.
  window.addEventListener('storage', e => { if (e.key === 'qhb_data_v1' && !document.querySelector('form.editing')) location.reload(); });
  // Cảnh báo: Firefox/Safari tách riêng dữ liệu của từng file khi mở bằng file:// nên trang quản trị và trang công khai không thấy nhau.
  if (location.protocol === 'file:' && /Firefox|Safari/.test(navigator.userAgent) && !/Chrome|Chromium|Edg/.test(navigator.userAgent)) {
    const w = document.createElement('div');
    w.style.cssText = 'background:#fff1d6;color:#7a4b00;padding:10px 16px;text-align:center;font-size:.9rem';
    w.textContent = 'Trình duyệt này không chia sẻ dữ liệu giữa các file khi mở trực tiếp (file://). Hãy dùng Chrome/Edge hoặc chạy qua http://localhost để quản trị và trang công khai đồng bộ.';
    document.getElementById('site-header').appendChild(w);
  }
})();
