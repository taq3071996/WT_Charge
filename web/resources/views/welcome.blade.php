{{--
    Trang chủ tạm (giai đoạn 0).
    Header và footer sẽ được tách sang layouts/ khi làm layout chung ở giai đoạn 2.
    Mục nào chưa có trang thì ghi "Sắp ra mắt", không đặt liên kết để tránh lỗi 404.
--}}
@php
    $features = [
        [
            'title' => 'Gói sạc trả trước',
            'text' => 'Mua gói theo kWh, theo dõi số kWh còn lại và hạn dùng của từng gói.',
            'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
        ],
        [
            'title' => 'Bản đồ trạm sạc',
            'text' => 'Xem 100 trạm trên cả nước và tìm trạm gần nhất còn cổng trống.',
            'icon' => 'M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z',
        ],
        [
            'title' => 'Lịch trình chuyến đi',
            'text' => 'Biết trước cần dừng sạc ở đâu, mất bao lâu và tốn bao nhiêu kWh.',
            'icon' => 'M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7',
        ],
    ];

    $steps = [
        ['title' => 'Lập lịch trình', 'text' => 'Nhập điểm đi, điểm đến và mức pin hiện tại.'],
        ['title' => 'Chọn gói phù hợp', 'text' => 'Nhận gợi ý gói đủ số kWh cho chuyến đi.'],
        ['title' => 'Mua gói', 'text' => 'Đặt hàng, số kWh được cộng vào tài khoản.'],
        ['title' => 'Quét QR và sạc', 'text' => 'Số kWh đã sạc được trừ vào gói của bạn.'],
    ];
@endphp
<!DOCTYPE html>
<html lang="vi" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WT Charge - Gói sạc và lịch trình cho xe điện</title>
    <meta name="description" content="Mua gói sạc xe điện trả trước theo kWh, tìm trạm sạc và lập lịch trình cho chuyến đi.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-surface text-slate-800 antialiased">

    {{-- HEADER --}}
    <header class="bg-brand text-white sticky top-0 z-30">
        <div class="max-w-6xl mx-auto h-16 px-4 sm:px-6 flex items-center justify-between gap-3">
            <a href="/" class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-accent flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-brand" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M13 2L4.09 12.63a1 1 0 00.78 1.62H11l-1 7.75 8.91-10.63a1 1 0 00-.78-1.62H13l0-7.75z"/>
                    </svg>
                </span>
                <span class="text-lg sm:text-xl font-bold tracking-tight whitespace-nowrap">WT Charge</span>
            </a>

            <nav class="flex items-center gap-1 sm:gap-2 text-sm font-semibold whitespace-nowrap" aria-label="Tài khoản">
                <a href="{{ route('login') }}" class="px-2.5 sm:px-3 py-2 rounded-lg hover:bg-white/10 transition">Đăng nhập</a>
                <a href="{{ route('register') }}" class="px-3 sm:px-4 py-2 rounded-lg bg-accent text-slate-900 hover:opacity-90 transition">Đăng ký</a>
            </nav>
        </div>
    </header>

    <main class="flex-1">
        {{-- GIỚI THIỆU --}}
        <section class="bg-brand text-white">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 pt-12 pb-16 sm:pt-20 sm:pb-24">
                <h1 class="max-w-3xl text-balance text-3xl sm:text-5xl font-extrabold tracking-tight leading-tight sm:leading-tight">
                    Đi xa bằng xe điện, biết trước sạc ở đâu
                </h1>
                <p class="mt-5 max-w-2xl text-base sm:text-lg text-blue-100 leading-relaxed">
                    Mua gói sạc trả trước theo kWh, tìm trạm gần nhất và lập lịch trình cho cả chuyến đi.
                </p>
                <div class="mt-8 flex flex-col sm:flex-row gap-3">
                    <a href="{{ route('register') }}" class="px-6 py-3 rounded-lg bg-accent text-slate-900 text-center font-semibold hover:opacity-90 transition">
                        Tạo tài khoản
                    </a>
                    <a href="#cach-hoat-dong" class="px-6 py-3 rounded-lg border border-white/40 text-center font-semibold hover:bg-white/10 transition">
                        Xem cách hoạt động
                    </a>
                </div>
            </div>
        </section>

        {{-- TÍNH NĂNG --}}
        <section class="max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16">
            <h2 class="text-2xl sm:text-3xl font-bold tracking-tight text-brand">Mọi thứ cho một chuyến đi</h2>
            <div class="mt-6 grid gap-4 md:grid-cols-3">
                @foreach ($features as $feature)
                    <article class="bg-white border border-slate-200 rounded-2xl p-6">
                        <div class="flex items-center justify-between gap-3">
                            <span class="w-11 h-11 rounded-xl bg-blue-50 text-brand flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $feature['icon'] }}"/>
                                </svg>
                            </span>
                            <span class="px-2.5 py-1 rounded-full bg-orange-50 text-orange-800 text-xs font-semibold">Sắp ra mắt</span>
                        </div>
                        <h3 class="mt-4 text-lg font-bold text-slate-900">{{ $feature['title'] }}</h3>
                        <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">{{ $feature['text'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        {{-- CÁCH HOẠT ĐỘNG --}}
        <section id="cach-hoat-dong" class="scroll-mt-16 bg-white border-y border-slate-200">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16">
                <h2 class="text-2xl sm:text-3xl font-bold tracking-tight text-brand">Cách hoạt động</h2>
                <ol class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($steps as $step)
                        <li class="flex gap-4 lg:block">
                            <span class="w-9 h-9 rounded-full bg-brand text-white font-bold flex items-center justify-center shrink-0">{{ $loop->iteration }}</span>
                            <div class="lg:mt-4">
                                <h3 class="font-bold text-slate-900">{{ $step['title'] }}</h3>
                                <p class="mt-1 text-sm text-slate-600 leading-relaxed">{{ $step['text'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    </main>

    {{-- FOOTER --}}
    <footer class="max-w-6xl w-full mx-auto px-4 sm:px-6 py-8 text-sm text-slate-600">
        <p class="font-semibold text-slate-800">© 2026 WT Charge</p>
        <p class="mt-1">Sản phẩm nghiên cứu của sinh viên UEH. Trạm sạc là dữ liệu mô phỏng, thanh toán chỉ chạy thử nghiệm.</p>
    </footer>

</body>
</html>
