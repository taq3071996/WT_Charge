import { $, header, toast } from './lib.js';

let promptEvent = null;
window.addEventListener('beforeinstallprompt', (e) => {
  e.preventDefault();
  promptEvent = e;
  window.dispatchEvent(new Event('summary')); // trang chủ vẽ lại nút cài
});
window.addEventListener('appinstalled', () => { promptEvent = null; toast('Đã cài app lên màn hình chính.'); });

export const canPromptInstall = () => !!promptEvent;
export const isInstalled = () => matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
export const installDismissed = () => localStorage.getItem('wtc_no_install') === '1';
export const dismissInstall = () => localStorage.setItem('wtc_no_install', '1');

const isIos = () => /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
const steps = (title, list) => `<div class="card"><h2>${title}</h2><ol class="guide">${list.map((s) => `<li>${s}</li>`).join('')}</ol></div>`;

export function install(ctx) {
  const ios = steps('iPhone, iPad', ['Mở trang này bằng <b>Safari</b>.', 'Bấm nút <b>Chia sẻ</b> (ô vuông có mũi tên lên).', 'Chọn <b>Thêm vào MH chính</b>, rồi bấm <b>Thêm</b>.', 'Mở app từ icon mới. Có thể bạn cần đăng nhập lại một lần.']);
  const android = steps('Android', ['Mở trang này bằng <b>Chrome</b>.', 'Bấm menu <b>⋮</b> ở góc trên.', 'Chọn <b>Cài đặt ứng dụng</b> hoặc <b>Thêm vào màn hình chính</b>.']);
  ctx.render(`${header('Cài app', { back: '#/account', sub: 'Không cần tải từ App Store hay Google Play.' })}
    <div class="body flush">
      ${isInstalled() ? '<div class="info-box">Bạn đang mở app đã cài.</div>' : ''}
      ${window.isSecureContext ? '' : '<div class="warn-box">Trang đang mở bằng HTTP. Cần địa chỉ HTTPS thì mới cài được app và dùng được camera.</div>'}
      ${promptEvent ? '<button class="btn accent" id="doInstall">Cài ngay</button>' : ''}
      ${isIos() ? ios + android : android + ios}
    </div>`);
  $('#doInstall')?.addEventListener('click', async () => {
    const e = promptEvent;
    promptEvent = null;
    await e?.prompt();
    if (ctx.alive()) install(ctx);
  });
}
