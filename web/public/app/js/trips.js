import { $, $$, api, baseMap, busy, dateText, empty, errorBox, esc, go, header, icon, loadLeaflet, locate, minutesText, num, requireLogin, showErrors, skeleton, state, toast, vnd } from './lib.js';

const draft = { start: { name: '' }, destination: { name: '' }, vehicle: '', battery: 80 };
let result = null; // kết quả vừa tính, để mở lại khi quay về từ màn hình khác

const placeField = (name, label) => `<div class="field place"><label for="f-${name}">${label}</label>
  <input id="f-${name}" name="${name}" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="list-${name}" placeholder="Thành phố hoặc địa chỉ" value="${esc(draft[name].name)}">
  <div class="suggest" id="list-${name}" role="listbox" hidden></div></div>`;

export async function trips(ctx) {
  ctx.render(header('Lập lịch trình', { back: '#/home' }) + skeleton());
  const { vehicles, cities } = await api('/api/app/trip-options');
  if (!vehicles.some((v) => v.code === draft.vehicle)) draft.vehicle = vehicles[0]?.code || '';
  const mine = vehicles.filter((v) => v.mine);
  const options = (list) => list.map((v) => `<option value="${esc(v.code)}" ${v.code === draft.vehicle ? 'selected' : ''}>${esc(v.name)} · ${num(v.battery_kwh, 1)} kWh</option>`).join('');

  ctx.render(`${header('Lập lịch trình', { back: '#/home', sub: 'Tính điểm dừng sạc cho chuyến đi của bạn.', right: state.user ? '<a class="link" href="#/saved-trips">Đã lưu</a>' : '' })}
    <div class="body flush"><form class="card stack" novalidate><div class="form-error"></div>
      ${placeField('start', 'Điểm xuất phát')}
      <button type="button" class="link left" id="here">${icon('gps', 16)} Dùng vị trí hiện tại</button>
      ${placeField('destination', 'Điểm đến')}
      <div class="field"><label for="f-vehicle">Xe</label><select id="f-vehicle" name="vehicle">
        ${mine.length ? `<optgroup label="Xe của tôi">${options(mine)}</optgroup>` : ''}<optgroup label="Mẫu xe có sẵn">${options(vehicles.filter((v) => !v.mine))}</optgroup></select></div>
      <div class="field"><label for="f-battery">Pin hiện tại: <b id="pct">${draft.battery}%</b></label><input id="f-battery" name="battery" type="range" min="0" max="100" value="${draft.battery}"></div>
      <button class="btn accent" type="submit">Tính lịch trình</button></form></div>`);

  const form = $('form');
  const plain = (s) => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/gi, 'd').toLowerCase();

  for (const name of ['start', 'destination']) {
    const input = form.elements[name];
    const list = $(`#list-${name}`);
    let timer;
    let turn = 0;
    const close = () => { list.hidden = true; input.setAttribute('aria-expanded', 'false'); };
    const show = (places, note = '') => {
      list.innerHTML = places.map((p, i) => `<button type="button" role="option" data-i="${i}"><b>${esc(p.name)}</b>${p.detail ? `<span>${esc(p.detail)}</span>` : ''}</button>`).join('') + (note ? `<p>${note}</p>` : '');
      list.hidden = !list.innerHTML;
      input.setAttribute('aria-expanded', String(!list.hidden));
      $$('button', list).forEach((b) => b.addEventListener('pointerdown', (e) => {
        e.preventDefault();
        turn++;
        draft[name] = places[b.dataset.i];
        input.value = draft[name].name;
        close();
      }));
    };
    input.addEventListener('input', () => {
      const q = input.value.trim();
      draft[name] = { name: q }; // gõ lại thì bỏ tọa độ cũ
      clearTimeout(timer);
      const mineTurn = ++turn;
      const known = q ? cities.filter((c) => plain(c).includes(plain(q))).slice(0, 4).map((c) => ({ name: c })) : [];
      show(known);
      if (q.length < 3) return;
      timer = setTimeout(async () => {
        try {
          const found = await api('/trip-planner/places?q=' + encodeURIComponent(q));
          if (ctx.alive() && mineTurn === turn) show([...known, ...found], known.length + found.length ? '' : 'Không tìm thấy địa chỉ.');
        } catch { if (ctx.alive() && mineTurn === turn) show(known, 'Chưa tìm được địa chỉ chi tiết. Bạn có thể chọn tên thành phố.'); }
      }, 350);
    });
    input.addEventListener('blur', () => setTimeout(close, 150));
  }

  $('#here').addEventListener('click', (e) => busy(e.currentTarget, 'Đang lấy vị trí…', async () => {
    try {
      const p = await locate();
      draft.start = { name: 'Vị trí hiện tại', ...p };
      if (ctx.alive()) form.elements.start.value = draft.start.name;
    } catch (err) { toast(err.message, true); }
  }));
  form.elements.vehicle.addEventListener('change', (e) => { draft.vehicle = e.target.value; });
  form.elements.battery.addEventListener('input', (e) => { draft.battery = Number(e.target.value); $('#pct').textContent = draft.battery + '%'; });
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    busy($('[type=submit]', form), 'Đang tính…', async () => {
      try {
        result = await api('/api/app/trips/plan', { method: 'POST', body: {
          start: draft.start.name, start_lat: draft.start.lat, start_lng: draft.start.lng,
          destination: draft.destination.name, destination_lat: draft.destination.lat, destination_lng: draft.destination.lng,
          vehicle: draft.vehicle, battery: draft.battery } });
        if (ctx.alive()) go('#/trip-result');
      } catch (err) { if (ctx.alive()) showErrors(form, err); }
    });
  });
}

export async function tripResult(ctx) {
  if (!result) return go('#/trips');
  await drawTrip(ctx, result, '#/trips');
}

export async function savedTrip(ctx, id) {
  ctx.render(skeleton());
  await drawTrip(ctx, await api(`/api/app/trips/${Number(id)}`), '#/saved-trips');
}

async function drawTrip(ctx, r, back) {
  const t = r.trip;
  const stop = (label, title, sub) => `<li><span>${label}</span><div><b>${title}</b><div class="muted small">${sub}</div></div></li>`;
  ctx.render(`${header(`${t.origin_name} → ${t.destination_name}`, { back, sub: `${t.vehicle_name ? esc(t.vehicle_name) + ' · ' : ''}pin lúc đi ${num(t.start_battery_percent, 0)}%` })}
    <div class="body flush">
      ${t.feasible ? '' : errorBox(t.reason || 'Chưa tìm được lịch trình phù hợp với xe và mức pin này.')}
      ${r.rough_places.length ? `<div class="warn-box">${esc(r.rough_places.join(', '))} nằm xa mạng lưới đường của hệ thống, nên quãng đường chỉ là ước tính.</div>` : ''}
      ${t.feasible ? `<div class="kv boxed">
          <div><span>Quãng đường</span><b>${num(t.total_distance_km, 0)} km</b></div><div><span>Tổng thời gian</span><b>${minutesText(t.driving_minutes + t.charging_minutes)}</b></div>
          <div><span>Điện cần sạc</span><b>${num(t.total_charge_kwh, 1)} kWh</b></div><div><span>Pin khi đến</span><b>${num(t.arrival_battery_percent, 0)}%</b></div></div>
        <div id="map" class="map"></div>
        <div class="card"><h2>${r.stops.length ? `${r.stops.length} điểm dừng sạc` : 'Không cần dừng sạc'}</h2><ol class="route">
          ${stop('A', esc(t.origin_name), 'Xuất phát')}
          ${r.stops.map((s, i) => stop(i + 1, `<a class="link" href="#/station/${encodeURIComponent(s.code)}">${esc(s.name)}</a>`,
            `Km ${num(s.distance_from_start_km, 0)} · pin ${num(s.arrival_battery_percent, 0)}% → ${num(s.departure_battery_percent, 0)}% · sạc ${num(s.charge_kwh, 1)} kWh, ${minutesText(s.charge_minutes)}${s.busy ? '<br><b class="bad">Trạm đang hết cổng trống</b>' : ''}`)).join('')}
          ${stop('B', esc(t.destination_name), 'Điểm đến')}</ol></div>` : ''}
      ${r.package ? `<a class="card cta" href="#/package/${r.package.id}"><span class="qr-ic">${icon('box', 28)}</span><div class="grow"><b>Gói đủ cho chuyến này: ${esc(r.package.name)}</b><div class="muted small">${num(r.package.kwh, 1)} kWh · ${vnd(r.package.price)}</div></div><span class="muted">›</span></a>` : ''}
      ${back === '#/trips' && !r.saved_id ? `<button class="btn" id="save">Lưu chuyến đi</button>` : ''}
      ${r.saved_id ? `<a class="btn ghost" href="#/saved-trips">Đã lưu · xem chuyến đã lưu</a>` : ''}
    </div>`);

  $('#save')?.addEventListener('click', (e) => {
    if (!state.user) { result = null; return requireLogin(); }
    busy(e.currentTarget, 'Đang lưu…', async () => {
      try {
          r.saved_id = (await api('/api/app/trips', {
          method: 'POST',
          body: { result_token: r.result_token }
        })).id;
        toast('Đã lưu chuyến đi.');
        go(`#/trip/${r.saved_id}`);
      } catch (err) { toast(err.message, true); }
    });
  });

  if (!r.route.length || !$('#map')) return;
  try {
    const L = await loadLeaflet();
    if (!ctx.alive()) return;
    const map = baseMap(L, $('#map'));
    const line = L.polyline(r.route.map((p) => [p.lat, p.lng]), { color: '#0123a1', weight: 4 }).addTo(map);
    const pin = (p, label) => L.marker([p.lat, p.lng], { icon: L.divIcon({ className: 'pin', html: String(label), iconSize: [28, 28] }) }).bindPopup(esc(p.name)).addTo(map);
    pin(r.route[0], 'A');
    r.stops.forEach((s, i) => { const p = r.route.find((x) => x.code === s.code); if (p) pin(p, i + 1); });
    pin(r.route.at(-1), 'B');
    map.fitBounds(line.getBounds(), { padding: [28, 28] });
    ctx.onLeave(() => map.remove());
  } catch { $('#map')?.remove(); }
}

export async function savedTrips(ctx) {
  ctx.render(header('Chuyến đã lưu', { back: '#/trips' }) + skeleton());
  const { data } = await api('/api/app/trips');
  ctx.render(`${header('Chuyến đã lưu', { back: '#/trips' })}<div class="body flush">${data.length ? `<div class="card listcard"><div class="list">${data.map((t) => `
    <a class="list-item" href="#/trip/${t.id}"><span class="ic">${icon('route', 20)}</span><div class="main"><div class="title">${esc(t.origin_name)} → ${esc(t.destination_name)}</div>
      <div class="muted small">${dateText(t.created_at, false, 'Asia/Ho_Chi_Minh')} · ${t.feasible ? `${num(t.total_distance_km, 0)} km · ${t.stops_count} điểm sạc` : 'Không khả thi'}</div></div><span class="muted">›</span></a>`).join('')}</div></div>`
    : empty('route', 'Bạn chưa lưu chuyến đi nào.')}<a class="btn" href="#/trips">Lập lịch trình mới</a></div>`);
}
