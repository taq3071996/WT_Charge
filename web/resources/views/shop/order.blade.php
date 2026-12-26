@use('App\Models\Order')
@use('App\Support\Format')
@extends('layouts.app')
@section('title', 'Đơn hàng '.$order->code)

@section('content')
    <a href="{{ route('purchase-history') }}" class="text-sm font-semibold text-brand hover:underline">← Lịch sử mua</a>
    <div class="mt-2 flex flex-wrap items-center gap-3">
        <h1 class="text-3xl font-bold tracking-tight text-brand">Đơn hàng {{ $order->code }}</h1>
        <x-order-status :status="$order->status" />
    </div>
    <p class="mt-1 text-slate-600">Đặt ngày {{ Format::date($order->created_at) }}</p>

    <div class="mt-6 grid gap-6 lg:grid-cols-3 lg:items-start">
        <x-card class="lg:col-span-2">
            <h2 class="text-lg font-bold text-slate-900">Các gói đã đặt</h2>
            <ul class="mt-4 space-y-3 text-sm">
                @foreach ($order->items as $item)
                    <li class="flex justify-between gap-4">
                        <span>{{ $item->package_name }} × {{ $item->quantity }}<span class="block text-slate-600">{{ Format::kwh($item->unit_kwh * $item->quantity) }} · Hạn {{ $item->validity_days }} ngày</span></span>
                        <span class="whitespace-nowrap">{{ Format::money($item->line_total) }}</span>
                    </li>
                @endforeach
            </ul>
            <dl class="mt-4 space-y-3 border-t border-slate-200 pt-4 text-sm">
                <div class="flex justify-between"><dt class="text-slate-600">Tổng số kWh</dt><dd>{{ Format::kwh($order->total_kwh) }}</dd></div>
                <div class="flex justify-between text-lg font-bold text-slate-900"><dt>Tổng tiền</dt><dd>{{ Format::money($order->total_amount) }}</dd></div>
            </dl>
        </x-card>

        <div class="space-y-6">
            <x-card>
                <h2 class="text-lg font-bold text-slate-900">Người mua</h2>
                <p class="mt-3">{{ $order->customer_name }}</p>
                <p class="text-sm text-slate-600">{{ $order->customer_phone }}</p>
                <p class="break-words text-sm text-slate-600">{{ $order->customer_email }}</p>
            </x-card>

            @if ($order->status === Order::PENDING)
                <x-card>
                    <h2 class="text-lg font-bold text-slate-900">Đơn chưa thanh toán</h2>
                    <form method="POST" action="{{ route('orders.pay', $order) }}" class="mt-4">
                        @csrf
                        <x-button type="submit" class="w-full" :disabled="! $canPay">Thanh toán thử nghiệm</x-button>
                    </form>
                    <form method="POST" action="{{ route('orders.cancel', $order) }}" class="mt-2" onsubmit="return confirm('Hủy đơn hàng này?')">
                        @csrf
                        <x-button type="submit" variant="secondary" class="w-full">Hủy đơn</x-button>
                    </form>
                </x-card>
            @elseif ($order->status === Order::PAID)
                <x-button :href="route('my-packages')" class="w-full">Xem gói của tôi</x-button>
            @endif
        </div>
    </div>
@endsection
