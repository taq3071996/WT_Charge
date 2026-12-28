import { $, api, esc, icon, isCustomer, num, refresh, state } from './lib.js';
import { historyRow } from './charging.js';
import { canPromptInstall, dismissInstall, isInstalled, installDismissed } from './install.js';

const tile = (href, ic, title) => `<a class="tile" href="${href}"><span>${icon(ic, 24)}</span>${title}</a>`;

export async function home(ctx) {
  let recent = null;

  const draw = () => {
    const u = state.user;
    const a = state.active_session;
    const name = u ? u.name.trim().split(/\s+/).pop() : '';
    ctx.render(`
      <div class="top">
        <div class="hello">
          <div><p>Xin chào${u ? ',' : ''}</p><h1>${u ? esc(name) : 'Chào mừng đến WT Charge'}</h1></div>
          ${u ? `<a class="avatar" href="#/account" aria-label="Tài khoản">${esc(name[0])}</a>` : ''}
        </div>
        ${isCustomer() ? `<div class="balance">
            <div class="label">kWh còn lại</div>
            <div class="value">${num(state.remaining_kwh)} <small>kWh</small></div>
            <div class="row"><a class="plainlink" href="#/my-packages">Gói của tôi ›</a><a href="#/packages">Mua thêm</a></div>
          </div>`
        : u ? '<div class="balance">Bạn đang dùng tài khoản quản trị. Mua gói và sạc xe chỉ dành cho tài khoản khách hàng.</div>'
        : '<div class="balance"><div class="label">Đăng nhập để mua gói và sạc xe. Dùng chung tài khoản với web.</div><div class="row"><a href="#/login">Đăng nhập</a><a class="plainlink" href="#/register">Tạo tài khoản ›</a></div></div>'}
      </div>
      <div class="body">
        ${a ? `<a class="live-banner" href="#/session/${a.id}"><span class="pulse"></span>
          <div class="grow"><b>${a.status === 'pending' ? 'Đang chờ cắm súng sạc' : 'Đang sạc'}</b>
          <div class="small">${esc(a.station_name)} · cổng ${a.connector} · ${num(a.kwh)} kWh</div></div><span>›</span></a>` : ''}
        ${state.core_online ? '' : '<div class="warn-box">Hệ thống trụ sạc đang tạm ngắt. Bạn vẫn mua gói và xem trạm được.</div>'}
        <a class="card cta" href="#/scan"><span class="qr-ic">${icon('qr', 30)}</span>
          <div class="grow"><b>Quét QR để sạc</b><div class="muted small">Quét mã dán trên trụ, cắm súng và bắt đầu</div></div><span class="muted">›</span></a>
        <div class="tiles">${tile('#/stations/near', 'gps', 'Trạm gần tôi')}${tile('#/trips', 'route', 'Lịch trình')}${tile('#/history', 'clock', 'Lịch sử sạc')}</div>
        ${!isInstalled() && !installDismissed() ? `<div class="card cta"><span class="qr-ic blue">${icon('phone', 28)}</span>
          <div class="grow"><b>Cài app</b><div class="muted small">Thêm vào màn hình chính</div></div>
          <a class="btn sm" href="#/install">${canPromptInstall() ? 'Cài' : 'Cách cài'}</a><button class="x" id="noInstall" aria-label="Ẩn gợi ý cài app">✕</button></div>` : ''}
        ${recent?.length ? `<div class="card"><div class="row"><h2>Phiên sạc gần đây</h2><a class="link small" href="#/history">Xem tất cả</a></div>
          <div class="list">${recent.map(historyRow).join('')}</div></div>` : ''}
      </div>`);
    $('#noInstall')?.addEventListener('click', () => { dismissInstall(); draw(); });
  };

  const load = async () => {
    if (!isCustomer()) return;
    if (state.active_session) refresh().catch(() => {}); // số kWh đang sạc đổi từng giây
    recent = (await api('/api/app/charging-history')).data.slice(0, 3);
    if (ctx.alive()) draw();
  };

  draw();
  let kwh = state.remaining_kwh;
  ctx.onSummary(() => {
    draw();
    if (kwh !== state.remaining_kwh) { kwh = state.remaining_kwh; load().catch(() => {}); }
  });
  await load().catch(() => {}); // không có lịch sử thì trang chủ vẫn dùng được
}
