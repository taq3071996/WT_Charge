/* Tiện ích dùng chung: định dạng, gọi API, trạng thái và điều hướng. */

export const $ = (sel, root = document) => root.querySelector(sel);
export const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];
export const screen = $('#screen');

// ---------------------------------------------------------------- định dạng

export const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
export const num = (n, d = 2) => (n === null || n === undefined) ? '—' : Number(n).toLocaleString('vi-VN', { maximumFractionDigits: d });
export const vnd = (n) => (n === null || n === undefined) ? '—' : Math.round(n).toLocaleString('vi-VN') + ' đ';
export const uuid = () => (crypto.randomUUID ? crypto.randomUUID() : 'k' + Date.now() + Math.random().toString(16).slice(2));
export const buzz = (p) => { try { navigator.vibrate?.(p); } catch { /* bỏ qua */ } };

export function minutesText(m) {
  m = Math.round(m || 0);
  if (m < 60) return `${m} phút`;
  return `${Math.floor(m / 60)} giờ${m % 60 ? ` ${m % 60} phút` : ''}`;
}

export function clock(sec) {
  sec = Math.max(0, Math.round(sec));
  return `${String(Math.floor(sec / 60)).padStart(2, '0')}:${String(sec % 60).padStart(2, '0')}`;
}

/** Nhận giây (Core) hoặc chuỗi ISO (Laravel). */
export function dateText(t, withTime = true, timeZone = undefined) {
  if (!t) return '';
  const d = new Date(typeof t === 'number' ? t * 1000 : t);
  const day = d.toLocaleDateString('vi-VN', { day: '2-digit', month: '2-digit', year: 'numeric', timeZone });
  return withTime ? `${d.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit', timeZone })} ${day}` : day;
}

const PATHS = {
  home: '<path d="M3 11 12 4l9 7M6 9.5V20h12V9.5"/>',
  pin: '<path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
  qr: '<path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M7 12h10"/>',
  box: '<path d="m12 3 8 4.5v9L12 21l-8-4.5v-9zM4 7.5l8 4.5 8-4.5M12 12v9"/>',
  user: '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6.5 8-6.5s8 2.5 8 6.5"/>',
  bolt: '<path d="M13 3 5 14h6l-1 7 8-11h-6z"/>',
  route: '<circle cx="6" cy="18" r="2.5"/><circle cx="18" cy="6" r="2.5"/><path d="M8.5 18H15a3.5 3.5 0 0 0 0-7H9a3.5 3.5 0 0 1 0-7h6"/>',
  cart: '<path d="M3 4h2l2.4 11h10.2L20 7H6"/><circle cx="9" cy="19.5" r="1.3"/><circle cx="16.5" cy="19.5" r="1.3"/>',
  car: '<path d="M4 16v-4l2-5.5h12L20 12v4M4 12h16M4 16h16v2.5M4 16v2.5"/><circle cx="7.5" cy="14" r=".6"/><circle cx="16.5" cy="14" r=".6"/>',
  clock: '<circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3.5 2"/>',
  receipt: '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6"/>',
  phone: '<rect x="7" y="3" width="10" height="18" rx="2"/><path d="M12 7v6m-2.5-2.5L12 13l2.5-2.5"/>',
  gps: '<circle cx="12" cy="12" r="6"/><path d="M12 2v4M12 18v4M2 12h4M18 12h4"/>',
  plug: '<path d="M9 3v5M15 3v5M6 8h12v3a6 6 0 0 1-12 0zM12 17v4"/>',
  tool: '<path d="M14.5 6.5a4 4 0 0 0 5 5L11 20l-4-4 8.5-8.5"/>',
};
export const icon = (name, size = 22) => `<svg viewBox="0 0 24 24" width="${size}" height="${size}" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${PATHS[name]}</svg>`;

export function toast(msg, isError) {
  const t = $('#toast');
  t.textContent = msg;
  t.className = 'toast show' + (isError ? ' err' : '');
  clearTimeout(toast.timer);
  toast.timer = setTimeout(() => { t.className = 'toast'; }, 3200);
}

/** Trong danh sách, bỏ "WT Charge" ở đầu tên để thấy được phần phân biệt các trạm. */
export const shortName = (name) => String(name).replace(/^WT Charge\s+/, '');

// ---------------------------------------------------------------- API

export class ApiError extends Error {
  constructor(message, status, body = {}) {
    super(message);
    this.status = status;
    this.body = body;
    this.errors = body.errors || {};
  }
}

const OWN_MESSAGE = {
  401: 'Bạn cần đăng nhập để tiếp tục.',
  419: 'Phiên làm việc đã hết hạn. Vui lòng thử lại.',
  429: 'Bạn thao tác hơi nhanh. Vui lòng đợi một lát.',
  500: 'Máy chủ đang gặp lỗi. Vui lòng thử lại sau.',
};

const csrf = () => decodeURIComponent((document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/) || [])[1] || '');

export async function api(path, { method = 'GET', body, retried = false } = {}) {
  let res;
  try {
    res = await fetch(path, {
      method,
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
        ...(method === 'GET' ? {} : { 'Content-Type': 'application/json', 'X-XSRF-TOKEN': csrf() }),
      },
      body: method === 'GET' ? undefined : JSON.stringify(body || {}),
    });
  } catch {
    throw new ApiError('Mất kết nối mạng. Kiểm tra lại rồi thử lại.', 0);
  }

  // Mã CSRF cũ: lấy mã mới rồi gửi lại đúng một lần.
  if (res.status === 419 && !retried) {
    await api('/api/app/summary');
    return api(path, { method, body, retried: true });
  }

  const data = await res.json().catch(() => ({}));
  if (res.ok) return data;

  let message = Object.values(data.errors || {})[0]?.[0] || OWN_MESSAGE[res.status] || data.message;
  if (!message || (res.status === 404 && /^(No query|The route|$)/.test(message))) message = 'Không tìm thấy nội dung này.';
  if (res.status === 401 && state.user) {
    state.user = null;
    requireLogin();
  }
  throw new ApiError(message, res.status, data);
}

// ---------------------------------------------------------------- trạng thái chung với web

export const state = {
  user: null,
  remaining_kwh: null,
  cart_count: 0,
  active_session: null,
  core_online: true,
  payments: {},
  demo: false,
  loaded: false,
};

export const isCustomer = () => !!state.user && state.user.role !== 'admin';

let latest = 0;

/** Hỏi lại số kWh, giỏ hàng và phiên đang sạc. Phát sự kiện "summary" khi có thay đổi. */
export async function refresh() {
  const turn = ++latest;
  const data = await api('/api/app/summary');
  if (turn !== latest) return; // đã có lần hỏi mới hơn
  const before = JSON.stringify(state);
  Object.assign(state, data, { loaded: true });
  if (JSON.stringify(state) !== before) window.dispatchEvent(new Event('summary'));
}

// ---------------------------------------------------------------- điều hướng

export const go = (hash) => {
  if (location.hash === hash) window.dispatchEvent(new HashChangeEvent('hashchange'));
  else location.hash = hash;
};

export function replace(hash) {
  history.replaceState(null, '', hash);
  window.dispatchEvent(new HashChangeEvent('hashchange'));
}

/** Đưa sang đăng nhập, xong thì quay lại đúng màn hình đang dở. */
export function requireLogin() {
  const here = location.hash;
  if (!/^#\/(login|register)/.test(here)) sessionStorage.setItem('wtc_next', here);
  replace('#/login');
}

export const skeleton = (n = 3) => `<div class="body">${'<div class="skeleton"></div>'.repeat(n)}</div>`;
export const errorBox = (msg) => `<div class="error-box" role="alert">${esc(msg)}</div>`;
export const empty = (ic, text, action = '') => `<div class="empty"><span>${icon(ic, 34)}</span><p>${text}</p>${action}</div>`;

export function header(title, { back, sub, plain = true, right = '' } = {}) {
  return `<div class="top ${plain ? 'plain' : ''}">
    <div class="row head">${back ? `<a class="back" href="${back}" aria-label="Quay lại">‹ Quay lại</a>` : '<span></span>'}${right}</div>
    <h1>${esc(title)}</h1>${sub ? `<p>${sub}</p>` : ''}</div>`;
}

/** Khóa nút trong lúc gửi, để bấm nhiều lần không gửi nhiều lần. */
export async function busy(btn, text, fn) {
  if (btn.disabled) return;
  const old = btn.innerHTML;
  btn.disabled = true;
  btn.textContent = text;
  try {
    return await fn();
  } finally {
    btn.disabled = false;
    btn.innerHTML = old;
  }
}

/** Hiện lỗi 422 ngay dưới ô nhập; lỗi khác hiện ở .form-error. */
export function showErrors(form, err) {
  $$('.field-error', form).forEach((e) => e.remove());
  $$('[aria-invalid]', form).forEach((e) => e.removeAttribute('aria-invalid'));
  let placed = false;
  for (const [name, [message]] of Object.entries(err?.errors || {})) {
    const input = form.elements[name];
    if (!input?.closest) continue;
    input.setAttribute('aria-invalid', 'true');
    input.closest('.field').insertAdjacentHTML('beforeend', `<span class="field-error" role="alert">${esc(message)}</span>`);
    placed = true;
  }
  $('.form-error', form).innerHTML = err && !placed ? errorBox(err.message) : '';
  if (placed) $('[aria-invalid]', form).focus();
}

export function field(name, label, attrs = '', hint = '') {
  return `<div class="field"><label for="f-${name}">${label}</label><input id="f-${name}" name="${name}" ${attrs}>${hint ? `<span class="muted small">${hint}</span>` : ''}</div>`;
}

// ---------------------------------------------------------------- bản đồ và vị trí

let leaflet;
export function loadLeaflet() {
  leaflet ||= new Promise((resolve, reject) => {
    document.head.insertAdjacentHTML('beforeend', '<link rel="stylesheet" href="/app/libs/leaflet/leaflet.css">');
    const s = document.createElement('script');
    s.src = '/app/libs/leaflet/leaflet.js';
    s.onload = () => resolve(window.L);
    s.onerror = () => { leaflet = null; reject(new Error('Không tải được bản đồ.')); };
    document.head.append(s);
  });
  return leaflet;
}

export function baseMap(L, el) {
  const map = L.map(el, { zoomControl: false }).setView([16, 106.5], 5);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
  return map;
}

const askPosition = (options) => new Promise((resolve, reject) => {
  navigator.geolocation.getCurrentPosition((p) => resolve({ lat: p.coords.latitude, lng: p.coords.longitude }), reject, options);
});

/** Thử GPS trước. Máy tính hoặc điện thoại trong nhà thường không có GPS, khi đó lấy vị trí theo Wi-Fi. */
export async function locate() {
  if (!window.isSecureContext) throw new Error('Trình duyệt chỉ cho lấy vị trí khi mở App bằng HTTPS.');
  if (!navigator.geolocation) throw new Error('Trình duyệt này không hỗ trợ lấy vị trí.');
  try {
    return await askPosition({ enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 }).catch((e) => {
      if (e.code === 1) throw e; // bị chặn quyền thì hỏi lại cũng không được
      return askPosition({ enableHighAccuracy: false, timeout: 15000, maximumAge: 600000 });
    });
  } catch (e) {
    throw new Error(e.code === 1
      ? 'Vị trí đang bị chặn. Hãy cho phép Vị trí cho trang này trong trình duyệt, và bật Dịch vụ định vị cho trình duyệt trong Cài đặt của máy.'
      : 'Máy chưa xác định được vị trí. Hãy bật Wi-Fi và Dịch vụ định vị rồi thử lại.');
  }
}

/** Ước tính đường đi: đường chim bay × 1,3, cùng quy ước với web. */
export function roadKm(a, b) {
  const rad = Math.PI / 180;
  const h = Math.sin((b.lat - a.lat) * rad / 2) ** 2
    + Math.cos(a.lat * rad) * Math.cos(b.lat * rad) * Math.sin((b.lng - a.lng) * rad / 2) ** 2;
  return 6371 * 2 * Math.asin(Math.min(1, Math.sqrt(h))) * 1.3;
}
