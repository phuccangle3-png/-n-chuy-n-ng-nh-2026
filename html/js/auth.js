/* Đăng nhập quản trị (bản HTML thuần chỉ để minh họa/chạy thử, xem lưu ý trong README). */
(function () {
  if (sessionStorage.getItem('qhb_admin') === '1') { location.replace('admin.html'); return; }
  const err = document.getElementById('err');
  document.getElementById('loginForm').addEventListener('submit', e => {
    e.preventDefault();
    const lock = +(sessionStorage.getItem('qhb_lock') || 0);
    if (lock > Date.now()) { show('Thử sai quá nhiều lần. Vui lòng đợi ' + Math.ceil((lock - Date.now()) / 1000) + ' giây.'); return; }
    const c = QHB.creds();
    if (document.getElementById('u').value.trim() === c.username && document.getElementById('p').value === c.password) {
      sessionStorage.setItem('qhb_admin', '1'); sessionStorage.removeItem('qhb_fails'); QHB.log('Đăng nhập', 'admin', 1, ''); location.href = 'admin.html';
    } else {
      const n = +(sessionStorage.getItem('qhb_fails') || 0) + 1; sessionStorage.setItem('qhb_fails', n);
      if (n >= 5) { sessionStorage.setItem('qhb_lock', Date.now() + 60000); sessionStorage.setItem('qhb_fails', 0); }
      show('Sai tên đăng nhập hoặc mật khẩu.');
    }
  });
  function show(m) { err.textContent = m; err.classList.remove('hidden'); }
})();
