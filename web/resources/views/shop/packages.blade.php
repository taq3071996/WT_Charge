@use('App\Support\Format')
@extends('layouts.app')
@section('title', 'Gói sạc')

@section('content')
    <h1 class="text-3xl font-bold tracking-tight text-brand">Gói sạc</h1>
    <p class="mt-1 text-slate-600">Mua trước số kWh bạn cần, dùng dần tại mọi trạm WT Charge.</p>

    {{-- Gợi ý khi khách đến từ trang lịch trình --}}
    @if ($need)
        <div role="status" class="mt-6 rounded-2xl border border-blue-200 bg-blue-50 p-6">
            <p class="font-bold text-brand">Chuyến đi của bạn cần khoảng {{ Format::kwh($need) }}</p>
            @if ($suggested)
                <p class="mt-1">Gói nhỏ nhất đủ dùng là <strong>{{ $suggested->name }}</strong>: {{ Format::kwh($suggested->kwh) }}, giá {{ Format::money($suggested->price) }}.</p>
                <x-button :href="route('packages.show', $suggested->id)" size="sm" class="mt-4">Xem gói {{ $suggested->name }}</x-button>
            @else
                <p class="mt-1">Chưa có gói nào đủ cho cả chuyến. Bạn có thể mua nhiều gói, số kWh được cộng dồn.</p>
            @endif
        </div>
    @endif

    <x-card class="mt-6">
        <form method="GET" action="{{ route('packages.index') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @if ($need)
                <input type="hidden" name="need" value="{{ $need }}">
            @endif
            <x-select name="kwh" label="Số kWh" :options="$options['kwh']" :value="$selected['kwh']" placeholder="Tất cả" />
            <x-select name="price" label="Giá" :options="$options['price']" :value="$selected['price']" placeholder="Tất cả" />
            <x-select name="days" label="Hạn dùng" :options="$options['days']" :value="$selected['days']" placeholder="Tất cả" />
            <x-select name="sort" label="Sắp xếp" :options="$sorts" :value="$sort" />
            <div class="flex gap-2 sm:col-span-2 lg:col-span-4">
                <x-button type="submit" size="sm">Lọc</x-button>
                <x-button :href="route('packages.index', array_filter(['need' => $need]))" variant="secondary" size="sm">Xóa lọc</x-button>
            </div>
        </form>
    </x-card>

    <p class="mt-6 text-sm text-slate-600">{{ $packages->count() }} gói phù hợp</p>

    @if ($packages->isEmpty())
        <x-card class="mt-3 text-center">
            <p class="text-lg font-bold text-slate-900">Không có gói nào khớp</p>
            <p class="mt-1 text-slate-600">Hãy bỏ bớt điều kiện lọc.</p>
        </x-card>
    @endif

    <div class="mt-3 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($packages as $package)
            <x-card class="flex flex-col">
                <div class="flex items-start justify-between gap-3">
                    <h2 class="text-lg font-bold text-slate-900">{{ $package->name }}</h2>
                    @if ($suggested?->is($package))
                        <x-badge color="blue">Gợi ý</x-badge>
                    @endif
                </div>
                <p class="text-sm text-slate-600">{{ $package->description }}</p>
                <p class="mt-4 text-4xl font-bold text-brand">{{ Format::kwh($package->kwh) }}</p>
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-600">Hạn dùng</dt><dd class="font-semibold">{{ $package->validity_days }} ngày</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-600">Giá mỗi kWh</dt><dd class="font-semibold">{{ Format::money($package->price / $package->kwh) }}</dd></div>
                </dl>
                <div class="mt-auto pt-4">
                    <p class="border-t border-slate-200 pt-4 text-2xl font-bold text-slate-900">{{ Format::money($package->price) }}</p>
                    @if (auth()->user()?->role !== 'admin')
                        <form method="POST" action="{{ route('cart.store') }}" class="mt-4">
                            @csrf
                            <input type="hidden" name="package_id" value="{{ $package->id }}">
                            <input type="hidden" name="quantity" value="1">
                            <x-button type="submit" class="w-full" :aria-label="'Thêm gói '.$package->name.' vào giỏ'">Thêm vào giỏ</x-button>
                        </form>
                    @endif
                    <x-button :href="route('packages.show', $package->id)" variant="secondary" class="mt-2 w-full" :aria-label="'Xem chi tiết gói '.$package->name">Xem chi tiết</x-button>
                </div>
            </x-card>
        @endforeach
    </div>
@endsection
