/* Lớp dữ liệu dùng chung: lưu bằng localStorage nên trang công khai và trang quản trị luôn đồng bộ. */
const QHB = (function () {
  const KEY = 'qhb_data_v1';
  const seed = () => ({
    admin: { username: 'admin', password: 'admin123' },
    donors: [
      { id: 1, code: 'NTT001', name: 'Công ty TNHH An Phát', contact: 'contact@anphat.example', anon: 0, note: '' },
      { id: 2, code: 'NTT002', name: 'Cựu sinh viên khóa 2010', contact: 'alumni2010@example.com', anon: 0, note: '' },
      { id: 3, code: 'NTT003', name: 'Một mạnh thường quân', contact: '', anon: 1, note: '' }],
    programs: [
      { id: 1, name: 'Học bổng Vượt khó', year: 2025, conditions: 'Hoàn cảnh khó khăn, điểm rèn luyện từ 75 trở lên', start: '2025-09-01', end: '2026-06-30', budget: 60000000, status: 'da_ket_thuc' },
      { id: 2, name: 'Học bổng Khuyến học', year: 2026, conditions: 'Điểm trung bình từ 3.2/4.0', start: '2026-09-01', end: '2027-06-30', budget: 80000000, status: 'dang_trien_khai' }],
    donations: [
      { id: 1, donorId: 1, programId: 1, amount: 50000000, date: '2025-09-10', content: 'Tài trợ học bổng Vượt khó', status: 'da_nhan' },
      { id: 2, donorId: 2, programId: 1, amount: 20000000, date: '2025-10-05', content: 'Đóng góp của cựu sinh viên', status: 'da_nhan' },
      { id: 3, donorId: 1, programId: 2, amount: 60000000, date: '2026-09-12', content: 'Tài trợ học bổng Khuyến học', status: 'da_nhan' },
      { id: 4, donorId: 3, programId: 2, amount: 30000000, date: '2026-12-01', content: 'Cam kết tài trợ đợt 2', status: 'cam_ket' }],
    students: [
      { id: 1, code: '21110001', name: 'Nguyễn Văn An', faculty: 'Công nghệ thông tin', cls: '21CTT1', email: 'an@example.com' },
      { id: 2, code: '21110002', name: 'Trần Thị Bình', faculty: 'Kinh tế', cls: '21KT2', email: 'binh@example.com' },
      { id: 3, code: '22110003', name: 'Lê Hoàng Cường', faculty: 'Công nghệ thông tin', cls: '22CTT2', email: 'cuong@example.com' },
      { id: 4, code: '22110004', name: 'Phạm Minh Dung', faculty: 'Ngoại ngữ', cls: '22NN1', email: 'dung@example.com' }],
    awards: [
      { id: 1, studentId: 1, programId: 1, amount: 10000000, date: '2025-11-20', status: 'da_chi' },
      { id: 2, studentId: 2, programId: 1, amount: 10000000, date: '2025-11-20', status: 'da_chi' },
      { id: 3, studentId: 3, programId: 2, amount: 10000000, date: '2026-10-10', status: 'da_chi' },
      { id: 4, studentId: 4, programId: 2, amount: 10000000, date: '2026-10-10', status: 'phe_duyet' }],
    expenses: [
      { id: 1, programId: 1, amount: 20000000, date: '2025-11-20', content: 'Chi học bổng Vượt khó đợt 1' },
      { id: 2, programId: 2, amount: 10000000, date: '2026-10-10', content: 'Chi học bổng Khuyến học (1 suất)' },
      { id: 3, programId: null, amount: 1500000, date: '2026-10-12', content: 'Chi phí in ấn, tổ chức lễ trao' }],
    log: []
  });

  const STATUS = {
    program: { sap_trien_khai: 'Sắp triển khai', dang_trien_khai: 'Đang triển khai', da_ket_thuc: 'Đã kết thúc' },
    donation: { cam_ket: 'Cam kết (chưa nhận)', da_nhan: 'Đã nhận' },
    award: { phe_duyet: 'Đã phê duyệt (chưa chi)', da_chi: 'Đã chi' }
  };

  let db = load();
  function load() {
    try { const s = localStorage.getItem(KEY); if (s) return JSON.parse(s); } catch (e) {}
    const d = seed(); try { localStorage.setItem(KEY, JSON.stringify(d)); } catch (e) {}
    return d;
  }
  let seen = null;                                   // bản dữ liệu (chuỗi) lần cuối đọc/ghi
  try { seen = localStorage.getItem(KEY); } catch (e) {}
  function save() {
    const s = JSON.stringify(db);
    try { localStorage.setItem(KEY, s); seen = s; }
    catch (e) { alert('Trình duyệt đang chặn lưu dữ liệu nên thay đổi sẽ không hiển thị ở trang công khai.\nHãy mở bằng Chrome/Edge hoặc chạy qua http://localhost/quy_hoc_bong/html/.'); }
  }
  // Trang công khai tự cập nhật khi quản trị đã sửa dữ liệu ở tab/cửa sổ khác
  (function autoRefresh() {
    const isAdmin = () => document.body && document.body.dataset.page === 'admin';
    const check = () => {
      if (isAdmin()) return;
      let cur = null; try { cur = localStorage.getItem(KEY); } catch (e) { return; }
      if (cur && cur !== seen) location.reload();
    };
    window.addEventListener('storage', e => { if (e.key === KEY) check(); });
    window.addEventListener('pageshow', e => { if (e.persisted) check(); });
    document.addEventListener('visibilitychange', () => { if (!document.hidden) check(); });
    window.addEventListener('focus', check);
  })();

  const all = t => db[t].slice();
  const get = (t, id) => db[t].find(r => r.id === id) || null;
  function add(t, obj) {
    obj.id = db[t].reduce((m, r) => Math.max(m, r.id), 0) + 1;
    db[t].push(obj); save(); return obj.id;
  }
  function update(t, id, obj) {
    const i = db[t].findIndex(r => r.id === id);
    if (i >= 0) { db[t][i] = Object.assign({ id }, obj); save(); }
  }
  // Trả về chuỗi lỗi nếu không được xóa
  function remove(t, id) {
    if (t === 'donors' && db.donations.some(d => d.donorId === id)) return 'Nhà tài trợ này đã có khoản tài trợ, không thể xóa.';
    if (t === 'students' && db.awards.some(a => a.studentId === id)) return 'Sinh viên này đã nhận học bổng, không thể xóa.';
    if (t === 'programs') {
      if (db.awards.some(a => a.programId === id)) return 'Chương trình đã có sinh viên nhận học bổng, không thể xóa.';
      db.donations.forEach(d => { if (d.programId === id) d.programId = null; });
      db.expenses.forEach(d => { if (d.programId === id) d.programId = null; });
    }
    db[t] = db[t].filter(r => r.id !== id); save(); return null;
  }
  function log(action, table, id, detail) {
    db.log.unshift({ time: new Date().toISOString(), action, table, id, detail: (detail || '').slice(0, 300) });
    db.log = db.log.slice(0, 200); save();
  }

  const yr = d => d ? +String(d).slice(0, 4) : null;
  // T = tổng tài trợ ĐÃ NHẬN, C = tổng ĐÃ CHI, S = T - C
  function totals(year, prog) {
    const T = db.donations.filter(d => d.status === 'da_nhan' && (!year || yr(d.date) === year) && (!prog || d.programId === prog)).reduce((s, d) => s + d.amount, 0);
    const C = db.expenses.filter(d => (!year || yr(d.date) === year) && (!prog || d.programId === prog)).reduce((s, d) => s + d.amount, 0);
    const programs = db.programs.filter(p => (!year || p.year === year) && (!prog || p.id === prog)).length;
    const rec = new Set(db.awards.filter(a => (!year || yr(a.date) === year) && (!prog || a.programId === prog)).map(a => a.studentId)).size;
    return { T, C, S: T - C, programs, recipients: rec };
  }
  function yearsSummary() {
    const m = {};
    db.donations.filter(d => d.status === 'da_nhan').forEach(d => { const y = yr(d.date); (m[y] = m[y] || { thu: 0, chi: 0 }).thu += d.amount; });
    db.expenses.forEach(d => { const y = yr(d.date); (m[y] = m[y] || { thu: 0, chi: 0 }).chi += d.amount; });
    return Object.keys(m).sort().map(y => ({ label: y, thu: m[y].thu, chi: m[y].chi }));
  }
  function years() {
    const s = new Set();
    db.donations.forEach(d => s.add(yr(d.date))); db.expenses.forEach(d => s.add(yr(d.date)));
    db.awards.forEach(d => s.add(yr(d.date))); db.programs.forEach(p => s.add(p.year));
    return [...s].filter(Boolean).sort((a, b) => b - a);
  }
  function exportJSON() { return JSON.stringify(db, null, 2); }
  function importJSON(text) {
    const d = JSON.parse(text);
    ['donors', 'programs', 'donations', 'students', 'awards', 'expenses'].forEach(k => { if (!Array.isArray(d[k])) throw new Error('Thiếu bảng ' + k); });
    d.log = d.log || []; d.admin = d.admin || db.admin; db = d; save();
  }
  function reset() { db = seed(); save(); }
  const creds = () => db.admin;

  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const fmt = {
    esc,
    money: v => Number(v || 0).toLocaleString('vi-VN') + ' ₫',
    date: d => d ? d.split('-').reverse().join('/') : '',
    maskId: s => s.length > 4 ? s.slice(0, 4) + '*'.repeat(s.length - 4) : s
  };
  const donorName = d => { const x = get('donors', d.donorId); return !x ? '—' : (x.anon ? 'Nhà tài trợ ẩn danh' : x.name); };
  const programName = id => { const p = get('programs', id); return p ? p.name : null; };

  return { STATUS, all, get, add, update, remove, log, totals, yearsSummary, years, exportJSON, importJSON, reset, creds, fmt, donorName, programName };
})();
