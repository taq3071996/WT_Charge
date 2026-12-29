{{--
    Đường dẫn "Trang chủ › Gói sạc › Gói Khởi đầu". Layout chung tự hiện ở mọi trang trừ trang chủ.
    <x-breadcrumb current="Gói Khởi đầu" />

    Mục cuối là tiêu đề trang. Trang con khai báo các trang cha ở $parents theo tên route;
    trang chưa khai báo thì hiện "Trang chủ › tiêu đề trang".
--}}
@props(['current'])

@php
    $parents = [
        'packages.show' => ['packages.index' => 'Gói sạc'],
        'checkout.show' => ['cart.index' => 'Giỏ hàng'],
        'orders.show' => ['purchase-history' => 'Lịch sử mua'],
        'trip-planner.result' => ['trip-planner' => 'Lịch trình'],
        'trip-planner.history' => ['trip-planner' => 'Lịch trình'],
        'trip-planner.detail' => ['trip-planner' => 'Lịch trình', 'trip-planner.history' => 'Lịch sử chuyến đi'],
    ][Route::currentRouteName()] ?? [];
@endphp

<nav aria-label="Breadcrumb" {{ $attributes->merge(['class' => 'text-sm text-slate-600']) }}>
    <ol class="flex flex-wrap items-center gap-x-2 gap-y-1">
        <li><a href="{{ url('/') }}" class="hover:text-brand hover:underline">Trang chủ</a></li>
        @foreach ($parents as $route => $label)
            <li class="flex gap-x-2"><span aria-hidden="true">›</span><a href="{{ route($route) }}" class="hover:text-brand hover:underline">{{ $label }}</a></li>
        @endforeach
        <li class="flex min-w-0 gap-x-2"><span aria-hidden="true">›</span><span aria-current="page" class="min-w-0 break-words font-semibold text-slate-800">{{ $current }}</span></li>
    </ol>
</nav>
