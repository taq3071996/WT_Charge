/* Điểm vào của App: bảng màn hình, điều hướng và đồng bộ với web. */
import { $, $$, errorBox, go, header, icon, isCustomer, refresh, requireLogin, screen, state } from './lib.js';
import * as auth from './auth.js';
import { home } from './home.js';
import { scan } from './scan.js';
import * as charging from './charging.js';
import * as stations from './stations.js';
import * as shop from './shop.js';
import * as trips from './trips.js';
import * as account from './account.js';
import { install } from './install.js';

// tab: nút sáng ở thanh dưới (bỏ trống thì ẩn thanh). need: "user" cần đăng nhập, "customer" cần tài khoản khách hàng.
const ROUTES = {
  login: { show: auth.login },
  register: { show: auth.register },
  home: { show: home, tab: 'home' },
  scan: { show: scan, tab: 'scan', need: 'customer' },
  connector: { show: charging.connector, need: 'customer' },
  session: { show: charging.session, need: 'customer' },
  history: { show: charging.history, tab: 'account', need: 'customer' },
  stations: { show: stations.stations, tab: 'stations' },
  station: { show: stations.station, tab: 'stations' },
  packages: { show: shop.packages, tab: 'packages' },
  package: { show: shop.packageDetail, tab: 'packages' },
  cart: { show: shop.cart, tab: 'packages', need: 'customer' },
  checkout: { show: shop.checkout, need: 'customer' },
  order: { show: shop.order, tab: 'packages', need: 'customer' },
  orders: { show: shop.orders, tab: 'account', need: 'customer' },
  'my-packages': { show: shop.myPackages, tab: 'account', need: 'customer' },
  trips: { show: trips.trips, tab: 'home' },
  'trip-result': { show: trips.tripResult, tab: 'home' },
  'saved-trips': { show: trips.savedTrips, tab: 'home', need: 'user' },
  trip: { show: trips.savedTrip, tab: 'home', need: 'user' },
  account: { show: account.account, tab: 'account' },
  vehicles: { show: account.vehicles, tab: 'account', need: 'user' },
  vehicle: { show: account.vehicle, tab: 'account', need: 'user' },
  install: { show: install, tab: 'account' },
};

class Left extends Error {}
let current = null;

/** Mỗi lần mở màn hình có một ctx. Rời màn hình thì mọi việc đang chờ của nó không được vẽ đè màn hình mới. */
function context() {
  const leaving = [];
  let alive = true;
  const ctx = {
    alive: () => alive,
    render(html) {
      if (!alive) throw new Left();
      screen.innerHTML = html;
    },
    onLeave(fn) { if (alive) leaving.push(fn); else fn(); },
    every(ms, fn) {
      const id = setInterval(async () => {
        if (document.hidden) return;
        try { await fn(); } catch { /* lần sau thử lại */ }
      }, ms);
      ctx.onLeave(() => clearInterval(id));
    },
    onSummary(fn) {
      window.addEventListener('summary', fn);
      ctx.onLeave(() => window.removeEventListener('summary', fn));
    },
    leave() {
      alive = false;
      leaving.splice(0).forEach((fn) => fn());
    },
  };
  return ctx;
}

async function route() {
  current?.leave();
  const ctx = current = context();
  let parts;
  try { parts = (location.hash || '#/home').slice(2).split('/').map(decodeURIComponent); } catch { return go('#/home'); }
  const [name, ...args] = parts;
  const page = Object.hasOwn(ROUTES, name) ? ROUTES[name] : null;
  if (!page) return go('#/home');

  screen.classList.toggle('no-tabs', !page.tab);
  $$('#tabbar a').forEach((a) => {
    a.classList.toggle('active', a.dataset.tab === page.tab);
    if (a.dataset.tab === page.tab) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current');
  });

  try {
    if (!state.loaded) {
      ctx.render('<div class="splash"><img src="/app/icons/icon.svg" alt="" width="84" height="84"></div>');
      await refresh();
      if (!ctx.alive()) return;
    }
    if (page.need && !state.user) return requireLogin();
    screen.scrollTop = 0;
    if (page.need === 'customer' && !isCustomer()) {
      ctx.render(`${header('Dành cho khách hàng', { back: '#/home' })}<div class="body flush">${errorBox('Tài khoản quản trị không mua gói và không sạc xe. Hãy dùng tài khoản khách hàng.')}</div>`);
      return;
    }
    await page.show(ctx, ...args);
  } catch (e) {
    if (e instanceof Left || !ctx.alive()) return;
    if (e.status === undefined && !(e.constructor === Error)) console.error(e);
    screen.innerHTML = `${header('Chưa mở được trang này', { back: name === 'home' ? '' : '#/home' })}<div class="body flush">${errorBox(e.message)}<button class="btn" id="again">Thử lại</button></div>`;
    $('#again').addEventListener('click', route);
  }
}

$$('#tabbar [data-icon]').forEach((el) => { el.innerHTML = icon(el.dataset.icon, Number(el.dataset.size) || 24); });

// Đồng bộ với web: hỏi lại mỗi 5 giây khi App đang mở, và ngay khi quay lại App.
let syncing = false;
async function sync() {
  if (syncing || document.hidden || !state.loaded) return;
  syncing = true;
  try { await refresh(); } catch { /* lần sau thử lại */ } finally { syncing = false; }
}
setInterval(sync, 5000);
document.addEventListener('visibilitychange', sync);

const network = () => { $('#offline').hidden = navigator.onLine; };
window.addEventListener('online', () => { network(); if (state.loaded) sync(); else route(); });
window.addEventListener('offline', network);
network();

window.addEventListener('hashchange', route);
route();

if ('serviceWorker' in navigator && window.isSecureContext) navigator.serviceWorker.register('/app/sw.js').catch(() => { /* không bắt buộc */ });
