{{--
    Layout chung cho các trang của khách.

    @extends('layouts.app')
    @section('title', 'Gói sạc')
    @section('content') ... @endsection

    content: nội dung nằm trong khung giữa trang, dùng cho hầu hết các trang.
    full: dùng thay cho content khi trang cần nền tràn hết chiều ngang, ví dụ trang chủ.
    Thông báo sau khi chuyển trang: redirect(...)->with('ok', '...') hoặc ->with('error', '...').
--}}
@php
    // Liên kết chỉ hiện khi trang đã có, nên phần nào chưa merge thì không gây lỗi 404.
    $isCustomer = auth()->check() && auth()->user()->role !== 'admin';
    $links = collect([
        ['label' => 'Gói sạc', 'route' => 'packages.index', 'group' => 'packages.*'],
        ['label' => 'Bản đồ trạm', 'route' => 'stations.index', 'group' => 'stations.*'],
        ['label' => 'Lịch trình', 'route' => 'trip-planner', 'group' => 'trip-planner*'],
        ...($isCustomer ? [
            ['label' => 'Gói của tôi', 'route' => 'my-packages', 'group' => 'my-packages'],
            ['label' => 'Lịch sử mua', 'route' => 'purchase-history', 'group' => 'purchase-history'],
        ] : []),
    ])->filter(fn ($link) => Route::has($link['route']))->map(fn ($link) => [
        'label' => $link['label'],
        'url' => route($link['route']),
        'active' => request()->routeIs($link['group']),
    ]);
@endphp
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

            {{-- Menu trên máy tính --}}
            <nav class="hidden lg:flex flex-1 items-center gap-1 pl-4 text-sm font-medium whitespace-nowrap" aria-label="Menu chính">
                @foreach ($links as $link)
                    <a href="{{ $link['url'] }}" @if ($link['active']) aria-current="page" @endif
                        class="px-3 py-2 rounded-lg hover:bg-white/10 transition {{ $link['active'] ? 'font-bold text-white' : 'text-blue-100' }}">{{ $link['label'] }}</a>
                @endforeach
            </nav>
            <div class="hidden lg:flex items-center gap-2 text-sm font-semibold whitespace-nowrap">
                @auth
                    <a href="{{ route('account') }}" class="px-3 py-2 rounded-lg hover:bg-white/10 transition">Tài khoản</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="px-3 py-2 rounded-lg hover:bg-white/10 transition">Đăng xuất</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="px-3 py-2 rounded-lg hover:bg-white/10 transition">Đăng nhập</a>
                    <x-button :href="route('register')" size="sm">Đăng ký</x-button>
                @endauth
            </div>

            {{-- Giỏ hàng, chỉ khách đã đăng nhập mới có --}}
            @if ($isCustomer)
                @php($cartCount = app(\App\Services\Shop\Cart::class)->count())
                <a href="{{ route('cart.index') }}" class="ml-auto flex items-center gap-1.5 rounded-lg px-2 py-2 hover:bg-white/10 transition lg:order-last" aria-label="Giỏ hàng, {{ $cartCount }} gói">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l2.4 12h10.8L20 7H6M9 20h.01M17 20h.01"/>
                    </svg>
                    <span class="min-w-5 rounded-full bg-accent px-1.5 text-center text-xs font-bold leading-5 text-slate-900">{{ $cartCount }}</span>
                </a>
            @endif

            {{-- Menu trên điện thoại: thẻ <details> tự đóng mở, không cần JavaScript --}}
            <details class="lg:hidden group">
                <summary class="list-none [&::-webkit-details-marker]:hidden p-2 -mr-2 rounded-lg cursor-pointer hover:bg-white/10" aria-label="Menu">
                    <svg class="w-6 h-6 group-open:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/>
                    </svg>
                    <svg class="w-6 h-6 hidden group-open:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/>
                    </svg>
                </summary>
                <nav class="absolute inset-x-0 top-16 border-t border-white/20 bg-brand px-4 py-3 shadow-lg" aria-label="Menu chính">
                    @foreach ($links as $link)
                        <a href="{{ $link['url'] }}" @if ($link['active']) aria-current="page" @endif
                            class="block rounded-lg px-3 py-3 hover:bg-white/10 {{ $link['active'] ? 'font-bold' : 'font-medium' }}">{{ $link['label'] }}</a>
                    @endforeach
                    @auth
                        <a href="{{ route('account') }}" class="block rounded-lg px-3 py-3 font-medium hover:bg-white/10">Tài khoản</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block w-full rounded-lg px-3 py-3 text-left font-medium hover:bg-white/10">Đăng xuất</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="block rounded-lg px-3 py-3 font-medium hover:bg-white/10">Đăng nhập</a>
                        <x-button :href="route('register')" size="sm" class="mt-2 w-full">Đăng ký</x-button>
                    @endauth
                </nav>
            </details>
        </div>
    </header>

    <main class="flex-1">
        {{-- Tiêu đề trang đã được Blade mã hóa ký tự đặc biệt, HtmlString để không mã hóa lần nữa --}}
        @if (! request()->is('/') && $__env->hasSection('title'))
            <div class="max-w-6xl mx-auto px-4 sm:px-6 pt-5">
                <x-breadcrumb :current="new \Illuminate\Support\HtmlString($__env->yieldContent('title'))" />
            </div>
        @endif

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
