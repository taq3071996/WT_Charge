import { $, buzz, esc, errorBox, go, icon, toast } from './lib.js';

const QR_RE = /^WTC:([A-Za-z0-9_-]{1,30}):(\d{1,2})$/;

export function scan(ctx) {
  ctx.render(`
    <div class="top plain"><h1>Quét QR trụ sạc</h1><p class="muted">Đưa mã QR dán trên trụ vào giữa khung.</p></div>
    <div class="body flush">
      <div class="viewfinder" id="vf">
        <video id="cam" playsinline muted hidden></video>
        <div class="frame"><i></i><i></i><i></i><i></i></div>
        <div class="laser"></div>
        <div class="hint" id="hint" role="status"><b>Đang mở camera…</b></div>
      </div>
      <div id="scanMsg"></div>
      <div class="row">
        <button class="btn ghost" id="torch" hidden>Bật đèn</button>
        <button class="btn ghost" id="retry" hidden>Mở camera</button>
        <label class="btn ghost" for="qrFile">Chọn ảnh QR</label>
      </div>
      <input type="file" id="qrFile" accept="image/*" hidden>
      <div class="divider">hoặc nhập mã trên trụ</div>
      <form class="inline" id="manual">
        <input name="code" placeholder="STN_001:1" aria-label="Mã trụ" autocomplete="off" autocapitalize="characters">
        <button class="btn sm" type="submit">Kết nối</button>
      </form>
      <a class="btn ghost" href="#/stations">${icon('pin', 20)} Chọn trạm từ danh sách</a>
    </div>`);

  const video = $('#cam');
  const canvas = document.createElement('canvas');
  const paint = canvas.getContext('2d', { willReadFrequently: true });
  let stream = null;
  let timer = null;
  let starting = false;
  let rejected = null; // mã lạ vừa báo, để không báo lại liên tục

  function open(text) {
    const m = QR_RE.exec(text.trim());
    if (!m) return false;
    stop();
    $('#vf').classList.add('found');
    buzz([30, 40, 30]);
    go(`#/connector/${m[1].toUpperCase()}/${Number(m[2])}`);
    return true;
  }
  const refuse = (text) => { $('#scanMsg').innerHTML = errorBox(`“${text.slice(0, 60)}” không phải mã trụ WT Charge.`); };

  function read(source, w0, h0, side) {
    const scale = Math.min(1, side / Math.max(w0, h0));
    const w = Math.max(1, Math.round(w0 * scale));
    const h = Math.max(1, Math.round(h0 * scale));
    canvas.width = w;
    canvas.height = h;
    paint.fillStyle = '#fff';
    paint.fillRect(0, 0, w, h);
    paint.drawImage(source, 0, 0, w, h);
    return window.jsQR(paint.getImageData(0, 0, w, h).data, w, h, { inversionAttempts: 'attemptBoth' })?.data || null;
  }

  function stop() {
    clearTimeout(timer);
    stream?.getTracks().forEach((t) => t.stop());
    stream = null;
    video.srcObject = null;
    video.hidden = true;
  }

  function loop() {
    if (!stream) return;
    if (video.readyState >= 2 && video.videoWidth) {
      const text = read(video, video.videoWidth, video.videoHeight, 720);
      if (text && open(text)) return;
      if (text && text !== rejected) { rejected = text; refuse(text); }
    }
    timer = setTimeout(loop, 150);
  }

  async function start() {
    if (stream || starting) return;
    $('#retry').hidden = true;
    if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
      $('#hint').innerHTML = '<b>Chưa dùng được camera</b>App cần mở bằng HTTPS. Bạn vẫn có thể chọn ảnh hoặc nhập mã.';
      return;
    }
    starting = true;
    try {
      const s = await navigator.mediaDevices.getUserMedia({ audio: false, video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 } } });
      if (!ctx.alive() || document.hidden) { s.getTracks().forEach((t) => t.stop()); return; }
      stream = s;
      video.srcObject = s;
      video.hidden = false;
      await video.play();
      $('#hint').innerHTML = '';
      const track = s.getVideoTracks()[0];
      const torch = $('#torch');
      torch.hidden = !track.getCapabilities?.().torch;
      let on = false;
      torch.onclick = async () => {
        try {
          await track.applyConstraints({ advanced: [{ torch: !on }] });
          on = !on;
          torch.textContent = on ? 'Tắt đèn' : 'Bật đèn';
        } catch { toast('Máy này không bật được đèn.', true); }
      };
      loop();
    } catch (e) {
      if (!ctx.alive()) return;
      stop();
      const text = {
        NotAllowedError: 'Bạn chưa cho phép dùng camera. Hãy cho phép trong cài đặt trình duyệt.',
        NotFoundError: 'Máy này không có camera.',
        NotReadableError: 'Camera đang được ứng dụng khác dùng.',
      }[e.name] || 'Không mở được camera.';
      $('#hint').innerHTML = `<b>${text}</b>Bạn vẫn có thể chọn ảnh hoặc nhập mã.`;
      $('#retry').hidden = false;
    } finally { starting = false; }
  }

  const onVisible = () => (document.hidden ? stop() : start());
  document.addEventListener('visibilitychange', onVisible);
  ctx.onLeave(() => { document.removeEventListener('visibilitychange', onVisible); stop(); });

  $('#retry').addEventListener('click', start);
  $('#qrFile').addEventListener('change', async (e) => {
    const file = e.target.files[0];
    if (!file) return;
    $('#scanMsg').innerHTML = '';
    const url = URL.createObjectURL(file);
    try {
      const img = new Image();
      img.src = url;
      await img.decode();
      let text = null;
      for (const side of [1000, 700, 1600, 450]) text ||= read(img, img.naturalWidth, img.naturalHeight, side);
      if (!ctx.alive()) return;
      if (!text) $('#scanMsg').innerHTML = errorBox('Không tìm thấy mã QR trong ảnh. Hãy chụp gần hơn và đủ sáng.');
      else if (!open(text)) refuse(text);
    } catch {
      if (ctx.alive()) $('#scanMsg').innerHTML = errorBox('Không đọc được ảnh này.');
    } finally {
      URL.revokeObjectURL(url);
      e.target.value = '';
    }
  });
  $('#manual').addEventListener('submit', (e) => {
    e.preventDefault();
    let text = e.target.elements.code.value.trim().toUpperCase();
    if (!text.startsWith('WTC:')) text = 'WTC:' + text;
    if (!open(text)) $('#scanMsg').innerHTML = errorBox('Mã trụ có dạng STN_001:1 (mã trạm và số cổng).');
  });

  start();
}
