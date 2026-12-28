import { $, $$, api, busy, buzz, dateText, empty, errorBox, esc, field, go, header, icon, isCustomer, num, refresh, replace, requireLogin, showErrors, skeleton, state, toast, vnd } from './lib.js';

const cartLink = () => (isCustomer() ? `<a class="cartlink" href="#/cart" aria-label="Giỏ hàng, ${state.cart_count} gói">${icon('cart', 24)}<b data-cart ${state.cart_count ? '' : 'hidden'}>${state.cart_count}</b></a>` : '');
const search = { q: '', category: '', sort: 'price' };

async function addToCart(id, quantity, btn) {
  if (!state.user) return requireLogin();
  await busy(btn, 'Đang thêm…', async () => {
    try {
      const cart = await api('/api/app/cart', { method: 'POST', body: { package_id: id, quantity } });
      state.cart_count = cart.count;
      $$('[data-cart]').forEach((b) => { b.hidden = !cart.count; b.textContent = cart.count; });
      buzz(20);
      toast('Đã thêm vào giỏ.');
    } catch (e) { toast(e.message, true); }
  });
}

export async function packages(ctx) {
  ctx.render(header('Gói sạc', { right: cartLink() }) + skeleton());
  const { data: categories } = await api('/api/categories');
  ctx.render(`${header('Gói sạc', { right: cartLink(), sub: 'Trả trước theo kWh, dùng ở mọi trạm WT Charge.' })}
    <div class="body flush">
      <input class="search" id="q" type="search" placeholder="Tìm gói" aria-label="Tìm gói" value="${esc(search.q)}">
      <div class="chips" id="cats"><button class="chip" data-cat="">Tất cả</button>${categories.map((c) => `<button class="chip" data-cat="${esc(c.slug)}">${esc(c.name)}</button>`).join('')}</div>
      <select id="sort" aria-label="Sắp xếp">
        ${[['price', 'Giá thấp trước'], ['-price', 'Giá cao trước'], ['-kwh', 'Nhiều kWh trước'], ['-validity_days', 'Hạn dùng dài trước']].map(([v, t]) => `<option value="${v}" ${v === search.sort ? 'selected' : ''}>${t}</option>`).join('')}
      </select>
      <div id="rows" class="stack"></div>
      <a class="btn ghost" href="#/my-packages">Gói của tôi</a>
    </div>`);

  let turn = 0;
  const load = async () => {
    const mine = ++turn;
    $$('[data-cat]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.cat === search.category));
    const { data } = await api('/api/packages?' + new URLSearchParams(search));
    if (!ctx.alive() || mine !== turn) return;
    $('#rows').innerHTML = data.length ? data.map((p) => `
      <div class="card pack">
        <a href="#/package/${p.id}"><h2>${esc(p.name)}</h2><p class="muted small">${esc(p.description || '')}</p>
          <div class="row"><b class="kwh">${num(p.kwh, 1)} kWh</b><span class="muted small">${vnd(p.price / p.kwh)}/kWh · ${p.validity_days} ngày</span></div></a>
        <div class="row"><b class="price">${vnd(p.price)}</b>${state.user?.role === 'admin' ? '' : `<button class="btn sm" data-add="${p.id}">Thêm vào giỏ</button>`}</div>
      </div>`).join('') : empty('box', 'Không có gói nào phù hợp.');
  };
  const reload = () => load().catch((e) => toast(e.message, true));

  let timer;
  $('#q').addEventListener('input', (e) => { search.q = e.target.value; clearTimeout(timer); timer = setTimeout(reload, 250); });
  $('#sort').addEventListener('change', (e) => { search.sort = e.target.value; reload(); });
  $('#cats').addEventListener('click', (e) => { if (e.target.dataset.cat !== undefined) { search.category = e.target.dataset.cat; reload(); } });
  $('#rows').addEventListener('click', (e) => { if (e.target.dataset.add) addToCart(Number(e.target.dataset.add), 1, e.target); });
  await load();
}

const stepper = (q) => `<div class="stepper"><button type="button" data-step="-1" aria-label="Bớt">−</button><b>${q}</b><button type="button" data-step="1" aria-label="Thêm">+</button></div>`;

export async function packageDetail(ctx, id) {
  ctx.render(skeleton());
  const { data: p } = await api(`/api/packages/${Number(id)}`);
  let quantity = 1;
  ctx.render(`${header(p.name, { back: '#/packages', right: cartLink(), plain: false, sub: esc(p.category?.name || '') })}
    <div class="body">
      <div class="card"><div class="price big">${vnd(p.price)}</div><p>${esc(p.description || '')}</p>
        <div class="kv"><div><span>Dung lượng</span><b>${num(p.kwh, 1)} kWh</b></div><div><span>Hạn dùng</span><b>${p.validity_days} ngày</b></div>
        <div><span>Đơn giá</span><b>${vnd(p.price / p.kwh)}/kWh</b></div><div><span>Dùng tại</span><b>Mọi trạm</b></div></div></div>
      ${state.user?.role === 'admin' ? '' : `<div class="card row"><b>Số lượng</b>${stepper(1)}</div><button class="btn accent" id="add">Thêm vào giỏ · <span id="sum">${vnd(p.price)}</span></button>`}
      <div class="info-box">Hạn dùng tính từ lúc thanh toán. Gói sắp hết hạn sẽ được trừ trước.</div>
    </div>`);
  $('.stepper')?.addEventListener('click', (e) => {
    if (!e.target.dataset.step) return;
    quantity = Math.min(10, Math.max(1, quantity + Number(e.target.dataset.step)));
    $('.stepper b').textContent = quantity;
    $('#sum').textContent = vnd(p.price * quantity);
  });
  $('#add')?.addEventListener('click', (e) => addToCart(p.id, quantity, e.currentTarget));
}

export async function cart(ctx) {
  ctx.render(header('Giỏ hàng', { back: '#/packages' }) + skeleton());
  const draw = (c) => {
    state.cart_count = c.count;
    ctx.render(`${header('Giỏ hàng', { back: '#/packages' })}<div class="body flush">
      ${c.has_removed ? '<div class="warn-box">Một số gói đã ngừng bán và không được tính vào đơn.<button class="link" id="clean">Bỏ khỏi giỏ</button></div>' : ''}
      ${c.data.length ? `${c.data.map((l) => `<div class="card" data-id="${l.package.id}" data-q="${l.quantity}">
          <div class="row start"><div><b>${esc(l.package.name)}</b><div class="muted small">${num(l.package.kwh, 1)} kWh · ${l.package.validity_days} ngày</div></div><button class="x" data-remove aria-label="Xóa gói ${esc(l.package.name)}">✕</button></div>
          <div class="row">${stepper(l.quantity)}<b class="price">${vnd(l.total)}</b></div></div>`).join('')}
        <div class="card row"><span>Tổng cộng</span><b class="price big">${vnd(c.total)}</b></div>
        <a class="btn accent" href="#/checkout">Đặt hàng</a>`
      : empty('cart', 'Giỏ hàng đang trống.', '<a class="btn" href="#/packages">Xem gói sạc</a>')}</div>`);

    const act = async (method, path, body) => {
      $$('button').forEach((b) => { b.disabled = true; });
      try { draw(await api(path, { method, body })); } catch (e) { toast(e.message, true); draw(await api('/api/app/cart')); }
    };
    $('#clean')?.addEventListener('click', () => act('DELETE', '/api/app/cart/stale'));
    $$('[data-id]').forEach((card) => card.addEventListener('click', (e) => {
      const { id } = card.dataset;
      const step = Number(e.target.dataset.step || 0);
      const next = Number(card.dataset.q) + step;
      if (e.target.dataset.remove !== undefined || (step && next < 1)) act('DELETE', `/api/app/cart/${id}`);
      else if (step && next > c.max) toast(`Mỗi gói mua tối đa ${c.max} cái.`, true);
      else if (step) act('PATCH', `/api/app/cart/${id}`, { quantity: next });
    }));
  };
  draw(await api('/api/app/cart'));
}

const payButtons = () => `${state.payments.vnpay ? '<button class="btn accent" type="submit" value="vnpay">Thanh toán qua VNPay</button>' : ''}
  ${state.payments.test ? `<button class="btn ${state.payments.vnpay ? 'ghost' : 'accent'}" type="submit" value="test">Thanh toán thử nghiệm</button>
    <p class="muted small center">Thanh toán thử nghiệm không trừ tiền thật.</p>` : ''}
  ${state.payments.vnpay || state.payments.test ? '' : errorBox('Thanh toán đang tạm ngắt.')}`;

/** Sau khi gửi thanh toán: sang VNPay, hoặc mở đơn hàng. */
async function afterPay(res) {
  if (res.redirect) { location.href = res.redirect; return; }
  if (res.error) toast(res.error, true);
  else buzz([30, 40, 30]);
  await refresh().catch(() => {});
}

export async function checkout(ctx) {
  ctx.render(header('Đặt hàng', { back: '#/cart' }) + skeleton());
  const c = await api('/api/app/cart');
  if (!c.data.length || c.has_removed) return replace('#/cart');
  const u = state.user;
  ctx.render(`${header('Đặt hàng', { back: '#/cart' })}<div class="body flush">
    <div class="card lines">${c.data.map((l) => `<div class="row"><span>${esc(l.package.name)} × ${l.quantity}</span><b>${vnd(l.total)}</b></div>`).join('')}
      <div class="row"><span>Tổng cộng</span><b class="price big">${vnd(c.total)}</b></div></div>
    <form class="card stack" novalidate><h2>Thông tin người mua</h2><div class="form-error"></div>
      ${field('name', 'Họ và tên', `autocomplete="name" value="${esc(u.name)}"`)}
      ${field('phone', 'Số điện thoại', `type="tel" autocomplete="tel" value="${esc(u.phone || '')}"`)}
      ${field('email', 'Email', `type="email" autocomplete="email" value="${esc(u.email)}"`)}
      ${payButtons()}</form></div>`);

  const form = $('form');
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const btn = e.submitter || $('[type=submit]', form);
    const f = form.elements;
    busy(btn, 'Đang xử lý…', async () => {
      try {
        const res = await api('/api/app/checkout', { method: 'POST', body: {
          name: f.name.value.trim(), phone: f.phone.value.trim(), email: f.email.value.trim(), total: c.total, method: btn.value } });
        state.cart_count = 0;
        history.replaceState(null, '', `#/order/${res.order.code}`); // bấm Quay lại từ VNPay thì về đơn hàng
        await afterPay(res);
        if (!res.redirect) go(`#/order/${res.order.code}`);
      } catch (err) {
        if (err.status === 409) { toast(err.message, true); return replace('#/cart'); }
        showErrors(form, err);
      }
    });
  });
}

const ORDER = { pending: 'Chờ thanh toán', paid: 'Đã thanh toán', cancelled: 'Đã hủy' };
const orderTag = (s) => `<span class="tag ${{ pending: 'pending', paid: 'charging', cancelled: 'failed' }[s]}">${ORDER[s] || esc(s)}</span>`;

export async function order(ctx, code) {
  let shown = null;
  const load = async () => {
    const { data: o } = await api(`/api/orders/${encodeURIComponent(code)}`);
    if (!ctx.alive() || o.status === shown) return;
    if (shown === 'pending' && o.status === 'paid') { buzz([30, 40, 30]); refresh().catch(() => {}); }
    shown = o.status;
    ctx.render(`${header(`Đơn ${o.code}`, { back: '#/orders', right: orderTag(o.status) })}<div class="body flush">
      ${o.status === 'paid' ? `<div class="card receipt"><div class="done">✓</div><h1>Đã cộng ${num(o.total_kwh, 1)} kWh</h1><p class="muted">Bạn có thể sạc ngay ở mọi trạm.</p></div>` : ''}
      <div class="card lines">${o.items.map((i) => `<div class="row"><span>${esc(i.package_name)} × ${i.quantity}</span><b>${vnd(i.line_total)}</b></div>`).join('')}
        <div class="row"><span>Tổng cộng</span><b class="price big">${vnd(o.total_amount)}</b></div></div>
      <div class="card lines"><div class="row"><span>Ngày đặt</span><b>${dateText(o.created_at)}</b></div>
        <div class="row"><span>Người mua</span><b>${esc(o.customer_name)}</b></div><div class="row"><span>Điện thoại</span><b>${esc(o.customer_phone || '—')}</b></div></div>
      ${o.status === 'pending' ? `<form class="stack">${payButtons()}<button class="btn plaindanger" type="button" id="cancel">Hủy đơn</button></form>` : ''}
      ${o.status === 'paid' ? '<a class="btn accent" href="#/scan">Quét QR để sạc</a><a class="btn ghost" href="#/my-packages">Gói của tôi</a>' : ''}</div>`);

    $('form')?.addEventListener('submit', (e) => {
      e.preventDefault();
      const btn = e.submitter;
      busy(btn, 'Đang xử lý…', async () => {
        try {
          await afterPay(await api(`/api/app/orders/${encodeURIComponent(code)}/pay`, { method: 'POST', body: { method: btn.value } }));
          await load();
        } catch (err) { toast(err.message, true); }
      });
    });
    $('#cancel')?.addEventListener('click', (e) => {
      const btn = e.currentTarget;
      if (!confirm('Hủy đơn hàng này?')) return;
      busy(btn, 'Đang hủy…', async () => {
        try { await api(`/api/orders/${encodeURIComponent(code)}/cancel`, { method: 'POST' }); await load(); } catch (err) { toast(err.message, true); }
      });
    });
  };
  ctx.render(skeleton());
  await load();
  // Thanh toán ở cửa sổ khác hoặc trên web: đơn tự cập nhật.
  ctx.every(4000, () => (shown === 'pending' ? load() : null));
}

export async function orders(ctx) {
  ctx.render(header('Lịch sử mua', { back: '#/account' }) + skeleton());
  let page = await api('/api/orders');
  const row = (o) => `<a class="list-item" href="#/order/${esc(o.code)}"><span class="ic">${icon('receipt', 20)}</span>
    <div class="main"><div class="title">${esc(o.items.map((i) => i.package_name).join(', '))}</div><div class="muted small">${esc(o.code)} · ${dateText(o.created_at, false)}</div></div>
    <div class="end">${vnd(o.total_amount)}<div>${orderTag(o.status)}</div></div></a>`;
  ctx.render(`${header('Lịch sử mua', { back: '#/account', sub: `${page.total} đơn hàng` })}<div class="body flush">
    ${page.total ? `<div class="card listcard"><div class="list" id="rows">${page.data.map(row).join('')}</div></div><button class="btn ghost" id="more" ${page.next_page_url ? '' : 'hidden'}>Xem thêm</button>`
      : empty('receipt', 'Bạn chưa mua gói nào.', '<a class="btn" href="#/packages">Xem gói sạc</a>')}</div>`);
  $('#more')?.addEventListener('click', (e) => busy(e.currentTarget, 'Đang tải…', async () => {
    try {
      page = await api(`/api/orders?page=${page.current_page + 1}`);
      if (!ctx.alive()) return;
      $('#rows').insertAdjacentHTML('beforeend', page.data.map(row).join(''));
      $('#more').hidden = !page.next_page_url;
    } catch (err) { toast(err.message, true); }
  }));
}

export async function myPackages(ctx) {
  ctx.render(header('Gói của tôi', { back: '#/account' }) + skeleton());
  const { data, remaining_kwh: left } = await api('/api/my/packages');
  const usable = (p) => p.kwh_remaining > 0 && new Date(p.expires_at) > new Date();
  const card = (p) => {
    const days = Math.ceil((new Date(p.expires_at) - Date.now()) / 864e5);
    return `<div class="card ${usable(p) ? '' : 'faded'}"><div class="row"><b>${esc(p.package?.name || 'Gói sạc')}</b>
      <span class="tag ${usable(p) ? 'charging' : 'failed'}">${usable(p) ? `Còn ${days} ngày` : p.kwh_remaining > 0 ? 'Hết hạn' : 'Đã dùng hết'}</span></div>
      <div class="meter"><i style="width:${p.kwh_total ? p.kwh_remaining / p.kwh_total * 100 : 0}%"></i></div>
      <div class="row small muted"><span>Còn ${num(p.kwh_remaining)} / ${num(p.kwh_total)} kWh</span><span>Hạn ${dateText(p.expires_at, false)}</span></div></div>`;
  };
  const sorted = [...data.filter(usable), ...data.filter((p) => !usable(p))];
  ctx.render(`${header('Gói của tôi', { back: '#/account', sub: `Còn ${num(left)} kWh dùng được` })}<div class="body flush">
    ${sorted.length ? sorted.map(card).join('') : empty('box', 'Bạn chưa có gói nào.')}
    <a class="btn accent" href="#/packages">Mua thêm gói</a></div>`);
}
