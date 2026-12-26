{{--
    Layout chung cho các trang của khách.

    @extends('layouts.app')
    @section('title', 'Gói sạc')
    @section('content') ... @endsection

    content: nội dung nằm trong khung giữa trang, dùng cho hầu hết các trang.
    full: dùng thay cho content khi trang cần nền tràn hết chiều ngang, ví dụ trang chủ.
    Thông báo sau khi chuyển trang: redirect(...)->with('ok', '...') hoặc ->with('error', '...').
--}}
<!DOCTYPE html>
<html lang="vi" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@hasSection('title')@yield('title') - WT Charge @else WT Charge - Gói sạc và lịch trình cho xe điện @endif</title>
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
                @auth
                    <a href="{{ route('account') }}" class="px-2.5 sm:px-3 py-2 rounded-lg hover:bg-white/10 transition">Tài khoản</a>
                @else
                    <a href="{{ route('login') }}" class="px-2.5 sm:px-3 py-2 rounded-lg hover:bg-white/10 transition">Đăng nhập</a>
                    <x-button :href="route('register')" size="sm">Đăng ký</x-button>
                @endauth
            </nav>
        </div>
    </header>

    <main class="flex-1">
        {{-- THÔNG BÁO --}}
        @if (session('ok') || session('error'))
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-4 space-y-3">
                @if (session('ok'))
                    <p role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('ok') }}</p>
                @endif
                @if (session('error'))
                    <p role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">{{ session('error') }}</p>
                @endif
            </div>
        @endif

        @hasSection('full')
            @yield('full')
        @else
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
                @yield('content')
            </div>
        @endif
    </main>

    {{-- FOOTER --}}
    <footer class="border-t border-slate-200">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-8 text-sm text-slate-600">
            <p class="font-semibold text-slate-800">© 2026 WT Charge</p>
            <p class="mt-1">Sản phẩm nghiên cứu của sinh viên UEH. Trạm sạc là dữ liệu mô phỏng, thanh toán chỉ chạy thử nghiệm.</p>
        </div>
    </footer>

</body>
</html>
