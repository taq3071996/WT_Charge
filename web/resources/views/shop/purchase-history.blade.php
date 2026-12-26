@use('App\Models\Order')
@use('App\Support\Format')
@extends('layouts.app')
@section('title', 'Lịch sử mua')

@php
    $statuses = [
        Order::PENDING => ['orange', 'Chờ thanh toán'],
        Order::PAID => ['green', 'Hoàn thành'],
        Order::CANCELLED => ['red', 'Đã hủy'],
    ];
    $hasDetail = Route::has('orders.show');
@endphp

@section('content')
    <h1 class="text-3xl font-bold tracking-tight text-brand">Lịch sử mua</h1>

    @if ($orders->total() === 0)
        <x-card class="mt-6 text-center">
            <p class="text-lg font-bold text-slate-900">Bạn chưa có đơn hàng nào</p>
            <p class="mt-1 text-slate-600">Đơn hàng sẽ hiện ở đây sau khi bạn đặt mua gói.</p>
            <x-button :href="Route::has('packages.index') ? route('packages.index') : url('/')" class="mt-5">Xem gói sạc</x-button>
        </x-card>
    @else
        <p class="mt-1 text-slate-600">{{ $orders->total() }} đơn hàng, mới nhất ở trên.</p>

        {{-- Điện thoại: mỗi đơn một thẻ. Máy tính: mỗi đơn một hàng. --}}
        <div class="mt-6 lg:overflow-hidden lg:rounded-2xl lg:border lg:border-slate-200 lg:bg-white">
            <div class="hidden gap-4 bg-slate-100 px-6 py-3 text-sm font-semibold text-slate-600 lg:grid lg:grid-cols-12" aria-hidden="true">
                <span class="col-span-2">Mã đơn</span>
                <span class="col-span-2">Ngày mua</span>
                <span class="col-span-2">Gói</span>
                <span>kWh</span>
                <span class="col-span-2">Tổng tiền</span>
                <span class="col-span-3">Trạng thái</span>
            </div>
            <ul class="space-y-4 lg:space-y-0 lg:divide-y lg:divide-slate-200">
                @foreach ($orders as $order)
                    @php([$color, $label] = $statuses[$order->status] ?? ['gray', $order->status])
                    <li class="grid grid-cols-2 items-center gap-x-4 gap-y-2 rounded-2xl border border-slate-200 bg-white p-6 text-sm lg:grid-cols-12 lg:rounded-none lg:border-0 lg:py-4">
                        <span class="text-base font-bold text-brand lg:col-span-2 lg:text-sm">{{ $order->code }}</span>
                        <span class="order-3 col-span-2 text-slate-600 lg:order-none">{{ $order->created_at->format('d/m/Y') }}</span>
                        <span class="order-2 col-span-2 text-base lg:order-none lg:text-sm">
                            @foreach ($order->items as $item)
                                <span class="block">{{ $item->package_name }} × {{ $item->quantity }}</span>
                            @endforeach
                        </span>
                        <span class="order-4 text-slate-600 lg:order-none lg:text-slate-800">{{ Format::kwh($order->total_kwh) }}</span>
                        <span class="order-5 text-right text-lg font-bold text-slate-900 lg:order-none lg:col-span-2 lg:text-left lg:text-sm">{{ Format::money($order->total_amount) }}</span>
                        <span class="order-1 text-right lg:order-none lg:col-span-1 lg:text-left"><x-badge :color="$color">{{ $label }}</x-badge></span>
                        @if ($hasDetail)
                            <span class="order-6 col-span-2 text-right lg:order-none">
                                @if ($order->status === Order::PENDING)
                                    <x-button :href="route('orders.show', $order)" size="sm" :aria-label="'Thanh toán đơn '.$order->code">Thanh toán</x-button>
                                @else
                                    <x-button :href="route('orders.show', $order)" variant="secondary" size="sm" :aria-label="'Chi tiết đơn '.$order->code">Chi tiết</x-button>
                                @endif
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>

        @if ($orders->hasPages())
            <nav class="mt-6 flex items-center justify-between gap-4 text-sm" aria-label="Phân trang">
                <span>Trang {{ $orders->currentPage() }} / {{ $orders->lastPage() }}</span>
                <span class="flex gap-2">
                    @if (! $orders->onFirstPage())
                        <x-button :href="$orders->previousPageUrl()" variant="secondary" size="sm">Trang trước</x-button>
                    @endif
                    @if ($orders->hasMorePages())
                        <x-button :href="$orders->nextPageUrl()" variant="secondary" size="sm">Trang sau</x-button>
                    @endif
                </span>
            </nav>
        @endif
    @endif
@endsection
