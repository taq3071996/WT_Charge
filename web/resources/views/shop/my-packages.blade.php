@use('App\Support\Format')
@extends('layouts.app')
@section('title', 'Gói của tôi')

@php
    $shopUrl = Route::has('packages.index') ? route('packages.index') : url('/');
@endphp

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-brand">Gói của tôi</h1>
            <p class="mt-1 text-slate-600">Gói sắp hết hạn được trừ trước.</p>
        </div>
        @if ($packages->isNotEmpty())
            <x-button :href="$shopUrl">Mua thêm gói</x-button>
        @endif
    </div>

    @if ($packages->isEmpty())
        <x-card class="mt-6 text-center">
            <p class="text-lg font-bold text-slate-900">Bạn chưa có gói nào</p>
            <p class="mt-1 text-slate-600">Gói sẽ hiện ở đây sau khi thanh toán xong.</p>
            <x-button :href="$shopUrl" class="mt-5">Xem gói sạc</x-button>
        </x-card>
    @else
        <x-card class="mt-6">
            <p class="text-sm text-slate-600">Tổng số kWh còn dùng được</p>
            <p class="mt-1 text-4xl font-bold text-slate-900 sm:text-5xl">{{ Format::kwh($remaining) }}</p>
        </x-card>

        <div class="mt-6 grid gap-4 md:grid-cols-2">
            @foreach ($packages as $package)
                @php
                    $expired = $package->expires_at->isPast();
                    $usable = ! $expired && $package->kwh_remaining > 0;
                    $percent = $package->kwh_total > 0 ? round($package->kwh_remaining / $package->kwh_total * 100) : 0;
                @endphp
                <x-card>
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-lg font-bold text-slate-900">{{ $package->orderItem->package_name }}</h2>
                        <x-badge :color="$usable ? 'green' : 'gray'">{{ $usable ? 'Còn hạn' : ($expired ? 'Hết hạn' : 'Đã dùng hết') }}</x-badge>
                    </div>
                    <p class="mt-3"><span class="text-2xl font-bold text-slate-900">{{ Format::kwh($package->kwh_remaining) }}</span> / {{ Format::kwh($package->kwh_total) }} còn lại</p>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-200" aria-hidden="true">
                        <div class="h-full rounded-full {{ $usable ? 'bg-brand' : 'bg-slate-400' }}" style="width: {{ $percent }}%"></div>
                    </div>
                    <dl class="mt-4 flex justify-between text-sm">
                        <div><dt class="text-slate-600">Ngày mua</dt><dd class="font-semibold">{{ $package->created_at->format('d/m/Y') }}</dd></div>
                        <div class="text-right"><dt class="text-slate-600">Hạn dùng</dt><dd class="font-semibold">{{ $package->expires_at->format('d/m/Y') }}</dd></div>
                    </dl>
                </x-card>
            @endforeach
        </div>
    @endif
@endsection
