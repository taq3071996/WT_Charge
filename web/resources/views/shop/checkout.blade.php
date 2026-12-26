@use('App\Support\Format')
@extends('layouts.app')
@section('title', 'Đặt hàng')

@section('content')
    <a href="{{ route('cart.index') }}" class="text-sm font-semibold text-brand hover:underline">← Giỏ hàng</a>
    <h1 class="mt-2 text-3xl font-bold tracking-tight text-brand">Đặt hàng</h1>

    {{-- Khóa nút sau khi bấm để không gửi hai lần --}}
    <form method="POST" action="{{ route('checkout.store') }}" class="mt-6 grid gap-6 lg:grid-cols-3 lg:items-start"
        onsubmit="this.querySelector('[type=submit]').disabled = true">
        @csrf
        <input type="hidden" name="total" value="{{ $lines->sum('total') }}">

        <div class="space-y-6 lg:col-span-2">
            <x-card>
                <h2 class="text-lg font-bold text-slate-900">Thông tin người mua</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <x-input name="name" label="Họ tên" :value="$user->name" maxlength="100" autocomplete="name" required />
                    <x-input name="phone" type="tel" label="Số điện thoại" :value="$user->phone" autocomplete="tel" required />
                    <div class="sm:col-span-2">
                        <x-input name="email" type="email" label="Email" :value="$user->email" autocomplete="email" required />
                    </div>
                </div>
            </x-card>

            <x-card>
                <h2 class="text-lg font-bold text-slate-900">Thanh toán</h2>
                @if ($canPay)
                    <div class="mt-4 rounded-lg border-2 border-brand bg-blue-50 p-4">
                        <p class="font-semibold text-slate-900">Thanh toán thử nghiệm</p>
                        <p class="text-sm text-slate-600">Không trừ tiền thật. Đơn hàng được xác nhận ngay.</p>
                    </div>
                @else
                    <p class="mt-4 text-red-700">Thanh toán đang tạm tắt. Vui lòng quay lại sau.</p>
                @endif
            </x-card>
        </div>

        <x-card>
            <h2 class="text-lg font-bold text-slate-900">Đơn hàng</h2>
            <ul class="mt-4 space-y-3 text-sm">
                @foreach ($lines as ['package' => $package, 'quantity' => $quantity, 'total' => $total])
                    <li class="flex justify-between gap-4">
                        <span>{{ $package->name }} × {{ $quantity }}<span class="block text-slate-600">{{ Format::kwh($package->kwh * $quantity) }} · Hạn {{ $package->validity_days }} ngày</span></span>
                        <span class="whitespace-nowrap">{{ Format::money($total) }}</span>
                    </li>
                @endforeach
            </ul>
            <dl class="mt-4 space-y-3 border-t border-slate-200 pt-4 text-sm">
                <div class="flex justify-between"><dt class="text-slate-600">Tổng số kWh</dt><dd>{{ Format::kwh($lines->sum(fn ($line) => $line['package']->kwh * $line['quantity'])) }}</dd></div>
                <div class="flex justify-between text-lg font-bold text-slate-900"><dt>Tổng tiền</dt><dd>{{ Format::money($lines->sum('total')) }}</dd></div>
            </dl>
            <x-button type="submit" class="mt-5 w-full" :disabled="! $canPay">Thanh toán {{ Format::money($lines->sum('total')) }}</x-button>
        </x-card>
    </form>
@endsection
