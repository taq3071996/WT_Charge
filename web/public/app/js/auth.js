import { $, api, busy, esc, field, go, refresh, replace, showErrors, state, buzz } from './lib.js';

function done() {
  buzz(20);
  const next = sessionStorage.getItem('wtc_next');
  sessionStorage.removeItem('wtc_next');
  replace(next || '#/home');
}

const shell = (title, sub, inner) => `
  <div class="login">
    <div class="hero">
      <img class="logo" src="/app/icons/icon.svg" alt="" width="72" height="72">
      <h1>WT Charge</h1>
      <p>Quét QR · Sạc xe · Trừ kWh từ gói đã mua</p>
    </div>
    <form class="card stack" novalidate>
      <h2>${title}</h2>
      <p class="muted small">${sub}</p>
      <div class="form-error"></div>
      ${inner}
    </form>
    <p class="center"><a class="link" href="#/home">Xem app mà chưa cần đăng nhập</a></p>
  </div>`;

export function login(ctx) {
  if (state.user) return replace('#/home');
  ctx.render(shell('Đăng nhập', 'Dùng chung tài khoản với website WT Charge.', `
    ${field('email', 'Email', 'type="email" autocomplete="username" inputmode="email" autocapitalize="none"')}
    ${field('password', 'Mật khẩu', 'type="password" autocomplete="current-password"')}
    <button class="btn" type="submit">Đăng nhập</button>
    <p class="center small">Chưa có tài khoản? <a class="link" href="#/register">Đăng ký</a></p>
    ${state.demo ? `<div class="divider">Tài khoản demo</div><div class="chips">
      ${['an', 'binh', 'chi', 'dung'].map((k) => `<button type="button" class="chip" data-demo="${k}">${esc(k)}</button>`).join('')}</div>` : ''}`));

  const form = $('form');
  form.addEventListener('click', (e) => {
    const k = e.target.dataset.demo;
    if (!k) return;
    form.elements.email.value = `${k}@wtcharge.test`;
    form.elements.password.value = 'demo12345';
  });
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    busy($('[type=submit]', form), 'Đang đăng nhập…', async () => {
      try {
        await api('/api/app/login', { method: 'POST', body: { email: form.elements.email.value.trim(), password: form.elements.password.value } });
        await refresh();
        done();
      } catch (err) { showErrors(form, err); }
    });
  });
}

export function register(ctx) {
  if (state.user) return go('#/home');
  ctx.render(shell('Tạo tài khoản', 'Tài khoản dùng được ngay trên cả web và app.', `
    ${field('name', 'Họ và tên', 'autocomplete="name"')}
    ${field('email', 'Email', 'type="email" autocomplete="username" inputmode="email" autocapitalize="none"')}
    ${field('password', 'Mật khẩu', 'type="password" autocomplete="new-password"', 'Tối thiểu 8 ký tự.')}
    ${field('password_confirmation', 'Nhập lại mật khẩu', 'type="password" autocomplete="new-password"')}
    <div class="field"><label class="check"><input type="checkbox" name="terms"> Tôi đồng ý với điều khoản sử dụng</label></div>
    <button class="btn" type="submit">Đăng ký</button>
    <p class="center small">Đã có tài khoản? <a class="link" href="#/login">Đăng nhập</a></p>`));

  const form = $('form');
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const f = form.elements;
    busy($('[type=submit]', form), 'Đang tạo tài khoản…', async () => {
      try {
        await api('/api/app/register', { method: 'POST', body: {
          name: f.name.value.trim(), email: f.email.value.trim(), password: f.password.value,
          password_confirmation: f.password_confirmation.value, terms: f.terms.checked } });
        await refresh();
        done();
      } catch (err) { showErrors(form, err); }
    });
  });
}
