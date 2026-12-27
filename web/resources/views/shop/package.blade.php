@use('App\Support\Format')
@extends('layouts.app')
@section('title', 'Gói '.$package->name)

@section('content')
    <a href="{{ route('packages.index') }}" class="text-sm font-semibold text-brand hover:underline">← Tất cả gói sạc</a>

    <div class="mt-4 grid gap-6 lg:grid-cols-3 lg:items-start">
        <div class="lg:col-span-2 space-y-6">
            <x-card>
                <h1 class="text-3xl font-bold tracking-tight text-brand">Gói {{ $package->name }}</h1>
                @if ($package->description)
                    <p class="mt-1 text-slate-600">{{ $package->description }}</p>
                @endif
                <p class="mt-6 text-5xl font-bold text-slate-900">{{ Format::kwh($package->kwh) }}</p>

                <dl class="mt-6 grid gap-4 border-t border-slate-200 pt-6 sm:grid-cols-3">
                    <div>
                        <dt class="text-sm text-slate-600">Hạn dùng</dt>
                        <dd class="mt-1 font-bold text-slate-900">{{ $package->validity_days }} ngày từ khi mua</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-slate-600">Giá mỗi kWh</dt>
                        <dd class="mt-1 font-bold text-slate-900">{{ Format::money($package->price / $package->kwh) }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-slate-600">Đi được khoảng</dt>
                        <dd class="mt-1 font-bold text-slate-900">{{ number_format($rangeKm, 0, ',', '.') }} km</dd>
                    </div>
                </dl>
                <p class="mt-4 text-sm text-slate-600">Quãng đường ước tính cho xe tiêu hao {{ $consumption }} kWh/100 km.</p>
            </x-card>

            <x-card>
                <h2 class="text-lg font-bold text-slate-900">Cách sử dụng</h2>
                <ul class="mt-3 list-disc space-y-2 pl-5 text-slate-700">
                    <li>Số kWh được cộng vào tài khoản sau khi thanh toán.</li>
                    <li>Quét mã QR tại trạm để sạc, số kWh đã sạc được trừ vào gói.</li>
                    <li>Nếu có nhiều gói, gói sắp hết hạn được trừ trước.</li>
                </ul>
            </x-card>
        </div>

        <x-card>
            <p class="text-sm text-slate-600">Giá gói</p>
            <p class="text-3xl font-bold text-slate-900">{{ Format::money($package->price) }}</p>
            @if (auth()->user()?->role !== 'admin')
                <form method="POST" action="{{ route('cart.store') }}" class="mt-5 space-y-5">
                    @csrf
                    <input type="hidden" name="package_id" value="{{ $package->id }}">
                    <x-input name="quantity" type="number" label="Số lượng" value="1" min="1" :max="\App\Services\Shop\Cart::MAX_QUANTITY" required />
                    <x-button type="submit" class="w-full">Thêm vào giỏ</x-button>
                </form>
            @endif
        </x-card>
    </div>
@endsection
