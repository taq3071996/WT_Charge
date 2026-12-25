{{-- Khung tạm cho các trang của phần đơn hàng, không cần build Vite.
     Khi layout chung của Tài có trên main thì đổi @extends sang layout đó. --}}
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - WT Charge</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Figtree, system-ui, sans-serif; margin: 0; background: #f5f7fa; color: #0f172a; line-height: 1.5; }
        header { background: #0123a1; }
        header div { max-width: 1080px; margin: 0 auto; padding: 14px 16px; display: flex; gap: 20px; align-items: center; }
        header a { color: #fff; text-decoration: none; }
        main { max-width: 1080px; margin: 0 auto; padding: 24px 16px 40px; }
        h1 { color: #0123a1; font-size: 28px; margin: 0 0 4px; }
        h2 { font-size: 18px; margin: 0 0 12px; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 20px; }
        .grid { display: grid; gap: 16px; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); }
        .filters { display: grid; gap: 12px; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); align-items: end; margin: 16px 0; }
        .two { display: grid; gap: 16px; grid-template-columns: 2fr 1fr; align-items: start; margin-top: 16px; }
        label { display: block; font-size: 14px; font-weight: 500; color: #334155; margin-bottom: 4px; }
        input:not([type=radio]), select { width: 100%; padding: 10px 12px; font: inherit; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; }
        input:focus, select:focus { outline: 2px solid #0123a1; }
        .btn { display: inline-block; padding: 11px 20px; border: 1px solid transparent; border-radius: 8px; background: #ff8b26; color: #0f172a; font: inherit; font-weight: 600; text-decoration: none; text-align: center; cursor: pointer; }
        .btn:hover { background: #fdba74; }
        .btn[disabled] { opacity: .5; }
        .btn.alt { background: #fff; color: #0123a1; border-color: #cbd5e1; }
        .btn.wide { width: 100%; }
        .muted { color: #475569; font-size: 14px; }
        .kwh { color: #0123a1; font-size: 28px; font-weight: 700; margin: 8px 0; }
        .row { display: flex; justify-content: space-between; gap: 12px; padding: 4px 0; }
        .total { border-top: 1px solid #e2e8f0; margin-top: 8px; padding-top: 10px; font-size: 18px; font-weight: 700; }
        .badge { display: inline-block; border-radius: 99px; padding: 3px 10px; font-size: 12px; font-weight: 600; background: #eff6ff; color: #0123a1; }
        .badge.green { background: #ecfdf5; color: #065f46; } .badge.orange { background: #fff7ed; color: #9a3412; } .badge.red { background: #fef2f2; color: #991b1b; }
        .notice { border-radius: 12px; padding: 12px 16px; margin: 16px 0; background: #eff6ff; } .notice.ok { background: #ecfdf5; } .notice.bad { background: #fef2f2; }
        .option { display: flex; gap: 10px; border: 1px solid #cbd5e1; border-radius: 10px; padding: 12px; margin-bottom: 10px; cursor: pointer; }
        .option:has(input:checked) { border-color: #0123a1; background: #eff6ff; }
        .error { color: #b91c1c; font-size: 14px; margin-top: 4px; }
        footer { text-align: center; color: #475569; font-size: 14px; padding: 16px; }
        @media (max-width: 720px) { .two { grid-template-columns: 1fr; } h1 { font-size: 24px; } }
    </style>
</head>
<body>
<header><div><a href="/"><strong>⚡ WT Charge</strong></a><a href="{{ route('packages.index') }}">Gói sạc</a></div></header>
<main>
    @if (session('ok'))<div class="notice ok" role="status">{{ session('ok') }}</div>@endif
    @if (session('error'))<div class="notice bad" role="alert">{{ session('error') }}</div>@endif
    @yield('content')
</main>
<footer>Dữ liệu minh họa. Thanh toán chạy trên môi trường thử nghiệm, không trừ tiền thật.</footer>
</body>
</html>
