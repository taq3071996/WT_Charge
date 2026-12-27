import { $, api, busy, empty, esc, field, go, header, icon, isCustomer, num, showErrors, skeleton, state, toast } from './lib.js';
import { isInstalled } from './install.js';

const item = (href, ic, title, end = '') => `<a class="list-item" href="${href}"><span class="ic">${icon(ic, 20)}</span><div class="main"><div class="title">${title}</div></div><span class="muted">${end} ›</span></a>`;

export function account(ctx) {
  const u = state.user;
  if (!u) {
    ctx.render(`${header('Tài khoản')}<div class="body flush">${empty('user', 'Đăng nhập để mua gói, sạc xe và xem lịch sử.', '<a class="btn" href="#/login">Đăng nhập</a><a class="btn ghost" href="#/register">Tạo tài khoản</a>')}
      <div class="card listcard"><div class="list">${item('#/trips', 'route', 'Lập lịch trình')}${isInstalled() ? '' : item('#/install', 'phone', 'Cài app')}</div></div></div>`);
    return;
  }
  ctx.render(`
    <div class="top"><div class="hello"><div><h1>${esc(u.name)}</h1><p>${esc(u.email)}</p></div><span class="avatar">${esc(u.name.trim().split(/\s+/).pop()[0])}</span></div></div>
    <div class="body">
      <div class="card listcard"><div class="list">
        ${isCustomer() ? item('#/my-packages', 'box', 'Gói của tôi', `${num(state.remaining_kwh)} kWh`) + item('#/orders', 'receipt', 'Lịch sử mua') + item('#/history', 'clock', 'Lịch sử sạc') : ''}
        ${item('#/vehicles', 'car', 'Xe của tôi')}${item('#/saved-trips', 'route', 'Chuyến đã lưu')}
        ${isInstalled() ? '' : item('#/install', 'phone', 'Cài app lên màn hình chính')}
      </div></div>
      <button class="btn plaindanger" id="logout">Đăng xuất</button>
    </div>`);
  $('#logout').addEventListener('click', (e) => busy(e.currentTarget, 'Đang đăng xuất…', async () => {
    try {
      await api('/api/app/logout', { method: 'POST' });
      sessionStorage.removeItem('wtc_next');
      location.replace('/app/#/login'); // nạp lại để xóa sạch dữ liệu của người vừa đăng xuất
      location.reload();
    } catch (err) { toast(err.message, true); }
  }));
}

export async function vehicles(ctx) {
  ctx.render(header('Xe của tôi', { back: '#/account' }) + skeleton(2));
  const { data } = await api('/api/app/vehicles');
  ctx.render(`${header('Xe của tôi', { back: '#/account', sub: 'Dùng khi sạc và lập lịch trình.' })}<div class="body flush">
    ${data.length ? `<div class="card listcard"><div class="list">${data.map((v) => `<a class="list-item" href="#/vehicle/${v.id}"><span class="ic">${icon('car', 20)}</span>
      <div class="main"><div class="title">${esc(v.name)}</div><div class="muted small">${v.license_plate ? esc(v.license_plate) + ' · ' : ''}${num(v.battery_kwh, 1)} kWh · ${num(v.consumption_kwh_per_100km, 1)} kWh/100 km</div></div><span class="link small">Sửa</span></a>`).join('')}</div></div>`
      : empty('car', 'Bạn chưa thêm xe nào.')}
    <a class="btn" href="#/vehicle/new">Thêm xe</a></div>`);
}

export async function vehicle(ctx, id) {
  ctx.render(skeleton(2));
  const isNew = id === 'new';
  const v = isNew ? {} : (await api('/api/app/vehicles')).data.find((x) => x.id === Number(id));
  if (!v) throw new Error('Không tìm thấy xe này.');
  ctx.render(`${header(isNew ? 'Thêm xe' : 'Sửa xe', { back: '#/vehicles' })}<div class="body flush"><form class="card stack" novalidate><div class="form-error"></div>
    ${field('name', 'Tên xe', `value="${esc(v.name || '')}" placeholder="VinFast VF 8"`)}
    ${field('license_plate', 'Biển số (không bắt buộc)', `value="${esc(v.license_plate || '')}"`)}
    ${field('battery_kwh', 'Dung lượng pin (kWh)', `inputmode="decimal" value="${esc(v.battery_kwh ?? '')}"`)}
    ${field('consumption_kwh_per_100km', 'Mức tiêu hao (kWh/100 km)', `inputmode="decimal" value="${esc(v.consumption_kwh_per_100km ?? '')}"`)}
    <button class="btn" type="submit">Lưu xe</button>${isNew ? '' : '<button class="btn plaindanger" type="button" id="del">Xóa xe</button>'}</form></div>`);
  const form = $('form');
  const path = '/api/app/vehicles' + (isNew ? '' : `/${v.id}`);
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const f = form.elements;
    const decimal = (s) => s.trim().replace(',', '.'); // bàn phím tiếng Việt dùng dấu phẩy
    busy($('[type=submit]', form), 'Đang lưu…', async () => {
      try {
        await api(path, { method: isNew ? 'POST' : 'PUT', body: { name: f.name.value.trim(), license_plate: f.license_plate.value.trim() || null,
          battery_kwh: decimal(f.battery_kwh.value), consumption_kwh_per_100km: decimal(f.consumption_kwh_per_100km.value) } });
        toast('Đã lưu xe.');
        go('#/vehicles');
      } catch (err) { showErrors(form, err); }
    });
  });
  $('#del')?.addEventListener('click', (e) => {
    const btn = e.currentTarget;
    if (!confirm('Xóa xe này? Chuyến đi đã lưu vẫn còn.')) return;
    busy(btn, 'Đang xóa…', async () => {
      try { await api(path, { method: 'DELETE' }); toast('Đã xóa xe.'); go('#/vehicles'); } catch (err) { toast(err.message, true); }
    });
  });
}
