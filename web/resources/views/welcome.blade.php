{{--
    Trang chủ tạm (giai đoạn 0).
    Mục nào đã có trang thì hiện liên kết, chưa có thì ghi "Sắp ra mắt" để tránh lỗi 404.
--}}
@extends('layouts.app')

@php
    $features = [
        [
            'title' => 'Gói sạc trả trước',
            'route' => 'packages.index',
            'link' => 'Xem gói sạc',
            'text' => 'Mua gói theo kWh, theo dõi số kWh còn lại và hạn dùng của từng gói.',
            'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
        ],
        [
            'title' => 'Bản đồ trạm sạc',
            'route' => 'stations.index',
            'link' => 'Xem bản đồ',
            'text' => 'Xem 100 trạm trên cả nước và tìm trạm gần nhất còn cổng trống.',
            'icon' => 'M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z',
        ],
        [
            'title' => 'Lịch trình chuyến đi',
            'route' => 'trip-planner',
            'link' => 'Lập lịch trình',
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

@section('full')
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
                @if (auth()->guest())
                    <x-button :href="route('register')">Tạo tài khoản</x-button>
                @elseif (auth()->user()->role !== 'admin')
                    <x-button :href="route('my-packages')">Gói của tôi</x-button>
                @endif
                <x-button href="#cach-hoat-dong" variant="secondary">Xem cách hoạt động</x-button>
            </div>
        </div>
    </section>

    {{-- TÍNH NĂNG --}}
    <section class="max-w-6xl mx-auto px-4 sm:px-6 py-12 sm:py-16">
        <h2 class="text-2xl sm:text-3xl font-bold tracking-tight text-brand">Mọi thứ cho một chuyến đi</h2>
        <div class="mt-6 grid gap-4 md:grid-cols-3">
            @foreach ($features as $feature)
                @php
                    $ready = Route::has($feature['route']);
                @endphp
                <x-card>
                    <div class="flex items-center justify-between gap-3">
                        <span class="w-11 h-11 rounded-xl bg-blue-50 text-brand flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $feature['icon'] }}"/>
                            </svg>
                        </span>
                        @unless ($ready)
                            <x-badge color="orange">Sắp ra mắt</x-badge>
                        @endunless
                    </div>
                    <h3 class="mt-4 text-lg font-bold text-slate-900">{{ $feature['title'] }}</h3>
                    <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">{{ $feature['text'] }}</p>
                    @if ($ready)
                        <a href="{{ route($feature['route']) }}" class="mt-3 inline-block text-sm font-semibold text-brand hover:underline">{{ $feature['link'] }}</a>
                    @endif
                </x-card>
            @endforeach
        </div>
    </section>

    {{-- CÁCH HOẠT ĐỘNG --}}
    <section id="cach-hoat-dong" class="scroll-mt-16 bg-white border-t border-slate-200">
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
@endsection
