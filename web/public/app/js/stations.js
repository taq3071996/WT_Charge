import { $, $$, api, baseMap, empty, errorBox, esc, header, icon, loadLeaflet, locate, num, roadKm, shortName, skeleton, toast } from './lib.js';
import { portClass } from './charging.js';

const STATUS = { available: ['Khả dụng', '#16a34a'], busy: ['Đang bận', '#f59e0b'], maintenance: ['Bảo trì', '#dc2626'] };
const plain = (s) => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/gi, 'd').toLowerCase();
const filter = { q: '', province: '', power: '', free: false, view: 'list' }; // giữ bộ lọc khi quay lại
let here = null;

const freeText = (s) => (s.status === 'maintenance' ? 'Bảo trì' : `${s.free_ports}/${s.total_ports} trống`);

export async function stations(ctx, near) {
  ctx.render(header('Trạm sạc') + skeleton());
  const { data } = await api('/api/app/stations');
  const provinces = [...new Set(data.map((s) => s.province))].sort((a, b) => a.localeCompare(b, 'vi'));
  const powers = [...new Set(data.map((s) => s.power_kw))].sort((a, b) => a - b);

  ctx.render(`${header('Trạm sạc', { sub: `${data.length} trạm trên toàn quốc` })}
    <div class="body flush">
      <input class="search" id="q" type="search" placeholder="Tìm theo tên, tỉnh hoặc mã trạm" aria-label="Tìm trạm" value="${esc(filter.q)}">
      <div class="selects">
        <select id="province" aria-label="Tỉnh thành"><option value="">Mọi tỉnh thành</option>${provinces.map((p) => `<option ${p === filter.province ? 'selected' : ''}>${esc(p)}</option>`).join('')}</select>
        <select id="power" aria-label="Công suất"><option value="">Mọi công suất</option>${powers.map((p) => `<option value="${p}" ${String(p) === filter.power ? 'selected' : ''}>Từ ${num(p, 0)} kW</option>`).join('')}</select>
      </div>
      <div class="chips">
        <button class="chip" id="near" aria-pressed="${!!here}">${icon('gps', 16)} Gần tôi</button>
        <button class="chip" id="free" aria-pressed="${filter.free}">Còn cổng trống</button>
        <button class="chip" id="view" aria-pressed="${filter.view === 'map'}">${icon('pin', 16)} Bản đồ</button>
      </div>
      <div id="geo"></div>
      <div id="map" class="map" hidden></div>
      <div id="rows"></div>
    </div>`);

  let map = null;
  let layer = null;

  const draw = async () => {
    let rows = data.filter((s) => (!filter.q || plain(`${s.name} ${s.province} ${s.code}`).includes(plain(filter.q.trim())))
      && (!filter.province || s.province === filter.province)
      && (!filter.power || s.power_kw >= Number(filter.power))
      && (!filter.free || (s.free_ports > 0 && s.status !== 'maintenance')));
    if (here) rows = rows.map((s) => ({ ...s, km: roadKm(here, s) })).sort((a, b) => (a.status === 'maintenance') - (b.status === 'maintenance') || a.km - b.km);

    $('#rows').innerHTML = rows.length ? `<div class="card listcard"><div class="list">${rows.map((s) => `
      <a class="list-item" href="#/station/${encodeURIComponent(s.code)}">
        <span class="ic">${icon(s.status === 'maintenance' ? 'tool' : 'bolt', 20)}</span>
        <div class="main"><div class="title wrap">${esc(shortName(s.name))}</div><div class="muted small">${s.km !== undefined ? `~${num(s.km, 1)} km · ` : ''}${esc(s.province)} · ${num(s.power_kw, 0)} kW</div></div>
        <div class="end small ${s.free_ports && s.status !== 'maintenance' ? 'good' : 'muted'}">${freeText(s)}</div></a>`).join('')}</div></div>`
      : empty('pin', 'Không có trạm nào khớp bộ lọc.');

    const showMap = filter.view === 'map';
    $('#map').hidden = !showMap;
    if (!showMap) return;
    try {
      const L = await loadLeaflet();
      if (!ctx.alive()) return;
      map ||= baseMap(L, $('#map'));
      map.invalidateSize();
      layer?.remove();
      layer = L.featureGroup(rows.map((s) => {
        const box = document.createElement('div');
        box.innerHTML = `<b>${esc(s.name)}</b><br>${num(s.power_kw, 0)} kW · ${freeText(s)}<br><a href="#/station/${encodeURIComponent(s.code)}">Xem trạm</a>`;
        return L.circleMarker([s.lat, s.lng], { radius: 8, color: '#fff', weight: 2, fillColor: STATUS[s.status]?.[1] || '#64748b', fillOpacity: 1 }).bindPopup(box);
      }));
      if (here) layer.addLayer(L.circleMarker([here.lat, here.lng], { radius: 9, color: '#fff', weight: 3, fillColor: '#2546e0', fillOpacity: 1 }).bindPopup('Vị trí của bạn'));
      layer.addTo(map);
      if (here && rows.length) map.fitBounds(L.latLngBounds([here, ...rows.slice(0, 3)].map((p) => [p.lat, p.lng])), { padding: [40, 40], maxZoom: 14 });
      else if (rows.length) map.fitBounds(layer.getBounds(), { padding: [24, 24], maxZoom: 13 });
    } catch (e) { toast(e.message, true); }
  };

  const useHere = async (point) => {
    here = point;
    $('#near').setAttribute('aria-pressed', 'true');
    await draw();
  };

  /** Không lấy được vị trí thì vẫn tìm được trạm gần, bằng cách chọn thành phố. */
  const pickCity = async (reason) => {
    $('#geo').innerHTML = `<div class="warn-box">${esc(reason)}</div>`;
    const { city_points: points } = await api('/api/app/trip-options');
    if (!ctx.alive()) return;
    $('#geo').innerHTML = `<div class="warn-box stack"><span>${esc(reason)}</span>
      <div class="selects one"><select id="city" aria-label="Chọn nơi bạn đang ở"><option value="">Hoặc chọn nơi bạn đang ở</option>
      ${Object.keys(points).sort((a, b) => a.localeCompare(b, 'vi')).map((c) => `<option>${esc(c)}</option>`).join('')}</select></div></div>`;
    $('#city').addEventListener('change', (e) => {
      const point = points[e.target.value];
      if (point) useHere({ lat: point[0], lng: point[1] });
    });
  };

  const findNear = async () => {
    const btn = $('#near');
    const label = btn.innerHTML;
    btn.disabled = true;
    btn.textContent = 'Đang lấy vị trí…';
    $('#geo').innerHTML = '';
    try {
      const point = await locate();
      if (ctx.alive()) await useHere(point);
    } catch (e) {
      if (ctx.alive()) await pickCity(e.message).catch(() => {});
    } finally { btn.disabled = false; btn.innerHTML = label; }
  };

  let timer;
  $('#q').addEventListener('input', (e) => { filter.q = e.target.value; clearTimeout(timer); timer = setTimeout(() => ctx.alive() && draw(), 200); });
  $('#province').addEventListener('change', (e) => { filter.province = e.target.value; draw(); });
  $('#power').addEventListener('change', (e) => { filter.power = e.target.value; draw(); });
  $('#free').addEventListener('click', (e) => { filter.free = !filter.free; e.currentTarget.setAttribute('aria-pressed', filter.free); draw(); });
  $('#view').addEventListener('click', (e) => { filter.view = filter.view === 'map' ? 'list' : 'map'; e.currentTarget.setAttribute('aria-pressed', filter.view === 'map'); draw(); });
  $('#near').addEventListener('click', () => {
    if (!here) return findNear();
    here = null;
    $('#geo').innerHTML = '';
    $('#near').setAttribute('aria-pressed', 'false');
    draw();
  });
  ctx.onLeave(() => map?.remove());

  await draw();
  if (near) await findNear();
}

export async function station(ctx, code) {
  ctx.render(skeleton());
  const { data: s, live } = await api(`/api/app/stations/${encodeURIComponent(code)}`);

  ctx.render(`${header(s.name, { back: '#/stations', plain: false, sub: `${esc(s.province)} · ${num(s.power_kw, 0)} kW · ${esc(s.code)}` })}
    <div class="body">
      ${here ? `<div class="info-box">Cách bạn khoảng ${num(roadKm(here, s), 1)} km.</div>` : ''}
      ${live ? '' : errorBox('Chưa xem được tình trạng từng cổng vì hệ thống trụ sạc đang tạm ngắt.')}
      ${s.connectors.length ? '<div class="card"><h2>Chọn cổng để sạc</h2><div class="list" id="ports"></div></div>' : ''}
      <a class="btn" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination=${s.lat},${s.lng}">${icon('route', 20)} Chỉ đường</a>
      <div id="map" class="map"></div>
    </div>`);

  const ports = (list) => {
    if (!$('#ports')) return;
    $('#ports').innerHTML = list.map((c) => `<a class="list-item" href="#/connector/${encodeURIComponent(code)}/${c.no}">
      <span class="ic">${icon('plug', 20)}</span><div class="main"><div class="title">Cổng ${c.no}</div></div>
      <span class="status-badge ${portClass(c)}">${esc(c.label)}</span></a>`).join('');
  };
  ports(s.connectors);
  ctx.every(5000, async () => { const fresh = await api(`/api/app/stations/${encodeURIComponent(code)}`); if (ctx.alive() && fresh.live) ports(fresh.data.connectors); });

  try {
    const L = await loadLeaflet();
    if (!ctx.alive()) return;
    const map = baseMap(L, $('#map')).setView([s.lat, s.lng], 14);
    L.circleMarker([s.lat, s.lng], { radius: 10, color: '#fff', weight: 3, fillColor: STATUS[s.status]?.[1] || '#64748b', fillOpacity: 1 }).addTo(map);
    ctx.onLeave(() => map.remove());
  } catch { $$('#map').forEach((m) => m.remove()); }
}
