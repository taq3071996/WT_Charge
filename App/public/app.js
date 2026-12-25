/* WT Charge App: quét QR trụ sạc → liên kết → sạc → trừ kWh.
 * Ứng dụng một trang, điều hướng bằng #/đường-dẫn. Dữ liệu lấy từ Core qua /api (serve.py chuyển tiếp).
 */
(function () {
  'use strict';

  // ================================================================ tiện ích

  const $ = (sel, root = document) => root.querySelector(sel);
  const screen = $('#screen');
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const num = (n, d = 2) => (n === null || n === undefined) ? '—' : Number(n).toLocaleString('vi-VN', { minimumFractionDigits: 0, maximumFractionDigits: d });
  const vnd = (n) => (n === null || n === undefined) ? '—' : Math.round(n).toLocaleString('vi-VN') + ' đ';
  const QR_RE = /^WTC:([A-Za-z0-9_\-]{1,30}):(\d{1,2})$/;
  const uuid = () => (crypto.randomUUID ? crypto.randomUUID() : 'k' + Date.now() + Math.random().toString(16).slice(2));
  const buzz = (p) => { try { navigator.vibrate && navigator.vibrate(p); } catch (e) { /* bỏ qua */ } };

  function minutesText(m) {
    if (m < 60) return `${m} phút`;
    return `${Math.floor(m / 60)} giờ ${m % 60} phút`;
  }
  function clock(sec) {
    sec = Math.max(0, Math.round(sec));
    const m = Math.floor(sec / 60), s = sec % 60;
    return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
  }
  function dateText(t) {
    if (!t) return '';
    return new Date(t * 1000).toLocaleString('vi-VN', { hour: '2-digit', minute: '2-digit', day: '2-digit', month: '2-digit' });
  }

  function toast(msg, isError) {
    const t = $('#toast');
    t.textContent = msg;
    t.className = 'toast show' + (isError ? ' err' : '');
    clearTimeout(toast.timer);
    toast.timer = setTimeout(() => { t.className = 'toast'; }, 2800);
  }

  // ================================================================ trạng thái + API

  const store = {
    get token() { return localStorage.getItem('wtc_token'); },
    set token(v) { v ? localStorage.setItem('wtc_token', v) : localStorage.removeItem('wtc_token'); },
    me: null,
  };

  class ApiError extends Error {
    constructor(message, status, body) { super(message); this.status = status; this.body = body; }
  }

  async function api(path, { method = 'GET', body } = {}) {
    let res;
    try {
      res = await fetch(path, {
        method,
        headers: { 'Content-Type': 'application/json', ...(store.token ? { Authorization: 'Bearer ' + store.token } : {}) },
        body: body ? JSON.stringify(body) : undefined,
      });
    } catch (e) {
      throw new ApiError('Mất kết nối mạng. Kiểm tra lại rồi thử lại.', 0, {});
    }
    const data = await res.json().catch(() => ({}));
    if (res.status === 401 && path !== '/api/auth/login') {
      store.token = null;
      store.me = null;
      go('#/login');
      throw new ApiError(data.message || 'Bạn cần đăng nhập lại.', 401, data);
    }
    if (!res.ok) throw new ApiError(data.message || ('Lỗi ' + res.status), res.status, data);
    return data;
  }

  async function loadMe() {
    store.me = await api('/api/me');
    return store.me;
  }

  // ================================================================ điều hướng

  let cleanup = null;
  const go = (hash) => { if (location.hash !== hash) location.hash = hash; else route(); };

  function setTabs(active, visible = true) {
    screen.classList.toggle('no-tabs', !visible);
    document.querySelectorAll('#tabbar a').forEach((a) => a.classList.toggle('active', a.dataset.tab === active));
  }

  function every(ms, fn) {
    const id = setInterval(fn, ms);
    const prev = cleanup;
    cleanup = () => { clearInterval(id); prev && prev(); };
  }

  async function route() {
    if (cleanup) { cleanup(); cleanup = null; }
    const parts = (location.hash || '#/home').slice(2).split('/');
    const [page] = parts;

    if (!store.token && page !== 'login') return go('#/login');
    screen.scrollTop = 0;

    try {
      switch (page) {
        case 'login': return renderLogin();
        case 'home': return await renderHome();
        case 'scan': return renderScan();
        case 'stations': return await renderStations(decodeURIComponent(parts[1] || ''));
        case 'connector': return await renderConnector(decodeURIComponent(parts[1]), Number(parts[2]));
        case 'session': return await renderSession(Number(parts[1]));
        case 'history': return await renderHistory();
        case 'account': return await renderAccount();
        default: return go('#/home');
      }
    } catch (e) {
      if (e.status === 401) return;
      screen.innerHTML = `<div class="top"><h1>Có lỗi</h1></div>
        <div class="body"><div class="error-box">${esc(e.message)}</div>
        <button class="btn ghost" onclick="location.reload()">Thử lại</button></div>`;
    }
  }

  // ================================================================ đăng nhập

  function renderLogin() {
    setTabs(null, false);
    if (store.token) return go('#/home');
    screen.innerHTML = `
      <div class="login">
        <div class="hero">
          <div class="logo" aria-hidden="true">⚡</div>
          <h1>WT Charge</h1>
          <p>Quét QR · Sạc xe · Trừ kWh từ gói đã mua</p>
        </div>
        <form class="card stack" id="loginForm" novalidate>
          <h2 style="margin:0 0 4px">Đăng nhập</h2>
          <p class="muted small" style="margin:0 0 6px">Dùng chung tài khoản với website WT Charge.</p>
          <div id="loginErr"></div>
          <div class="field"><label for="email">Email</label>
            <input id="email" type="email" autocomplete="username" required placeholder="ban@wtcharge.test"></div>
          <div class="field"><label for="password">Mật khẩu</label>
            <input id="password" type="password" autocomplete="current-password" required placeholder="••••••••"></div>
          <button class="btn" type="submit" id="loginBtn">Đăng nhập</button>
          <div class="divider">Tài khoản demo · mật khẩu demo12345</div>
          <div class="chips">
            ${['an', 'binh', 'chi', 'dung'].map((k) => `<button type="button" class="chip" data-demo="${k}">${k}@wtcharge.test</button>`).join('')}
          </div>
        </form>
      </div>`;

    const form = $('#loginForm');
    form.addEventListener('click', (e) => {
      const k = e.target.dataset.demo;
      if (!k) return;
      $('#email').value = `${k}@wtcharge.test`;
      $('#password').value = 'demo12345';
    });
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = $('#loginBtn');
      btn.disabled = true;
      btn.textContent = 'Đang đăng nhập…';
      try {
        const res = await api('/api/auth/login', { method: 'POST', body: { email: $('#email').value, password: $('#password').value } });
        store.token = res.token;
        buzz(20);
        go('#/home');
      } catch (err) {
        $('#loginErr').innerHTML = `<div class="error-box">${esc(err.message)}</div>`;
        btn.disabled = false;
        btn.textContent = 'Đăng nhập';
      }
    });
  }

  // ================================================================ trang chủ

  async function renderHome() {
    setTabs('home');
    screen.innerHTML = '<div class="top" style="height:220px"></div><div class="body"><div class="skeleton"></div><div class="skeleton"></div></div>';
    const [me, hist] = await Promise.all([loadMe(), api('/api/my/sessions')]);
    const u = me.user;
    const first = u.name.split(' ').slice(-1)[0];
    const active = me.active_session;
    const recent = hist.data.filter((s) => s.status === 'completed').slice(0, 3);

    screen.innerHTML = `
      <div class="top">
        <div class="hello">
          <div><p style="margin:0">Xin chào,</p><h1>${esc(first)} 👋</h1></div>
          <a class="avatar" href="#/account" aria-label="Tài khoản">${esc(first[0] || '?')}</a>
        </div>
        <div class="balance">
          <div class="label">kWh còn lại trong gói</div>
          <div class="value">${me.remaining_kwh === null ? '—' : num(me.remaining_kwh)} <small>kWh</small></div>
          ${me.remaining_error ? `<div class="small">⚠ ${esc(me.remaining_error)}</div>` : ''}
          <div class="row">
            <span>≈ ${vnd((me.remaining_kwh || 0) * me.kwh_value_vnd)}</span>
            <a href="${esc(me.web_url)}" target="_blank" rel="noopener">Mua thêm gói</a>
          </div>
        </div>
      </div>
      <div class="body">
        ${active ? `<a class="live-banner" href="#/session/${active.id}">
            <span class="pulse"></span>
            <div style="flex:1"><b>${active.status === 'pending' ? 'Đang chờ cắm súng sạc' : 'Đang sạc'} · ${esc(active.station_code)} cổng ${active.connector}</b>
            <div class="small">${num(active.kwh, 2)} kWh · chạm để xem</div></div><span>›</span></a>` : ''}

        <a class="card cta" href="#/scan">
          <span class="qr-ic"><svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M7 12h10"/></svg></span>
          <div style="flex:1"><b>Quét QR trụ sạc</b><div class="muted small">Tải ảnh mã QR dán trên trụ để bắt đầu sạc</div></div>
          <span class="muted">›</span>
        </a>

        <div class="card">
          <h2>Sạc trong 3 bước</h2>
          <div class="steps">
            <div><b>1</b>Quét QR trên trụ</div>
            <div><b>2</b>Cắm súng, bấm bắt đầu</div>
            <div><b>3</b>Tự trừ kWh khi xong</div>
          </div>
        </div>

        <div class="card">
          <div class="row"><h2 style="margin:0">Phiên sạc gần đây</h2><a class="small" href="#/history" style="color:var(--brand)">Xem tất cả</a></div>
          <div class="list">${recent.length ? recent.map(sessionItem).join('') : '<p class="muted small">Chưa có phiên sạc nào.</p>'}</div>
        </div>
      </div>`;
  }

  function sessionItem(s) {
    const right = s.status === 'completed'
      ? `<div class="end">${num(s.kwh, 2)} kWh<div class="muted small">${s.sync === 'synced' ? '−' + num(s.deducted_kwh, 2) + ' kWh' : 'chờ đồng bộ'}</div></div>`
      : `<span class="tag ${s.status}">${esc(s.status_label)}</span>`;
    return `<a class="list-item" href="#/session/${s.id}">
      <span class="ic">⚡</span>
      <div class="main"><div class="title">${esc(s.station_name)}</div>
      <div class="muted small">${esc(s.station_code)} · cổng ${s.connector} · ${dateText(s.ended_at || s.created_at)}</div></div>
      ${right}</a>`;
  }

  // ================================================================ quét QR

  function renderScan() {
    setTabs('scan');
    screen.innerHTML = `
      <div class="top plain">
        <h1>Quét QR trụ sạc</h1>
        <p class="muted">Chụp hoặc chọn ảnh mã QR dán trên trụ. Mã có dạng <b>WTC:mã trạm:số cổng</b>.</p>
      </div>
      <div class="body" style="padding-top:0">
        <label class="viewfinder" id="vf" for="qrFile">
          <div class="frame"><i></i><i></i><i></i><i></i></div>
          <div class="laser"></div>
          <div class="hint" id="vfHint"><b>Chạm để tải ảnh QR</b>Trên máy tính có thể kéo thả ảnh vào đây</div>
        </label>
        <input type="file" id="qrFile" accept="image/*" hidden>
        <div id="scanMsg"></div>
        <label class="btn accent" for="qrFile">📷 Chụp / chọn ảnh QR</label>

        <div class="divider">hoặc nhập mã trên trụ</div>
        <form class="inline" id="manual">
          <input id="code" placeholder="WTC:STN_001:1" aria-label="Mã trụ" autocomplete="off">
          <button class="btn sm" type="submit">Kết nối</button>
        </form>
        <a class="btn ghost" href="#/stations">Chọn trạm từ danh sách</a>
        <canvas id="work" hidden></canvas>
      </div>`;

    const vf = $('#vf');
    const input = $('#qrFile');
    input.addEventListener('change', () => input.files[0] && handleImage(input.files[0]));
    ['dragenter', 'dragover'].forEach((ev) => vf.addEventListener(ev, (e) => { e.preventDefault(); vf.classList.add('drag'); }));
    ['dragleave', 'drop'].forEach((ev) => vf.addEventListener(ev, (e) => { e.preventDefault(); vf.classList.remove('drag'); }));
    vf.addEventListener('drop', (e) => { const f = e.dataTransfer.files[0]; if (f) handleImage(f); });

    $('#manual').addEventListener('submit', (e) => {
      e.preventDefault();
      let text = $('#code').value.trim().toUpperCase();
      if (/^[A-Z0-9_\-]+:\d+$/.test(text)) text = 'WTC:' + text;
      openQr(text);
    });
  }

  async function handleImage(file) {
    const vf = $('#vf');
    const msg = $('#scanMsg');
    msg.innerHTML = '';
    vf.classList.remove('found');
    vf.querySelector('img')?.remove();
    const url = URL.createObjectURL(file);
    const img = new Image();
    img.alt = 'Ảnh QR đã chọn';
    img.src = url;
    vf.prepend(img);
    $('#vfHint').innerHTML = '<b>Đang đọc mã QR…</b>';
    try {
      await img.decode();
      const text = decodeQr(img);
      if (!text) throw new Error('Không tìm thấy mã QR trong ảnh. Hãy chụp gần hơn, đủ sáng và không bị lóa.');
      vf.classList.add('found');
      $('#vfHint').innerHTML = `<b>Đã đọc: ${esc(text)}</b>`;
      buzz([30, 40, 30]);
      setTimeout(() => openQr(text), 450);
    } catch (e) {
      $('#vfHint').innerHTML = '<b>Chạm để thử ảnh khác</b>';
      msg.innerHTML = `<div class="error-box">${esc(e.message || 'Không đọc được ảnh.')}</div>`;
    } finally {
      URL.revokeObjectURL(url);
      $('#qrFile').value = '';
    }
  }

  /** Đọc QR ngay trên trình duyệt (jsQR). Thử vài kích thước vì ảnh điện thoại thường rất lớn. */
  function decodeQr(img) {
    const canvas = $('#work');
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    const w0 = img.naturalWidth, h0 = img.naturalHeight;
    for (const side of [1000, 700, 1600, 450]) {
      const scale = Math.min(1, side / Math.max(w0, h0));
      const w = Math.max(1, Math.round(w0 * scale)), h = Math.max(1, Math.round(h0 * scale));
      canvas.width = w; canvas.height = h;
      ctx.fillStyle = '#fff';
      ctx.fillRect(0, 0, w, h);
      ctx.drawImage(img, 0, 0, w, h);
      const data = ctx.getImageData(0, 0, w, h);
      const code = window.jsQR(data.data, w, h, { inversionAttempts: 'attemptBoth' });
      if (code && code.data) return code.data.trim();
    }
    return null;
  }

  function openQr(text) {
    const m = QR_RE.exec(text);
    if (!m) {
      const box = $('#scanMsg');
      if (box) box.innerHTML = `<div class="error-box">“${esc(text)}” không phải mã trụ WT Charge. Mã đúng có dạng WTC:STN_001:1.</div>`;
      return;
    }
    go(`#/connector/${encodeURIComponent(m[1].toUpperCase())}/${m[2]}`);
  }

  // ================================================================ danh sách trạm (chọn tay)

  async function renderStations(code) {
    setTabs('stations');
    if (code) return renderStationPorts(code);
    screen.innerHTML = `
      <div class="top plain"><h1>Trạm sạc</h1><p class="muted">Chọn trạm khi không quét được QR.</p></div>
      <div class="body" style="padding-top:0">
        <div class="field"><input id="sq" type="search" placeholder="Tìm theo mã, tên hoặc tỉnh…" aria-label="Tìm trạm"></div>
        <div class="card" style="padding:4px 16px"><div class="list" id="slist"><div class="skeleton" style="margin:12px 0"></div></div></div>
      </div>`;
    let timer;
    const load = async () => {
      const q = $('#sq')?.value || '';
      const res = await api('/api/stations?q=' + encodeURIComponent(q));
      const list = $('#slist');
      if (!list) return;
      list.innerHTML = res.data.length ? res.data.map((s) => `
        <a class="list-item" href="#/stations/${encodeURIComponent(s.code)}">
          <span class="ic">${s.status === 'maintenance' ? '🛠' : '⚡'}</span>
          <div class="main"><div class="title">${esc(s.name)}</div><div class="muted small">${esc(s.code)} · ${esc(s.province)} · ${num(s.power_kw, 0)} kW</div></div>
          <div class="end small" style="color:${s.free_ports ? 'var(--ok)' : 'var(--muted)'}">${s.status === 'maintenance' ? 'Bảo trì' : s.free_ports + '/' + s.total_ports + ' trống'}</div>
        </a>`).join('') : '<p class="muted small">Không tìm thấy trạm.</p>';
    };
    $('#sq').addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(load, 250); });
    await load();
  }

  async function renderStationPorts(code) {
    const res = await api('/api/stations?q=' + encodeURIComponent(code));
    const st = res.data.find((s) => s.code === code);
    if (!st) throw new Error('Không tìm thấy trạm ' + code);
    const infos = await Promise.all(Array.from({ length: st.total_ports }, (_, i) => api(`/api/connectors/${encodeURIComponent(code)}/${i + 1}`)));
    screen.innerHTML = `
      <div class="top"><button class="back" onclick="history.back()">‹ Trạm</button>
        <h1>${esc(st.name)}</h1><p>${esc(st.code)} · ${esc(st.province)} · ${num(st.power_kw, 0)} kW</p></div>
      <div class="body">
        <div class="card"><h2>Chọn cổng sạc</h2><div class="list">
        ${infos.map(({ data }) => `
          <a class="list-item" href="#/connector/${encodeURIComponent(code)}/${data.connector.no}">
            <span class="ic">${data.connector.no}</span>
            <div class="main"><div class="title">Cổng ${data.connector.no}</div><div class="muted small">${esc(data.qr)}</div></div>
            <span class="status-badge st-${data.connector.external ? 'External' : data.connector.status}">${esc(data.connector.label)}</span>
          </a>`).join('')}
        </div></div>
      </div>`;
  }

  // ================================================================ liên kết trụ

  async function renderConnector(code, no) {
    setTabs('scan', false);
    const idemKey = uuid(); // giữ nguyên trong lần mở trang này: bấm 2 lần vẫn 1 phiên
    screen.innerHTML = `
      <div class="top"><button class="back" onclick="history.back()">‹ Quay lại</button>
        <h1>Liên kết trụ sạc</h1><p>WTC:${esc(code)}:${no}</p></div>
      <div class="body">
        <div class="card">
          <div class="link-anim">
            <div class="node on"><div class="ic">📱</div>App</div>
            <div class="wire" id="w1"></div>
            <div class="node" id="n2"><div class="ic">🖥️</div>Core</div>
            <div class="wire" id="w2"></div>
            <div class="node" id="n3"><div class="ic">🔌</div>Trụ ${esc(code)}</div>
          </div>
          <p class="muted small" id="linkText" style="text-align:center;margin:6px 0 0">Đang kết nối tới trụ…</p>
        </div>
        <div id="cbody"><div class="skeleton"></div></div>
      </div>`;

    $('#w1').classList.add('on');
    let info;
    try {
      info = (await api(`/api/connectors/${encodeURIComponent(code)}/${no}`)).data;
    } catch (e) {
      $('#linkText').textContent = 'Không liên kết được';
      $('#cbody').innerHTML = `<div class="error-box">${esc(e.message)}</div><a class="btn ghost" href="#/scan" style="margin-top:12px">Quét lại</a>`;
      return;
    }
    $('#n2').classList.add('on');
    await new Promise((r) => setTimeout(r, 350));
    $('#w2').classList.add('on');
    $('#n3').classList.add('on');
    $('#linkText').textContent = 'Đã liên kết với trụ · trụ đã phản hồi trạng thái';
    buzz(25);

    if (info.active_session_id) {
      const own = info.connector.session_id === info.active_session_id;
      if (own) return go(`#/session/${info.active_session_id}`);
    }

    const c = info.connector;
    const st = info.station;
    const portOk = ['Available', 'Preparing'].includes(c.status) && !c.external;
    const noOther = !info.active_session_id;
    const hasKwh = info.remaining_kwh !== null && info.remaining_kwh > 0;
    const maxMinutes = hasKwh ? Math.round(info.remaining_kwh / st.power_kw * 60) : 0;

    $('#cbody').innerHTML = `
      <div class="card">
        <div class="row" style="align-items:start">
          <div><h2 style="margin:0">${esc(st.name)}</h2><div class="muted small">${esc(st.province)} · ${esc(st.region)}</div></div>
          <span class="status-badge st-${c.external ? 'External' : c.status}">${esc(c.label)}</span>
        </div>
        <div class="kv" style="margin-top:12px">
          <div><span>Cổng</span><b>${c.no}</b></div>
          <div><span>Công suất</span><b>${num(st.power_kw, 0)} kW</b></div>
          <div><span>kWh của bạn</span><b>${num(info.remaining_kwh)}</b></div>
          <div><span>Sạc tối đa ~</span><b>${hasKwh ? minutesText(maxMinutes) : '—'}</b></div>
        </div>
      </div>

      <div class="card">
        <h2>Kiểm tra trước khi sạc</h2>
        <ul class="checks">
          <li><span class="${portOk ? 'yes' : 'no'}">${portOk ? '✓' : '✕'}</span>Cổng sạc sẵn sàng</li>
          <li><span class="${noOther ? 'yes' : 'no'}">${noOther ? '✓' : '✕'}</span>Bạn không có phiên sạc khác</li>
          <li><span class="${hasKwh ? 'yes' : 'no'}">${hasKwh ? '✓' : '✕'}</span>Gói còn kWh</li>
        </ul>
      </div>

      ${info.can_start
        ? `<div class="info-box">🔌 Cắm súng sạc vào xe rồi bấm <b>Bắt đầu sạc</b>. Phiên tự dừng khi hết kWh trong gói hoặc xe đầy pin.</div>`
        : `<div class="error-box">${esc(info.reason || 'Chưa thể bắt đầu sạc.')}</div>`}
      <div id="startErr"></div>
      <button class="btn accent" id="startBtn" ${info.can_start ? '' : 'disabled'}>⚡ Bắt đầu sạc</button>
      ${!hasKwh ? `<a class="btn ghost" href="${esc(store.me?.web_url || '#')}" target="_blank" rel="noopener">Mua gói trên web</a>` : ''}
      ${info.active_session_id && !info.can_start ? `<a class="btn ghost" href="#/session/${info.active_session_id}">Xem phiên đang chạy</a>` : ''}`;

    $('#startBtn').addEventListener('click', async () => {
      const btn = $('#startBtn');
      btn.disabled = true;
      btn.textContent = 'Đang gửi lệnh tới trụ…';
      try {
        const res = await api('/api/sessions', { method: 'POST', body: { station_code: code, connector: no, idempotency_key: idemKey } });
        buzz([40, 60, 40]);
        go(`#/session/${res.data.id}`);
      } catch (e) {
        if (e.body && e.body.session_id) return go(`#/session/${e.body.session_id}`);
        $('#startErr').innerHTML = `<div class="error-box">${esc(e.message)}</div>`;
        btn.disabled = false;
        btn.textContent = '⚡ Bắt đầu sạc';
      }
    });
  }

  // ================================================================ phiên sạc

  async function renderSession(id) {
    setTabs(null, false);
    let lastStatus = null;

    const draw = async () => {
      const s = (await api(`/api/sessions/${id}`)).data;
      if (lastStatus && lastStatus !== s.status && ['completed', 'failed'].includes(s.status)) buzz([80, 60, 80]);
      lastStatus = s.status;
      if (s.status === 'pending') drawPending(s);
      else if (s.status === 'charging') drawCharging(s);
      else drawDone(s);
      return s;
    };

    const s = await draw();
    if (s.status !== 'completed' || s.sync !== 'synced') {
      every(1000, async () => {
        try {
          const cur = await draw();
          if (cur.status === 'failed' || (cur.status === 'completed' && cur.sync === 'synced')) cleanup && cleanup();
        } catch (e) { /* lần sau thử lại */ }
      });
    }
  }

  function drawPending(s) {
    const left = Math.max(0, s.plug_deadline - Date.now() / 1000);
    const html = `
      <div class="charging-top">
        <button class="back" onclick="location.hash='#/home'">‹ Trang chủ</button>
        <div class="waiting"></div>
        <h1 style="margin:0;font-size:20px">Đang chờ trụ nhận súng sạc</h1>
        <p style="opacity:.85;margin:6px 0 0">${esc(s.station_name)} · cổng ${s.connector}</p>
      </div>
      <div class="body">
        <div class="info-box">Lệnh bắt đầu đã gửi tới trụ. Hãy cắm súng sạc vào xe. Nếu sau <b>${clock(left)}</b> trụ chưa nhận súng, phiên sẽ hủy và <b>không trừ kWh</b>.</div>
        <button class="btn ghost" id="cancelBtn">Hủy</button>
      </div>`;
    if (screen.dataset.view !== 'pending') {
      screen.dataset.view = 'pending';
      screen.innerHTML = html;
      $('#cancelBtn').addEventListener('click', () => stopSession(s.id, true));
    } else {
      $('.info-box b').textContent = clock(left);
    }
  }

  const R = 96, C = 2 * Math.PI * R;

  function drawCharging(s) {
    const usedPct = s.limit_kwh ? Math.min(100, s.kwh / s.limit_kwh * 100) : 0;
    if (screen.dataset.view !== 'charging') {
      screen.dataset.view = 'charging';
      screen.innerHTML = `
        <div class="charging-top">
          <div class="row"><button class="back" onclick="location.hash='#/home'" style="margin:0">‹ Trang chủ</button>
          <span class="tag charging"><span class="bolt">⚡</span> Đang sạc</span></div>
          <div class="ring">
            <svg width="220" height="220" viewBox="0 0 220 220" aria-hidden="true">
              <defs><linearGradient id="grad" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#22c55e"/><stop offset="1" stop-color="#ff8b26"/></linearGradient></defs>
              <circle class="track" cx="110" cy="110" r="${R}" fill="none" stroke-width="14"/>
              <circle class="prog" id="ringProg" cx="110" cy="110" r="${R}" fill="none" stroke-width="14" stroke-dasharray="${C}" stroke-dashoffset="${C}"/>
            </svg>
            <div class="center"><div class="big" id="vKwh">0</div><div class="unit">kWh đã sạc</div><div class="soc" id="vSoc">Pin xe 0%</div></div>
          </div>
          <div style="opacity:.9">${esc(s.station_name)} · cổng ${s.connector}</div>
        </div>
        <div class="body">
          <div class="kv">
            <div><span>Công suất</span><b id="vPow">—</b></div>
            <div><span>Thời gian sạc</span><b id="vTime">—</b></div>
            <div><span>Còn lại trong gói</span><b id="vLeft">—</b></div>
            <div><span>Giá trị tạm tính</span><b id="vVal">—</b></div>
          </div>
          <div class="card">
            <div class="row small"><span>Đã dùng của gói</span><span id="vPct">0%</span></div>
            <div class="meter" style="margin-top:8px"><i id="vBar" style="width:0%"></i></div>
            <p class="muted small" style="margin:8px 0 0">Thời gian được mô phỏng nhanh hơn thực tế (đã chạy <span id="vReal">00:00</span>). Phiên tự dừng khi chạm hết kWh hoặc xe đầy pin.</p>
          </div>
          <button class="btn danger" id="stopBtn">■ Dừng sạc</button>
          <p class="muted small" style="text-align:center;margin:0">Mã phiên ${esc(s.code)}</p>
        </div>`;
      $('#stopBtn').addEventListener('click', () => stopSession(s.id, false));
    }
    $('#ringProg').style.strokeDashoffset = String(C * (1 - s.soc / 100));
    $('#vKwh').textContent = num(s.kwh, 2);
    $('#vSoc').textContent = `Pin xe ${num(s.soc, 0)}%`;
    $('#vPow').textContent = `${num(s.power_kw, 1)} kW`;
    $('#vTime').textContent = minutesText(s.simulated_minutes);
    $('#vLeft').textContent = `${num(s.remaining_kwh, 2)} kWh`;
    $('#vVal').textContent = vnd(s.value_vnd);
    $('#vPct').textContent = `${num(usedPct, 0)}%`;
    $('#vBar').style.width = usedPct + '%';
    $('#vReal').textContent = clock(s.elapsed_seconds);
  }

  async function stopSession(id, isCancel) {
    if (!confirm(isCancel ? 'Hủy phiên sạc này?' : 'Dừng sạc ngay bây giờ?')) return;
    const btn = $('#stopBtn') || $('#cancelBtn');
    if (btn) { btn.disabled = true; btn.textContent = 'Đang gửi lệnh dừng…'; }
    try {
      await api(`/api/sessions/${id}/stop`, { method: 'POST' });
      screen.dataset.view = '';
    } catch (e) {
      toast(e.message, true);
      if (btn) { btn.disabled = false; btn.textContent = isCancel ? 'Hủy' : '■ Dừng sạc'; }
    }
  }

  function drawDone(s) {
    const key = 'done-' + s.status + '-' + s.sync;
    if (screen.dataset.view === key) return;
    screen.dataset.view = key;
    const ok = s.status === 'completed';
    const synced = s.sync === 'synced';
    const real = s.started_at && s.ended_at ? clock(s.ended_at - s.started_at) : '—';

    screen.innerHTML = `
      <div class="top plain"><button class="back" onclick="location.hash='#/home'">‹ Trang chủ</button></div>
      <div class="body" style="padding-top:0">
        <div class="card receipt">
          <div class="done ${ok ? '' : 'fail'}">${ok ? '✓' : '✕'}</div>
          <h1 style="margin:0;font-size:21px">${ok ? 'Sạc xong' : 'Phiên sạc không thành công'}</h1>
          <p class="muted" style="margin:6px 0 14px">${esc(s.stop_reason_label || s.status_label)}</p>
          ${ok ? `
          <div class="lines">
            <div class="row"><span>Trạm</span><b>${esc(s.station_name)} · cổng ${s.connector}</b></div>
            <div class="row"><span>Điện đã sạc</span><b>${num(s.kwh, 3)} kWh</b></div>
            <div class="row"><span>Pin xe</span><b>${num(s.soc_start, 0)}% → ${num(s.soc, 0)}%</b></div>
            <div class="row"><span>Thời gian sạc</span><b>${minutesText(s.simulated_minutes)} <span class="muted small">(${real} thực tế)</span></b></div>
            <div class="row"><span>Trừ vào gói</span><b>${synced ? '−' + num(s.deducted_kwh, 3) + ' kWh' : '<span class="tag pending">đang đồng bộ…</span>'}</b></div>
            ${synced && s.excess_kwh > 0 ? `<div class="row"><span>Vượt gói</span><b style="color:var(--bad)">${num(s.excess_kwh, 3)} kWh</b></div>` : ''}
            <div class="row"><span>kWh còn lại</span><b>${num(s.remaining_kwh, 3)} kWh</b></div>
            <div class="row total"><span>Giá trị đã trừ</span><b>${synced ? '−' + vnd(s.value_vnd) : '…'}</b></div>
          </div>
          <p class="muted small" style="margin:10px 0 0">Quy đổi theo giá gói để bạn dễ hình dung; thanh toán thực tế đã nằm trong gói kWh bạn mua.</p>
          ${s.sync === 'pending' && s.sync_error ? `<div class="info-box" style="margin-top:10px">Core sẽ tự gửi lại: ${esc(s.sync_error)}</div>` : ''}`
          : `<div class="info-box">Không trừ kWh cho phiên này.</div>`}
        </div>
        <p class="muted small" style="text-align:center;margin:0">Mã phiên ${esc(s.code)}</p>
        <a class="btn" href="#/home">Về trang chủ</a>
        <a class="btn ghost" href="#/history">Lịch sử sạc</a>
      </div>`;
  }

  // ================================================================ lịch sử + tài khoản

  async function renderHistory() {
    setTabs('history');
    const res = await api('/api/my/sessions');
    const total = res.data.filter((s) => s.sync === 'synced').reduce((a, s) => a + s.deducted_kwh, 0);
    screen.innerHTML = `
      <div class="top plain"><h1>Lịch sử sạc</h1><p class="muted">${res.data.length} phiên · đã trừ ${num(total, 2)} kWh</p></div>
      <div class="body" style="padding-top:0">
        <div class="card" style="padding:4px 16px"><div class="list">
          ${res.data.length ? res.data.map(sessionItem).join('') : '<p class="muted small">Chưa có phiên sạc nào. Quét QR trên trụ để bắt đầu.</p>'}
        </div></div>
      </div>`;
  }

  async function renderAccount() {
    setTabs('account');
    const me = await loadMe();
    const u = me.user;
    screen.innerHTML = `
      <div class="top">
        <div class="avatar" style="width:64px;height:64px;font-size:26px;margin-bottom:10px">${esc(u.name.split(' ').slice(-1)[0][0])}</div>
        <h1>${esc(u.name)}</h1><p>${esc(u.email)}</p>
      </div>
      <div class="body">
        <div class="card lines">
          <div class="row"><span>Vai trò</span><b>${u.role === 'admin' ? 'Quản trị viên' : 'Khách hàng'}</b></div>
          <div class="row"><span>Pin xe (giả định)</span><b>${num(u.battery_kwh, 0)} kWh</b></div>
          <div class="row"><span>kWh còn lại</span><b>${num(me.remaining_kwh)} kWh</b></div>
          <div class="row"><span>Nguồn dữ liệu</span><b>${me.mode === 'laravel' ? 'Dùng chung CSDL web' : 'Core (standalone)'}</b></div>
        </div>
        <a class="btn ghost" href="${esc(me.web_url)}" target="_blank" rel="noopener">Mở website WT Charge</a>
        <button class="btn danger" id="logout">Đăng xuất</button>
        <p class="muted small" style="text-align:center">WT Charge App · bản mô phỏng phục vụ nghiên cứu</p>
      </div>`;
    $('#logout').addEventListener('click', async () => {
      try { await api('/api/auth/logout', { method: 'POST' }); } catch (e) { /* vẫn đăng xuất */ }
      store.token = null;
      store.me = null;
      go('#/login');
    });
  }

  // ================================================================ khởi động

  window.addEventListener('hashchange', () => { screen.dataset.view = ''; route(); });
  route();

  if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1')) {
    navigator.serviceWorker.register('sw.js').catch(() => { /* không bắt buộc */ });
  }
})();
