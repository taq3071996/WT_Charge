import { $, api, busy, buzz, clock, dateText, empty, errorBox, esc, header, icon, minutesText, num, refresh, replace, shortName, skeleton, toast, uuid, vnd } from './lib.js';

const FINAL = ['completed', 'failed'];
export const portClass = (c) => `st-${c.external ? 'External' : c.status}`;

// ---------------------------------------------------------------- liên kết trụ

export async function connector(ctx, code, no) {
  const key = uuid(); // giữ nguyên trong lần mở này: bấm hai lần vẫn một phiên
  ctx.render(header('Liên kết trụ sạc', { back: '#/scan', sub: `${esc(code)} · cổng ${esc(no)}`, plain: false }) + skeleton(2));
  const { data: info, vehicles } = await api(`/api/app/connectors/${encodeURIComponent(code)}/${encodeURIComponent(no)}`);
  if (info.active_session_id && info.connector.session_id === info.active_session_id) return replace(`#/session/${info.active_session_id}`);

  const c = info.connector;
  const st = info.station;
  const portOk = ['Available', 'Preparing'].includes(c.status) && !c.external;
  const noOther = !info.active_session_id;
  const hasKwh = info.remaining_kwh > 0;
  const check = (ok, text) => `<li><span class="${ok ? 'yes' : 'no'}">${ok ? '✓' : '✕'}</span>${text}</li>`;

  ctx.render(`${header('Liên kết trụ sạc', { back: '#/scan', sub: `${esc(code)} · cổng ${esc(no)}`, plain: false })}
    <div class="body">
      <div class="card">
        <div class="row start"><div><h2>${esc(st.name)}</h2><div class="muted small">${esc(st.province)}</div></div>
          <span class="status-badge ${portClass(c)}">${esc(c.label)}</span></div>
        <div class="kv">
          <div><span>Công suất</span><b>${num(st.power_kw, 0)} kW</b></div>
          <div><span>kWh của bạn</span><b>${num(info.remaining_kwh)}</b></div>
        </div>
      </div>
      <div class="card">
        <h2>Kiểm tra trước khi sạc</h2>
        <ul class="checks">${check(portOk, 'Cổng sạc sẵn sàng')}${check(noOther, 'Bạn không có phiên sạc khác')}${check(hasKwh, 'Gói còn kWh')}</ul>
      </div>
      ${vehicles.length ? `<div class="field"><label for="veh">Xe đang sạc</label><select id="veh">
        ${vehicles.map((v) => `<option value="${v.id}">${esc(v.name)} · pin ${num(v.battery_kwh, 1)} kWh</option>`).join('')}</select></div>` : ''}
      ${info.can_start
        ? '<div class="info-box">Cắm súng sạc vào xe rồi bấm <b>Bắt đầu sạc</b>. Phiên tự dừng khi hết kWh trong gói hoặc xe đầy pin.</div>'
        : errorBox(hasKwh ? info.reason || 'Chưa thể bắt đầu sạc.' : 'Bạn chưa còn kWh. Hãy mua gói để sạc.')}
      <div id="startErr"></div>
      ${hasKwh ? `<button class="btn accent" id="startBtn" ${info.can_start ? '' : 'disabled'}>${icon('bolt', 20)} Bắt đầu sạc</button>` : '<a class="btn accent" href="#/packages">Mua gói sạc</a>'}
      ${info.active_session_id ? `<a class="btn ghost" href="#/session/${info.active_session_id}">Xem phiên đang chạy</a>` : ''}
    </div>`);

  $('#startBtn')?.addEventListener('click', (e) => busy(e.currentTarget, 'Đang gửi lệnh tới trụ…', async () => {
    try {
      const res = await api('/api/app/sessions', { method: 'POST', body: {
        station_code: code, connector: Number(no), idempotency_key: key, vehicle_id: Number($('#veh')?.value) || null } });
      buzz([40, 60, 40]);
      replace(`#/session/${res.data.id}`);
    } catch (err) {
      if (err.body?.session_id) return replace(`#/session/${err.body.session_id}`);
      if (ctx.alive()) $('#startErr').innerHTML = errorBox(err.message);
    }
  }));
}

// ---------------------------------------------------------------- phiên đang chạy

const R = 96;
const C = 2 * Math.PI * R;

export async function session(ctx, id) {
  let view = null; // màn hình đang vẽ, để mỗi lần hỏi chỉ cập nhật con số
  let last = null;
  ctx.render(skeleton());

  const update = async () => {
    const s = (await api(`/api/app/sessions/${Number(id)}`)).data;
    if (!ctx.alive()) return s;
    if (last && last !== s.status && FINAL.includes(s.status)) buzz([80, 60, 80]);
    if (last !== s.status) refresh().catch(() => {});
    last = s.status;
    const next = FINAL.includes(s.status) ? `${s.status}-${s.sync}` : s.status;
    const fresh = view !== next;
    view = next;
    if (s.status === 'pending') pending(ctx, s, fresh, update);
    else if (s.status === 'charging') charging(ctx, s, fresh, update);
    else if (fresh) receipt(ctx, s);
    return s;
  };

  const finished = (s) => s.status === 'failed' || (s.status === 'completed' && s.sync === 'synced');
  const first = await update();
  if (finished(first)) return;
  let asking = false;
  const timer = setInterval(async () => {
    if (asking || document.hidden) return;
    asking = true;
    try {
      const s = await update();
      $('#stale')?.remove();
      if (finished(s)) { clearInterval(timer); refresh().catch(() => {}); }
    } catch (e) {
      if (ctx.alive() && !$('#stale')) $('.body')?.insertAdjacentHTML('afterbegin', `<div class="error-box" id="stale">${esc(e.message)} Xe vẫn tiếp tục sạc.</div>`);
    } finally { asking = false; }
  }, 2000);
  ctx.onLeave(() => clearInterval(timer));
}

function stopButton(id, sel, question, update) {
  $(sel).addEventListener('click', (e) => {
    const btn = e.currentTarget;
    if (!confirm(question)) return;
    busy(btn, 'Đang gửi lệnh dừng…', async () => {
      try {
        await api(`/api/app/sessions/${id}/stop`, { method: 'POST' });
        await update();
      } catch (err) { toast(err.message, true); }
    });
  });
}

function pending(ctx, s, fresh, update) {
  const left = clock(s.plug_deadline - Date.now() / 1000);
  if (!fresh) { $('#left').textContent = left; return; }
  ctx.render(`
    <div class="charging-top">
      <a class="back" href="#/home">‹ Trang chủ</a>
      <div class="waiting"></div>
      <h1>Đang chờ trụ nhận súng sạc</h1>
      <p>${esc(s.station_name)} · cổng ${s.connector}</p>
    </div>
    <div class="body">
      <div class="info-box">Hãy cắm súng sạc vào xe. Nếu sau <b id="left">${left}</b> trụ chưa nhận súng, phiên sẽ hủy và <b>không trừ kWh</b>.</div>
      <button class="btn ghost" id="stopBtn">Hủy</button>
    </div>`);
  stopButton(s.id, '#stopBtn', 'Hủy phiên sạc này?', update);
}

function charging(ctx, s, fresh, update) {
  if (fresh) {
    ctx.render(`
      <div class="charging-top">
        <div class="row"><a class="back" href="#/home">‹ Trang chủ</a><span class="tag charging">Đang sạc</span></div>
        <div class="ring">
          <svg width="220" height="220" viewBox="0 0 220 220" aria-hidden="true">
            <defs><linearGradient id="grad" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#22c55e"/><stop offset="1" stop-color="#ff8b26"/></linearGradient></defs>
            <circle class="track" cx="110" cy="110" r="${R}" fill="none" stroke-width="14"/>
            <circle class="prog" id="ringProg" cx="110" cy="110" r="${R}" fill="none" stroke-width="14" stroke-dasharray="${C}" stroke-dashoffset="${C}"/>
          </svg>
          <div class="center"><div class="big" id="vKwh"></div><div class="unit">kWh đã sạc</div><div class="soc" id="vSoc"></div></div>
        </div>
        <div>${esc(s.station_name)} · cổng ${s.connector}</div>
      </div>
      <div class="body">
        <div class="kv">
          <div><span>Công suất</span><b id="vPow"></b></div>
          <div><span>Thời gian sạc</span><b id="vTime"></b></div>
          <div><span>Còn lại trong gói</span><b id="vLeft"></b></div>
          <div><span>Giá trị tạm tính</span><b id="vVal"></b></div>
        </div>
        <div class="card">
          <div class="row small"><span>Đã dùng của gói</span><span id="vPct"></span></div>
          <div class="meter"><i id="vBar"></i></div>
          <p class="muted small">Đây là trụ mô phỏng, thời gian chạy nhanh hơn thực tế.</p>
        </div>
        <button class="btn danger" id="stopBtn">Dừng sạc</button>
        <p class="muted small center">Mã phiên ${esc(s.code)}</p>
      </div>`);
    stopButton(s.id, '#stopBtn', 'Dừng sạc ngay bây giờ?', update);
  }
  const used = s.limit_kwh ? Math.min(100, s.kwh / s.limit_kwh * 100) : 0;
  $('#ringProg').style.strokeDashoffset = String(C * (1 - s.soc / 100));
  $('#vKwh').textContent = num(s.kwh);
  $('#vSoc').textContent = `Pin xe ${num(s.soc, 0)}%`;
  $('#vPow').textContent = `${num(s.power_kw, 1)} kW`;
  $('#vTime').textContent = minutesText(s.simulated_minutes);
  $('#vLeft').textContent = `${num(s.remaining_kwh)} kWh`;
  $('#vVal').textContent = vnd(s.value_vnd);
  $('#vPct').textContent = `${num(used, 0)}%`;
  $('#vBar').style.width = used + '%';
}

const line = (label, value) => `<div class="row"><span>${label}</span><b>${value}</b></div>`;

function receipt(ctx, s) {
  const ok = s.status === 'completed';
  const synced = s.sync === 'synced';
  ctx.render(`
    <div class="top plain"><a class="back" href="#/home">‹ Trang chủ</a></div>
    <div class="body flush">
      <div class="card receipt">
        <div class="done ${ok ? '' : 'fail'}">${ok ? '✓' : '✕'}</div>
        <h1>${ok ? 'Sạc xong' : 'Phiên sạc không thành công'}</h1>
        <p class="muted">${esc(s.stop_reason_label || s.status_label)}</p>
        ${ok ? `<div class="lines">
          ${line('Trạm', `${esc(s.station_name)} · cổng ${s.connector}`)}
          ${line('Điện đã sạc', `${num(s.kwh, 3)} kWh`)}
          ${line('Pin xe', `${num(s.soc_start, 0)}% → ${num(s.soc, 0)}%`)}
          ${line('Thời gian sạc', minutesText(s.simulated_minutes))}
          ${line('Trừ vào gói', synced ? `−${num(s.deducted_kwh, 3)} kWh` : '<span class="tag pending">đang đồng bộ…</span>')}
          ${synced && s.excess_kwh > 0 ? line('Vượt gói', `${num(s.excess_kwh, 3)} kWh`) : ''}
          ${line('kWh còn lại', `${num(s.remaining_kwh, 3)} kWh`)}
          ${line('Giá trị quy đổi', synced ? vnd(s.value_vnd) : '…')}
        </div>` : '<div class="info-box">Không trừ kWh cho phiên này.</div>'}
      </div>
      <p class="muted small center">Mã phiên ${esc(s.code)}</p>
      <a class="btn" href="#/home">Về trang chủ</a>
      <a class="btn ghost" href="#/history">Lịch sử sạc</a>
    </div>`);
}

// ---------------------------------------------------------------- lịch sử (CSDL chung với web)

export const historyRow = (s) => `<a class="list-item" href="#/history/${s.id}">
  <span class="ic">${icon('bolt', 20)}</span>
  <div class="main"><div class="title wrap">${esc(shortName(s.station?.name || s.station_code))}</div><div class="muted small">${dateText(s.ended_at)}</div></div>
  <div class="end">−${num(s.kwh_deducted)} kWh</div></a>`;

export async function history(ctx, id) {
  if (id) return historyDetail(ctx, id);
  ctx.render(header('Lịch sử sạc', { back: '#/account' }) + skeleton());
  let page = await api('/api/app/charging-history');
  ctx.render(`${header('Lịch sử sạc', { back: '#/account', sub: `${page.total} phiên, tính cả phiên trên web` })}
    <div class="body flush">${page.total ? `<div class="card listcard"><div class="list" id="rows">${page.data.map(historyRow).join('')}</div></div>
      <button class="btn ghost" id="more" ${page.next_page_url ? '' : 'hidden'}>Xem thêm</button>`
      : empty('bolt', 'Bạn chưa có phiên sạc nào.', '<a class="btn accent" href="#/scan">Quét QR để sạc</a>')}</div>`);
  $('#more')?.addEventListener('click', (e) => busy(e.currentTarget, 'Đang tải…', async () => {
    try {
      page = await api(`/api/app/charging-history?page=${page.current_page + 1}`);
      if (!ctx.alive()) return;
      $('#rows').insertAdjacentHTML('beforeend', page.data.map(historyRow).join(''));
      $('#more').hidden = !page.next_page_url;
    } catch (err) { toast(err.message, true); }
  }));
}

async function historyDetail(ctx, id) {
  ctx.render(skeleton());
  const { data: s } = await api(`/api/app/charging-history/${Number(id)}`);
  ctx.render(`${header('Chi tiết phiên sạc', { back: '#/history' })}
    <div class="body flush"><div class="card lines">
      ${line('Trạm', esc(s.station?.name || s.station_code))}
      ${line('Bắt đầu', dateText(s.started_at))}
      ${line('Kết thúc', dateText(s.ended_at))}
      ${line('Điện đã sạc', `${num(s.kwh, 3)} kWh`)}
      ${line('Trừ vào gói', `−${num(s.kwh_deducted, 3)} kWh`)}
      ${s.kwh_excess > 0 ? line('Vượt gói', `${num(s.kwh_excess, 3)} kWh`) : ''}
      ${line('kWh còn lại sau phiên', `${num(s.remaining_after, 3)} kWh`)}
      ${line('Mã phiên', esc(s.session_code))}
    </div></div>`);
}
