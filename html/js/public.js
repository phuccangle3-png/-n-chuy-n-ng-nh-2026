/* Các trang công khai: trang chủ, tài trợ, chi tiêu, chương trình, sinh viên nhận học bổng. */
(function () {
  const { esc, money, date, maskId } = QHB.fmt, S = QHB.STATUS;
  const page = document.body.dataset.page, $ = s => document.querySelector(s);

  function filterBar(opts, onChange) {
    const progs = QHB.all('programs').sort((a, b) => b.year - a.year);
    let h = '<label>Năm<select id="fYear"><option value="">Tất cả</option>' + QHB.years().map(y => `<option>${y}</option>`).join('') + '</select></label>';
    if (opts.prog !== false) h += '<label>Chương trình<select id="fProg"><option value="">Tất cả</option>' + progs.map(p => `<option value="${p.id}">${esc(p.name)} (${p.year})</option>`).join('') + '</select></label>';
    if (opts.status) h += '<label>Trạng thái<select id="fStatus"><option value="">Tất cả</option>' + Object.entries(opts.status).map(([k, v]) => `<option value="${k}">${esc(v)}</option>`).join('') + '</select></label>';
    if (opts.q) h += '<label>Tìm kiếm<input type="search" id="fQ" placeholder="Từ khóa..."></label>';
    h += '<button class="btn btn-light" type="button" id="fReset">Xóa lọc</button>';
    const el = $('#filters'); el.className = 'filter-bar'; el.innerHTML = h;
    const sp = new URLSearchParams(location.search);                 // hỗ trợ liên kết ?prog=1
    if ($('#fProg') && sp.get('prog')) $('#fProg').value = sp.get('prog');
    el.addEventListener('input', onChange); el.addEventListener('change', onChange);
    $('#fReset').addEventListener('click', () => { el.querySelectorAll('select,input').forEach(i => i.value = ''); onChange(); });
    return () => ({ year: +($('#fYear').value) || null, prog: +($('#fProg')?.value) || null, status: $('#fStatus')?.value || '', q: ($('#fQ')?.value || '').trim().toLowerCase() });
  }
  function table(heads, rows) {
    return '<div class="table-wrap"><table><thead><tr>' + heads.map(h => `<th${h[1] ? ' class="num"' : ''}>${h[0]}</th>`).join('') + '</tr></thead><tbody>' +
      (rows.length ? rows.join('') : `<tr><td colspan="${heads.length}" class="empty">Không có dữ liệu phù hợp.</td></tr>`) + '</tbody></table></div>';
  }
  const yr = d => +d.slice(0, 4);
  const sum = a => a.reduce((s, x) => s + x.amount, 0);

  function barChart(data) {
    if (!data.length) return '<p class="empty">Chưa có dữ liệu.</p>';
    const W = 640, H = 280, L = 56, B = 30, T = 14, max = Math.max(...data.flatMap(d => [d.thu, d.chi]), 1);
    const gw = (W - L - 10) / data.length, bw = Math.min(40, gw / 3);
    let s = `<svg class="chart-svg" viewBox="0 0 ${W} ${H}" role="img" aria-label="Biểu đồ thu chi theo năm">`;
    for (let i = 0; i <= 4; i++) {
      const y = T + (H - T - B) * (1 - i / 4);
      s += `<line x1="${L}" x2="${W - 6}" y1="${y}" y2="${y}" stroke="#dde5ee"/><text x="${L - 6}" y="${y + 4}" font-size="11" text-anchor="end" fill="#6b7785">${Math.round(max * i / 4 / 1e6).toLocaleString('vi-VN')} tr</text>`;
    }
    data.forEach((d, i) => {
      const x = L + gw * i + gw / 2, ph = (H - T - B);
      [[d.thu, '#1e6fd0', -bw], [d.chi, '#2e9e6b', 0]].forEach(([v, c, off]) => {
        const h = ph * v / max; s += `<rect x="${x + off}" y="${T + ph - h}" width="${bw}" height="${h}" fill="${c}" rx="3"><title>${money(v)}</title></rect>`;
      });
      s += `<text x="${x}" y="${H - 10}" font-size="12" text-anchor="middle" fill="#1f2a37">${d.label}</text>`;
    });
    return s + '</svg><div class="legend"><span><i style="background:#1e6fd0"></i>Tài trợ đã nhận</span><span><i style="background:#2e9e6b"></i>Đã chi</span></div>';
  }

  const pages = {
    home() {
      const f = filterBar({}, render);
      function render() {
        const v = f(), t = QHB.totals(v.year, v.prog);
        $('#stats').innerHTML = `
          <div class="stat stat-blue"><span>Tổng tiền tài trợ (đã nhận)</span><strong>${money(t.T)}</strong></div>
          <div class="stat stat-green"><span>Tổng tiền đã sử dụng</span><strong>${money(t.C)}</strong></div>
          <div class="stat stat-teal"><span>Số dư hiện tại</span><strong>${money(t.S)}</strong></div>
          <div class="stat"><span>Chương trình học bổng</span><strong>${t.programs}</strong></div>
          <div class="stat"><span>Sinh viên nhận học bổng</span><strong>${t.recipients}</strong></div>`;
      }
      render();
      $('#chart').innerHTML = barChart(QHB.yearsSummary());
      const rd = QHB.all('donations').filter(d => d.status === 'da_nhan').sort((a, b) => b.date.localeCompare(a.date)).slice(0, 5);
      const rc = QHB.all('expenses').sort((a, b) => b.date.localeCompare(a.date)).slice(0, 5);
      $('#recentD').innerHTML = table([['Ngày'], ['Nhà tài trợ'], ['Số tiền', 1]], rd.map(d => `<tr><td>${date(d.date)}</td><td>${esc(QHB.donorName(d))}</td><td class="num">${money(d.amount)}</td></tr>`));
      $('#recentC').innerHTML = table([['Ngày'], ['Nội dung'], ['Số tiền', 1]], rc.map(d => `<tr><td>${date(d.date)}</td><td>${esc(d.content)}</td><td class="num">${money(d.amount)}</td></tr>`));
    },
    donations() {
      const f = filterBar({ q: true }, render);
      function render() {
        const v = f();
        const list = QHB.all('donations').filter(d => d.status === 'da_nhan' && (!v.year || yr(d.date) === v.year) && (!v.prog || d.programId === v.prog) &&
          (!v.q || (d.content || '').toLowerCase().includes(v.q) || QHB.donorName(d).toLowerCase().includes(v.q))).sort((a, b) => b.date.localeCompare(a.date));
        $('#summary').innerHTML = `${list.length} khoản · Tổng: <strong>${money(sum(list))}</strong> (chỉ gồm các khoản đã nhận)`;
        $('#out').innerHTML = table([['Ngày nhận'], ['Nhà tài trợ'], ['Nội dung'], ['Chương trình'], ['Số tiền', 1]],
          list.map(d => `<tr><td>${date(d.date)}</td><td>${esc(QHB.donorName(d))}</td><td>${esc(d.content)}</td><td>${esc(QHB.programName(d.programId) || '—')}</td><td class="num">${money(d.amount)}</td></tr>`));
      } render();
    },
    expenses() {
      const f = filterBar({ q: true }, render);
      function render() {
        const v = f();
        const list = QHB.all('expenses').filter(d => (!v.year || yr(d.date) === v.year) && (!v.prog || d.programId === v.prog) && (!v.q || d.content.toLowerCase().includes(v.q))).sort((a, b) => b.date.localeCompare(a.date));
        $('#summary').innerHTML = `${list.length} khoản · Tổng: <strong>${money(sum(list))}</strong>`;
        $('#out').innerHTML = table([['Ngày chi'], ['Nội dung'], ['Chương trình'], ['Số tiền', 1]],
          list.map(d => `<tr><td>${date(d.date)}</td><td>${esc(d.content)}</td><td>${esc(QHB.programName(d.programId) || 'Chi chung')}</td><td class="num">${money(d.amount)}</td></tr>`));
      } render();
    },
    programs() {
      const f = filterBar({ prog: false, q: true, status: S.program }, render);
      function render() {
        const v = f();
        const list = QHB.all('programs').filter(p => (!v.year || p.year === v.year) && (!v.status || p.status === v.status) &&
          (!v.q || (p.name + ' ' + (p.conditions || '')).toLowerCase().includes(v.q))).sort((a, b) => b.year - a.year);
        $('#out').innerHTML = list.length ? '<div class="cards">' + list.map(p => `
          <article class="card program"><h3>${esc(p.name)} <span class="badge">${esc(S.program[p.status])}</span></h3>
          <p class="muted">Năm ${p.year}${p.start ? ' · ' + date(p.start) + ' – ' + date(p.end) : ''}</p>
          <p>${esc(p.conditions || 'Chưa cập nhật điều kiện xét nhận.')}</p>
          <p><strong>Sinh viên nhận:</strong> ${QHB.all('awards').filter(a => a.programId === p.id).length}</p>
          <a href="recipients.html?prog=${p.id}">Xem sinh viên nhận học bổng →</a></article>`).join('') + '</div>' : '<p class="empty">Không có chương trình phù hợp.</p>';
      } render();
    },
    recipients() {
      const f = filterBar({ q: true }, render);
      function render() {
        const v = f();
        const list = QHB.all('awards').map(a => ({ a, s: QHB.get('students', a.studentId), p: QHB.get('programs', a.programId) })).filter(x => x.s && x.p &&
          (!v.year || yr(x.a.date) === v.year) && (!v.prog || x.a.programId === v.prog) && (!v.q || (x.s.name + ' ' + (x.s.faculty || '')).toLowerCase().includes(v.q)))
          .sort((x, y) => y.a.date.localeCompare(x.a.date));
        $('#summary').innerHTML = `${list.length} lượt nhận · Mã sinh viên được che một phần để bảo vệ thông tin cá nhân.`;
        $('#out').innerHTML = table([['Họ tên'], ['Mã SV'], ['Khoa'], ['Chương trình'], ['Ngày trao'], ['Trạng thái'], ['Số tiền', 1]],
          list.map(({ a, s, p }) => `<tr><td>${esc(s.name)}</td><td>${esc(maskId(s.code))}</td><td>${esc(s.faculty)}</td><td>${esc(p.name)}</td><td>${date(a.date)}</td>
          <td><span class="badge ${a.status === 'da_chi' ? 'badge-ok' : 'badge-warn'}">${esc(S.award[a.status])}</span></td><td class="num">${money(a.amount)}</td></tr>`));
      } render();
    }
  };
  (pages[page] || (() => { }))();
})();
