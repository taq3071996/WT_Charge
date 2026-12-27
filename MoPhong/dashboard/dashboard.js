/* Trang điều khiển trụ sạc mô phỏng. Hỏi Core mỗi 1,5 giây rồi vẽ lại. */
(function () {
  'use strict';

  const $ = (id) => document.getElementById(id);
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const fmt = (n, d = 2) => (n === null || n === undefined) ? '—' : Number(n).toLocaleString('vi-VN', { maximumFractionDigits: d });
  const time = (t) => new Date(t * 1000).toLocaleTimeString('vi-VN', { hour12: false });
  const portClass = (c) => 's-' + (c.external ? 'External' : c.status);

  const STATUS_NAMES = {
    Available: 'Sẵn sàng', Preparing: 'Chuẩn bị', Charging: 'App đang sạc', External: 'Khách khác',
    Finishing: 'Xong, chờ rút', Faulted: 'Lỗi', Unavailable: 'Bảo trì',
  };

  let state = null;
  let selected = null; // { code, no }
  let gridSignature = '';
  let lastQr = '';

  async function api(path, options = {}) {
    const res = await fetch(path, { headers: { 'Content-Type': 'application/json' }, ...options });
    const body = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(body.message || ('Lỗi ' + res.status));
    return body;
  }

  function toast(msg, isError) {
    const t = $('toast');
    t.textContent = msg;
    t.className = 'toast show' + (isError ? ' err' : '');
    clearTimeout(toast.timer);
    toast.timer = setTimeout(() => { t.className = 'toast'; }, 2600);
  }

  // ------------------------------------------------------------------ vẽ

  function renderMeta() {
    const b = state.backend;
    $('meta').innerHTML = `
      <span class="pill">Chế độ: <b>${state.mode === 'laravel' ? 'Dùng chung CSDL web' : 'Standalone'}</b></span>
      <span class="pill ${b.ok ? 'ok' : 'bad'}">${esc(b.label)}</span>
      <span class="pill">Tốc độ mô phỏng ×${fmt(state.speedup, 0)}</span>
      <span class="pill">Tự cắm súng: ${state.auto_plug ? 'bật' : 'tắt'}</span>`;

    const order = ['Available', 'Preparing', 'Charging', 'External', 'Finishing', 'Faulted', 'Unavailable'];
    const total = Object.values(state.counts).reduce((a, b) => a + b, 0);
    $('summary').innerHTML = `<div class="stat"><b>${state.stations.length}</b><span>trạm · ${total} cổng</span></div>` +
      order.map((k) => `<div class="stat"><b>${state.counts[k] || 0}</b><span><i class="dot s-${k}"></i>${STATUS_NAMES[k]}</span></div>`).join('');
  }

  function filteredStations() {
    const q = $('q').value.trim().toLowerCase();
    const region = $('region').value;
    const f = $('statusFilter').value;
    return state.stations.filter((s) => {
      if (q && !(s.code + ' ' + s.name + ' ' + s.province).toLowerCase().includes(q)) return false;
      if (region && s.region !== region) return false;
      if (f === 'free') return s.connectors.some((c) => c.status === 'Available' && !c.external);
      if (f === 'active') return s.connectors.some((c) => c.session_id);
      if (f === 'Faulted') return s.connectors.some((c) => c.status === 'Faulted');
      if (f === 'maintenance') return s.status === 'maintenance';
      return true;
    });
  }

  function renderGrid() {
    const list = filteredStations();
    const sig = JSON.stringify([selected, $('q').value, $('region').value, $('statusFilter').value,
      list.map((s) => [s.code, s.connectors.map((c) => c.status + (c.external ? 'x' : '') + (c.session_id || ''))])]);
    if (sig === gridSignature) return;
    gridSignature = sig;

    $('grid').innerHTML = list.length ? list.map((s) => {
      const live = s.connectors.some((c) => c.session_id);
      return `<article class="station ${s.status === 'maintenance' ? 'maint' : ''} ${live ? 'has-live' : ''}">
        <header><span class="code">${esc(s.code)}</span><span class="kw">${fmt(s.power_kw, 0)} kW</span></header>
        <div class="name" title="${esc(s.name)}">${esc(s.name)}</div>
        <div class="prov">${esc(s.province)} · ${esc(s.region)}</div>
        <div class="ports">${s.connectors.map((c) => {
          const sel = selected && selected.code === s.code && selected.no === c.no ? ' selected' : '';
          return `<button class="port ${portClass(c)}${sel}" data-code="${esc(s.code)}" data-no="${c.no}" title="Cổng ${c.no}: ${esc(c.label)}">${c.no}</button>`;
        }).join('')}</div>
      </article>`;
    }).join('') : '<p class="muted">Không có trạm nào khớp bộ lọc.</p>';
  }

  function findSelected() {
    if (!selected) return null;
    const st = state.stations.find((s) => s.code === selected.code);
    if (!st) return null;
    const c = st.connectors.find((x) => x.no === selected.no);
    return c ? { st, c } : null;
  }

  function renderDetail() {
    const found = findSelected();
    if (!found) return;
    const { st, c } = found;
    const session = c.session_id ? state.sessions.find((s) => s.id === c.session_id) : null;
    const cls = portClass(c);
    const can = {
      plug: !c.plugged && !c.external && !['Faulted', 'Unavailable'].includes(c.status),
      unplug: c.plugged && !c.external,
      fault: !['Faulted', 'Unavailable'].includes(c.status) && !c.external,
      recover: c.status === 'Faulted',
      occupy: c.status === 'Available' && !c.external && !c.session_id,
      free: c.external,
    };

    let live = '';
    if (session) {
      const pct = session.limit_kwh ? Math.min(100, session.kwh / session.limit_kwh * 100) : 0;
      live = `<div class="live">
        <div class="row"><b>Phiên #${session.id} · ${esc(session.user_email)}</b><span class="tag ${session.status}">${esc(session.status_label)}</span></div>
        <div class="row"><span>Đã sạc</span><b>${fmt(session.kwh, 3)} / ${fmt(session.limit_kwh, 3)} kWh</b></div>
        <div class="bar"><i style="width:${pct}%"></i></div>
        <div class="row"><span>Công suất · Pin xe</span><b>${fmt(session.power_kw, 1)} kW · ${fmt(session.soc, 0)}%</b></div>
        <div class="row"><span>Thời gian mô phỏng</span><b>${session.simulated_minutes} phút</b></div>
        <div class="actions" style="margin-top:8px"><button class="btn danger sm" data-stop="${session.id}">Dừng phiên từ trụ</button></div>
      </div>`;
    }

    $('detail').innerHTML = `
      <div class="detail-head">
        <div><h2>${esc(st.code)} · cổng ${c.no}</h2><div class="muted">${esc(st.name)} · ${fmt(st.power_kw, 0)} kW</div></div>
        <span class="badge ${cls}">${esc(c.label)}</span>
      </div>
      <div class="qr-box">
        <canvas id="qrCanvas" width="280" height="280" aria-label="Mã QR của cổng"></canvas>
        <div>
          <div class="qr-text">${esc(c.qr)}</div>
          <div class="muted" style="font-size:12px;margin-bottom:8px">Tải ảnh này rồi mở App → Quét QR → Tải ảnh lên.</div>
          <button class="btn accent sm" id="dlQr">Tải ảnh QR (PNG)</button>
        </div>
      </div>
      <div class="muted" style="font-size:12px;margin-bottom:6px">Giả lập phía trụ:</div>
      <div class="actions">
        <button class="btn light sm" data-act="plug" ${can.plug ? '' : 'disabled'}>Cắm súng</button>
        <button class="btn light sm" data-act="unplug" ${can.unplug ? '' : 'disabled'}>Rút súng</button>
        <button class="btn light sm" data-act="fault" ${can.fault ? '' : 'disabled'}>Báo lỗi</button>
        <button class="btn light sm" data-act="recover" ${can.recover ? '' : 'disabled'}>Khôi phục</button>
        <button class="btn light sm" data-act="occupy" ${can.occupy ? '' : 'disabled'}>Khách khác chiếm</button>
        <button class="btn light sm" data-act="free" ${can.free ? '' : 'disabled'}>Giải phóng</button>
      </div>
      ${live}`;

    drawQr($('qrCanvas'), c.qr);
  }

  function drawQr(canvas, text, caption) {
    const qr = qrcode(0, 'M');
    qr.addData(text);
    qr.make();
    const n = qr.getModuleCount();
    const ctx = canvas.getContext('2d');
    const pad = 4;
    const footer = caption ? 70 : 0;
    const cell = Math.floor((canvas.width) / (n + pad * 2));
    const size = cell * (n + pad * 2);
    if (!caption) canvas.width = size; // giữ ảnh vuông khi chỉ hiện trên trang
    canvas.height = size + footer;
    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    const off = Math.floor((canvas.width - size) / 2) + pad * cell;
    ctx.fillStyle = '#000';
    for (let r = 0; r < n; r++) for (let col = 0; col < n; col++) {
      if (qr.isDark(r, col)) ctx.fillRect(off + col * cell, pad * cell + r * cell, cell, cell);
    }
    if (caption) {
      ctx.fillStyle = '#0123a1';
      ctx.textAlign = 'center';
      ctx.font = 'bold 26px system-ui, sans-serif';
      ctx.fillText(text, canvas.width / 2, size + 26);
      ctx.fillStyle = '#334155';
      ctx.font = '18px system-ui, sans-serif';
      ctx.fillText(caption, canvas.width / 2, size + 54);
    }
  }

  function downloadQr() {
    const found = findSelected();
    if (!found) return;
    const canvas = document.createElement('canvas');
    canvas.width = 600;
    drawQr(canvas, found.c.qr, `${found.st.name} · Cổng ${found.c.no}`);
    const a = document.createElement('a');
    a.href = canvas.toDataURL('image/png');
    a.download = `QR_${found.st.code}_cong${found.c.no}.png`;
    a.click();
  }

  function renderSessions() {
    const rows = state.sessions;
    $('sessions').innerHTML = '<tr><th>#</th><th>Khách</th><th>Trạm/cổng</th><th>kWh</th><th>Trạng thái</th><th>Trừ kWh</th></tr>' +
      (rows.length ? rows.map((s) => {
        let sync = '—';
        if (s.sync === 'synced') sync = fmt(s.deducted_kwh, 3) + (s.excess_kwh > 0 ? ` <span class="tag failed">vượt ${fmt(s.excess_kwh, 3)}</span>` : '');
        else if (s.sync === 'pending') sync = `<span class="tag sync-pending" title="${esc(s.sync_error || '')}">chờ đồng bộ</span>`;
        return `<tr><td>${s.id}</td><td>${esc(s.user_email.split('@')[0])}</td><td>${esc(s.station_code)}/${s.connector}</td>
          <td>${fmt(s.kwh, 3)}</td><td><span class="tag ${s.status}" title="${esc(s.stop_reason_label || '')}">${esc(s.status_label)}</span></td><td>${sync}</td></tr>`;
      }).join('') : '<tr><td colspan="6" class="muted">Chưa có phiên nào. Mở App để bắt đầu.</td></tr>');
  }

  function renderAccounts() {
    const local = state.mode === 'standalone';
    $('accHint').textContent = local ? '· mật khẩu demo12345' : '· số kWh lấy từ web';
    $('accounts').innerHTML = state.accounts.map((a) => `<li>
      <div><div>${esc(a.name)}</div><div class="muted" style="font-size:12px">${esc(a.email)}${a.role === 'admin' ? ' · quản trị' : ''}</div></div>
      <div style="display:flex;align-items:center;gap:8px">
        <span class="kwh">${a.role === 'admin' ? '' : fmt(a.remaining_kwh, 3) + ' kWh'}</span>
        ${local && a.role !== 'admin' ? `<button class="btn light sm" data-topup="${a.id}" title="Cộng gói demo (chỉ ở chế độ standalone)">+40 kWh</button>` : ''}
      </div></li>`).join('');
  }

  function renderLog() {
    const cls = { '←': 'd-in', '→': 'd-out', '⇄': 'd-web', '!': 'd-err', '•': '' };
    $('log').innerHTML = state.events.map((e) => `<li><time>${time(e.t)}</time><span class="${cls[e.dir] || ''}">${esc(e.dir)}</span>
      <span>${e.station ? `<span class="st">${esc(e.station)}</span>` : ''}${esc(e.msg)}</span></li>`).join('');
  }

  function render() {
    renderMeta();
    renderGrid();
    const found = findSelected();
    const key = found ? JSON.stringify([found.c, state.sessions.find((s) => s.id === found.c.session_id)]) : '';
    if (key !== lastQr) { lastQr = key; renderDetail(); }
    renderSessions();
    renderAccounts();
    renderLog();
  }

  async function refresh() {
    try {
      state = await api('/api/sim/state');
      render();
    } catch (e) {
      $('meta').innerHTML = `<span class="pill bad">Mất kết nối Core: ${esc(e.message)}</span>`;
    }
  }

  // ------------------------------------------------------------------ sự kiện

  $('grid').addEventListener('click', (e) => {
    const btn = e.target.closest('.port');
    if (!btn) return;
    selected = { code: btn.dataset.code, no: Number(btn.dataset.no) };
    lastQr = '';
    render();
  });

  $('detail').addEventListener('click', async (e) => {
    if (e.target.id === 'dlQr') return downloadQr();
    const act = e.target.dataset.act;
    const stop = e.target.dataset.stop;
    try {
      if (act && selected) {
        await api(`/api/sim/connectors/${selected.code}/${selected.no}/${act}`, { method: 'POST' });
        toast('Đã gửi: ' + e.target.textContent);
      } else if (stop) {
        await api(`/api/sim/sessions/${stop}/stop`, { method: 'POST' });
        toast('Đã dừng phiên #' + stop);
      } else return;
      refresh();
    } catch (err) { toast(err.message, true); }
  });

  $('accounts').addEventListener('click', async (e) => {
    const id = e.target.dataset.topup;
    if (!id) return;
    try {
      await api(`/api/sim/users/${id}/topup`, { method: 'POST', body: JSON.stringify({ kwh: 40 }) });
      toast('Đã cộng 40 kWh demo');
      refresh();
    } catch (err) { toast(err.message, true); }
  });

  $('reset').addEventListener('click', async () => {
    if (!confirm('Xóa mọi phiên sạc và đưa kWh demo về ban đầu?')) return;
    try { await api('/api/sim/reset', { method: 'POST' }); toast('Đã đặt lại dữ liệu'); refresh(); }
    catch (err) { toast(err.message, true); }
  });

  ['q', 'region', 'statusFilter'].forEach((id) => $(id).addEventListener('input', () => state && renderGrid()));

  refresh();
  setInterval(refresh, 1500);
})();
