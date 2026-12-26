/* Trang quản trị: thêm, sửa, xóa, tìm kiếm, thống kê và báo cáo. */
(function () {
  if (sessionStorage.getItem('qhb_admin') !== '1') { location.replace('login.html'); return; }
  const { esc, money, date } = QHB.fmt, S = QHB.STATUS, $ = s => document.querySelector(s);
  const opt = o => Object.entries(o);
  const donorOpts = () => QHB.all('donors').sort((a, b) => a.name.localeCompare(b.name, 'vi')).map(d => [d.id, d.code + ' - ' + d.name]);
  const progOpts = () => QHB.all('programs').sort((a, b) => b.year - a.year).map(p => [p.id, p.name + ' (' + p.year + ')']);
  const stuOpts = () => QHB.all('students').sort((a, b) => a.name.localeCompare(b.name, 'vi')).map(s => [s.id, s.code + ' - ' + s.name]);
  const lbl = (m, v) => `<span class="badge">${esc(m[v] ?? v)}</span>`;

  // Cấu hình từng mục: trường nhập, cột hiển thị, kiểm tra dữ liệu
  const ENT = {
    donors: {
      title: 'Nhà tài trợ', sort: (a, b) => a.name.localeCompare(b.name, 'vi'),
      fields: [
        { k: 'code', l: 'Mã nhà tài trợ', t: 'text', req: 1, max: 20 }, { k: 'name', l: 'Tên nhà tài trợ', t: 'text', req: 1 },
        { k: 'contact', l: 'Thông tin liên hệ', t: 'text' },
        { k: 'anon', l: 'Hiển thị ở trang công khai', t: 'select', req: 1, int: 1, opts: () => [[0, 'Hiện tên'], [1, 'Ẩn danh']], def: 0 },
        { k: 'note', l: 'Ghi chú nội bộ', t: 'textarea' }],
      cols: [['Mã', r => esc(r.code)], ['Tên', r => esc(r.name)], ['Liên hệ', r => esc(r.contact)], ['Công khai', r => lbl({ 0: 'Hiện tên', 1: 'Ẩn danh' }, r.anon)],
        ['Đã tài trợ', r => money(QHB.all('donations').filter(d => d.donorId === r.id && d.status === 'da_nhan').reduce((s, d) => s + d.amount, 0)), 1]],
      hay: r => r.code + ' ' + r.name + ' ' + r.contact,
      validate: (d, id) => QHB.all('donors').some(x => x.code === d.code && x.id !== id) ? ['Mã nhà tài trợ đã tồn tại.'] : []
    },
    donations: {
      title: 'Khoản tài trợ', sort: (a, b) => b.date.localeCompare(a.date),
      fields: [
        { k: 'donorId', l: 'Nhà tài trợ', t: 'select', req: 1, int: 1, opts: donorOpts },
        { k: 'programId', l: 'Chương trình liên quan (nếu có)', t: 'select', int: 1, opts: progOpts },
        { k: 'amount', l: 'Số tiền (VNĐ)', t: 'money', req: 1 }, { k: 'date', l: 'Ngày nhận', t: 'date', req: 1 },
        { k: 'content', l: 'Nội dung', t: 'text', max: 255 },
        { k: 'status', l: 'Trạng thái (chỉ "Đã nhận" được tính vào số dư)', t: 'select', req: 1, opts: () => opt(S.donation), def: 'da_nhan' }],
      cols: [['Ngày nhận', r => date(r.date)], ['Nhà tài trợ', r => esc(QHB.donorName({ donorId: r.donorId }))], ['Chương trình', r => esc(QHB.programName(r.programId) || '')],
        ['Nội dung', r => esc(r.content)], ['Trạng thái', r => lbl(S.donation, r.status)], ['Số tiền', r => money(r.amount), 1]],
      hay: r => (QHB.get('donors', r.donorId)?.name || '') + ' ' + r.content + ' ' + (QHB.programName(r.programId) || '')
    },
    programs: {
      title: 'Chương trình học bổng', sort: (a, b) => b.year - a.year,
      fields: [
        { k: 'name', l: 'Tên chương trình', t: 'text', req: 1 }, { k: 'year', l: 'Năm', t: 'number', req: 1, min: 2000, max: 2100, def: new Date().getFullYear() },
        { k: 'conditions', l: 'Điều kiện xét nhận', t: 'textarea' }, { k: 'start', l: 'Ngày bắt đầu', t: 'date' }, { k: 'end', l: 'Ngày kết thúc', t: 'date' },
        { k: 'status', l: 'Trạng thái triển khai', t: 'select', req: 1, opts: () => opt(S.program), def: 'dang_trien_khai' }],
      cols: [['Tên chương trình', r => esc(r.name)], ['Năm', r => r.year], ['Bắt đầu', r => date(r.start)], ['Kết thúc', r => date(r.end)], ['Trạng thái', r => lbl(S.program, r.status)]],
      hay: r => r.name + ' ' + r.conditions + ' ' + r.year,
      validate: d => (d.start && d.end && d.end < d.start) ? ['Ngày kết thúc phải sau ngày bắt đầu.'] : []
    },
    students: {
      title: 'Sinh viên', sort: (a, b) => a.name.localeCompare(b.name, 'vi'),
      fields: [
        { k: 'code', l: 'Mã sinh viên', t: 'text', req: 1, max: 20 }, { k: 'name', l: 'Họ và tên', t: 'text', req: 1, max: 100 },
        { k: 'faculty', l: 'Khoa', t: 'text' }, { k: 'cls', l: 'Lớp', t: 'text', max: 50 }, { k: 'email', l: 'Email', t: 'email' }],
      cols: [['Mã SV', r => esc(r.code)], ['Họ tên', r => esc(r.name)], ['Khoa', r => esc(r.faculty)], ['Lớp', r => esc(r.cls)], ['Email (chỉ quản trị thấy)', r => esc(r.email)]],
      hay: r => r.code + ' ' + r.name + ' ' + r.faculty + ' ' + r.cls,
      validate: (d, id) => QHB.all('students').some(x => x.code === d.code && x.id !== id) ? ['Mã sinh viên đã tồn tại.'] : []
    },
    awards: {
      title: 'Sinh viên nhận học bổng', sort: (a, b) => b.date.localeCompare(a.date),
      fields: [
        { k: 'studentId', l: 'Sinh viên', t: 'select', req: 1, int: 1, opts: stuOpts }, { k: 'programId', l: 'Chương trình', t: 'select', req: 1, int: 1, opts: progOpts },
        { k: 'amount', l: 'Số tiền học bổng (VNĐ)', t: 'money', req: 1 }, { k: 'date', l: 'Ngày trao', t: 'date', req: 1 },
        { k: 'status', l: 'Trạng thái', t: 'select', req: 1, opts: () => opt(S.award), def: 'phe_duyet' }],
      cols: [['Mã SV', r => esc(QHB.get('students', r.studentId)?.code)], ['Họ tên', r => esc(QHB.get('students', r.studentId)?.name)], ['Chương trình', r => esc(QHB.programName(r.programId))],
        ['Ngày trao', r => date(r.date)], ['Trạng thái', r => lbl(S.award, r.status)], ['Số tiền', r => money(r.amount), 1]],
      hay: r => (QHB.get('students', r.studentId)?.name || '') + ' ' + (QHB.get('students', r.studentId)?.code || '') + ' ' + (QHB.programName(r.programId) || ''),
      validate: (d, id) => QHB.all('awards').some(x => x.studentId === d.studentId && x.programId === d.programId && x.id !== id) ? ['Sinh viên này đã có học bổng ở chương trình này.'] : []
    },
    expenses: {
      title: 'Khoản chi', sort: (a, b) => b.date.localeCompare(a.date),
      fields: [
        { k: 'programId', l: 'Chương trình liên quan (để trống nếu là chi chung)', t: 'select', int: 1, opts: progOpts },
        { k: 'amount', l: 'Số tiền (VNĐ)', t: 'money', req: 1 }, { k: 'date', l: 'Ngày chi', t: 'date', req: 1 }, { k: 'content', l: 'Nội dung chi', t: 'text', req: 1, max: 255 }],
      cols: [['Ngày chi', r => date(r.date)], ['Nội dung', r => esc(r.content)], ['Chương trình', r => esc(QHB.programName(r.programId) || 'Chi chung')], ['Số tiền', r => money(r.amount), 1]],
      hay: r => r.content + ' ' + (QHB.programName(r.programId) || ''),
      validate: (d, id) => {      // không cho chi vượt số dư (S = T − C)
        const t = QHB.totals(), old = id ? QHB.get('expenses', id).amount : 0, avail = t.T - (t.C - old);
        return d.amount > avail ? ['Số tiền chi vượt quá số dư khả dụng (' + money(avail) + ').'] : [];
      }
    }
  };
  const TABS = [['overview', 'Tổng quan'], ['donors', 'Nhà tài trợ'], ['donations', 'Khoản tài trợ'], ['programs', 'Chương trình'], ['students', 'Sinh viên'], ['awards', 'Học bổng'], ['expenses', 'Khoản chi']];

  function flash(type, msg) { $('#flash').innerHTML = `<div class="alert alert-${type}">${esc(msg)}</div>`; setTimeout(() => $('#flash').innerHTML = '', 5000); }
  const cur = () => { const h = location.hash.slice(1); return TABS.some(t => t[0] === h) ? h : 'overview'; };

  function collect(ent, form) {
    const d = {}, err = [];
    ent.fields.forEach(f => {
      let v = (form.elements[f.k].value || '').trim();
      if (v === '') { if (f.req) err.push('Vui lòng nhập: ' + f.l + '.'); d[f.k] = (f.t === 'text' || f.t === 'textarea' || f.t === 'email') ? '' : null; return; }
      if (f.t === 'money') { if (!/^\d+$/.test(v) || (!f.zero && +v <= 0)) err.push(f.l + ' phải là số nguyên dương.'); v = +v; }
      else if (f.t === 'number') { if (!/^\d+$/.test(v) || +v < f.min || +v > f.max) err.push(f.l + ' không hợp lệ.'); v = +v; }
      else if (f.t === 'email') { if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(v)) err.push(f.l + ' không đúng định dạng.'); }
      else if (f.t === 'select' && f.int) v = +v;
      else if (v.length > (f.max || (f.t === 'textarea' ? 2000 : 150))) err.push(f.l + ' quá dài.');
      d[f.k] = v;
    });
    return [d, err];
  }

  function fieldHtml(f, val) {
    const id = 'f_' + f.k; let c;
    if (f.t === 'textarea') c = `<textarea id="${id}" name="${f.k}" rows="3">${esc(val)}</textarea>`;
    else if (f.t === 'select') c = `<select id="${id}" name="${f.k}"><option value="">— Chọn —</option>${f.opts().map(([k, v]) => `<option value="${esc(k)}"${String(k) === String(val) && val !== '' && val !== null ? ' selected' : ''}>${esc(v)}</option>`).join('')}</select>`;
    else if (f.t === 'money') c = `<input id="${id}" name="${f.k}" type="number" min="${f.zero ? 0 : 1}" step="1" inputmode="numeric" value="${esc(val)}" placeholder="VD: 5000000">`;
    else if (f.t === 'number') c = `<input id="${id}" name="${f.k}" type="number" min="${f.min}" max="${f.max}" value="${esc(val)}">`;
    else c = `<input id="${id}" name="${f.k}" type="${f.t}" value="${esc(val)}" maxlength="${f.max || 150}">`;
    return `<div class="field"><label for="${id}">${esc(f.l)}${f.req ? ' <span class="req">*</span>' : ''}</label>${c}</div>`;
  }

  function entity(name, state) {
    const ent = ENT[name], q = (state.q || '').toLowerCase();
    const list = QHB.all(name).filter(r => !q || ent.hay(r).toLowerCase().includes(q)).sort(ent.sort);
    let h = `<div class="page-head"><h1>${esc(ent.title)}</h1>${state.form ? '' : '<button class="btn" id="addBtn" type="button">+ Thêm mới</button>'}</div>`;
    if (state.form) {
      const v = state.form.values;
      h += `<section class="card"><h2>${state.form.id ? 'Sửa bản ghi' : 'Thêm mới'}</h2>${(state.form.errors || []).map(m => `<div class="alert alert-err">${esc(m)}</div>`).join('')}
        <form id="entForm" class="form-grid editing">${ent.fields.map(f => fieldHtml(f, v[f.k] ?? f.def ?? '')).join('')}
        <div class="form-actions"><button class="btn" type="submit">Lưu</button><button class="btn btn-light" type="button" id="cancelBtn">Hủy</button></div></form></section>`;
    }
    h += `<form class="search-bar" id="searchForm"><input type="search" id="q" value="${esc(state.q || '')}" placeholder="Tìm kiếm..."><button class="btn" type="submit">Tìm</button></form>
      <p class="muted">${list.length} bản ghi</p><div class="table-wrap"><table><thead><tr>${ent.cols.map(c => `<th${c[2] ? ' class="num"' : ''}>${esc(c[0])}</th>`).join('')}<th></th></tr></thead><tbody>` +
      (list.length ? list.map(r => `<tr>${ent.cols.map(c => `<td${c[2] ? ' class="num"' : ''}>${c[1](r)}</td>`).join('')}<td class="actions"><button class="btn btn-sm btn-light" data-edit="${r.id}">Sửa</button> <button class="btn btn-sm btn-danger" data-del="${r.id}">Xóa</button></td></tr>`).join('')
        : `<tr><td colspan="${ent.cols.length + 1}" class="empty">Chưa có dữ liệu.</td></tr>`) + '</tbody></table></div>';
    $('#view').innerHTML = h;

    $('#addBtn')?.addEventListener('click', () => { state.form = { id: 0, values: {} }; entity(name, state); });
    $('#cancelBtn')?.addEventListener('click', () => { state.form = null; entity(name, state); });
    $('#searchForm').addEventListener('submit', e => { e.preventDefault(); state.q = $('#q').value; entity(name, state); });
    document.querySelectorAll('[data-edit]').forEach(b => b.addEventListener('click', () => { const id = +b.dataset.edit; state.form = { id, values: QHB.get(name, id) }; entity(name, state); window.scrollTo(0, 0); }));
    document.querySelectorAll('[data-del]').forEach(b => b.addEventListener('click', () => {
      if (!confirm('Bạn chắc chắn muốn xóa bản ghi này?')) return;
      const id = +b.dataset.del, e = QHB.remove(name, id);
      if (e) flash('err', e); else { QHB.log('Xóa', name, id, ''); flash('ok', 'Đã xóa bản ghi.'); }
      entity(name, state);
    }));
    $('#entForm')?.addEventListener('submit', e => {
      e.preventDefault();
      const [d, err] = collect(ent, e.target), id = state.form.id;
      if (!err.length && ent.validate) err.push(...ent.validate(d, id));
      if (err.length) { state.form.errors = err; state.form.values = Object.assign({}, state.form.values, Object.fromEntries(ent.fields.map(f => [f.k, e.target.elements[f.k].value]))); entity(name, state); return; }
      if (id) { QHB.update(name, id, d); QHB.log('Sửa', name, id, JSON.stringify(d)); flash('ok', 'Đã cập nhật.'); }
      else { const nid = QHB.add(name, d); QHB.log('Thêm', name, nid, JSON.stringify(d)); flash('ok', 'Đã thêm mới.'); }
      state.form = null; entity(name, state);
    });
  }

  function overview() {
    const t = QHB.totals(), D = QHB.all('donations'), A = QHB.all('awards');
    const camKet = D.filter(d => d.status === 'cam_ket').reduce((s, d) => s + d.amount, 0), choChi = A.filter(a => a.status === 'phe_duyet').reduce((s, a) => s + a.amount, 0);
    const byProg = QHB.all('programs').sort((a, b) => b.year - a.year).map(p => {
      const tt = QHB.totals(null, p.id); return { p, tt, sv: A.filter(a => a.programId === p.id).length, cho: A.filter(a => a.programId === p.id && a.status === 'phe_duyet').reduce((s, a) => s + a.amount, 0) };
    });
    $('#view').innerHTML = `<div class="page-head"><h1>Tổng quan &amp; báo cáo</h1><div class="toolbar">
        <button class="btn btn-light" id="printBtn" type="button">In báo cáo</button><button class="btn" id="csvBtn" type="button">Xuất CSV</button></div></div>
      <div class="stats">
        <div class="stat stat-blue"><span>Tổng tài trợ đã nhận</span><strong>${money(t.T)}</strong></div>
        <div class="stat stat-green"><span>Tổng đã chi</span><strong>${money(t.C)}</strong></div>
        <div class="stat stat-teal"><span>Số dư hiện tại</span><strong>${money(t.S)}</strong></div>
        <div class="stat"><span>Cam kết chưa nhận</span><strong>${money(camKet)}</strong></div>
        <div class="stat"><span>Đã phê duyệt chưa chi</span><strong>${money(choChi)}</strong></div></div>
      ${t.S < 0 ? '<div class="alert alert-err">Cảnh báo: tổng chi đang lớn hơn tổng tài trợ đã nhận. Hãy kiểm tra lại dữ liệu.</div>' : ''}
      <section class="card"><h2>Báo cáo theo chương trình</h2><div class="table-wrap"><table><thead><tr><th>Chương trình</th><th>Năm</th><th class="num">Tài trợ nhận</th><th class="num">Đã chi</th><th class="num">Còn lại</th><th class="num">SV</th></tr></thead><tbody>
      ${byProg.map(x => `<tr><td>${esc(x.p.name)}</td><td>${x.p.year}</td><td class="num">${money(x.tt.T)}</td><td class="num">${money(x.tt.C)}</td><td class="num">${money(x.tt.S)}</td><td class="num">${x.sv}</td></tr>`).join('') || '<tr><td colspan="6" class="empty">Chưa có dữ liệu.</td></tr>'}
      </tbody></table></div><p class="muted">Các khoản không gắn chương trình chỉ tính vào tổng quỹ.</p></section>
      <section class="card no-print"><h2>Thao tác gần đây</h2><div class="table-wrap"><table><thead><tr><th>Thời gian</th><th>Thao tác</th><th>Mục</th></tr></thead><tbody>
      ${(QHB.exportLog || (() => JSON.parse(QHB.exportJSON()).log))().slice(0, 8).map(l => `<tr><td>${esc(new Date(l.time).toLocaleString('vi-VN'))}</td><td>${esc(l.action)}</td><td>${esc(l.table)}</td></tr>`).join('') || '<tr><td colspan="3" class="empty">Chưa có thao tác.</td></tr>'}
      </tbody></table></div></section>
      <section class="card no-print"><h2>Sao lưu dữ liệu</h2><p class="muted">Dữ liệu lưu trong trình duyệt này. Hãy tải bản sao lưu định kỳ.</p>
        <div class="toolbar"><button class="btn btn-light" id="bkBtn" type="button">Tải sao lưu (JSON)</button><label class="btn btn-light">Khôi phục từ file<input type="file" id="restore" accept=".json" class="hidden"></label>
        <button class="btn btn-danger" id="resetBtn" type="button">Đặt lại dữ liệu mẫu</button></div></section>`;
    $('#printBtn').onclick = () => window.print();
    $('#csvBtn').onclick = () => {
      const rows = [['Chương trình', 'Năm', 'Tài trợ đã nhận', 'Đã chi', 'Còn lại', 'Số sinh viên', 'Đã phê duyệt chưa chi']]
        .concat(byProg.map(x => [x.p.name, x.p.year, x.tt.T, x.tt.C, x.tt.S, x.sv, x.cho]));
      download('bao_cao_quy_hoc_bong.csv', '\uFEFF' + rows.map(r => r.map(c => '"' + String(c).replace(/"/g, '""') + '"').join(',')).join('\r\n'), 'text/csv;charset=utf-8');
    };
    $('#bkBtn').onclick = () => download('sao_luu_quy_hoc_bong.json', QHB.exportJSON(), 'application/json');
    $('#restore').onchange = e => { const f = e.target.files[0]; if (!f) return; const r = new FileReader();
      r.onload = () => { try { QHB.importJSON(r.result); flash('ok', 'Đã khôi phục dữ liệu.'); overview(); } catch (x) { flash('err', 'File không hợp lệ: ' + x.message); } }; r.readAsText(f); };
    $('#resetBtn').onclick = () => { if (confirm('Xóa toàn bộ dữ liệu hiện tại và nạp lại dữ liệu mẫu?')) { QHB.reset(); flash('ok', 'Đã đặt lại dữ liệu mẫu.'); overview(); } };
  }
  function download(name, text, type) { const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([text], { type })); a.download = name; a.click(); URL.revokeObjectURL(a.href); }

  let state = {};
  function route() {
    const c = cur(); state = {};
    $('#tabs').innerHTML = TABS.map(t => `<a href="#${t[0]}" class="${t[0] === c ? 'active' : ''}">${t[1]}</a>`).join('');
    if (c === 'overview') overview(); else entity(c, state);
  }
  window.addEventListener('hashchange', route);
  route();
})();
