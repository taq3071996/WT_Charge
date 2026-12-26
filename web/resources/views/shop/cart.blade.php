@use('App\Support\Format')
@extends('layouts.app')
@section('title', 'Giỏ hàng')

@section('content')
    <h1 class="text-3xl font-bold tracking-tight text-brand">Giỏ hàng</h1>

    @if ($hasRemoved)
        <p role="status" class="mt-4 rounded-lg border border-orange-200 bg-orange-50 px-4 py-3 text-sm font-medium text-orange-800">
            Có gói đã ngừng bán nên được bỏ khỏi giỏ.
        </p>
    @endif

    @if ($lines->isEmpty())
        <x-card class="mt-6 text-center">
            <p class="text-lg font-bold text-slate-900">Giỏ hàng đang trống</p>
            <p class="mt-1 text-slate-600">Chọn một gói sạc để bắt đầu.</p>
            <x-button :href="Route::has('packages.index') ? route('packages.index') : url('/')" class="mt-5">Xem gói sạc</x-button>
        </x-card>
    @else
        <div class="mt-6 grid gap-6 lg:grid-cols-3 lg:items-start">
            <div class="space-y-4 lg:col-span-2">
                @foreach ($lines as ['package' => $package, 'quantity' => $quantity, 'total' => $total])
                    <x-card>
                        <div class="flex justify-between gap-4">
                            <div>
                                <h2 class="text-lg font-bold text-slate-900">
                                    <a href="{{ route('packages.show', $package->id) }}" class="hover:underline">{{ $package->name }}</a>
                                </h2>
                                <p class="text-sm text-slate-600">{{ Format::kwh($package->kwh) }} · Hạn {{ $package->validity_days }} ngày</p>
                                <p class="text-sm text-slate-600">{{ Format::money($package->price) }} / gói</p>
                            </div>
                            <p class="whitespace-nowrap text-lg font-bold text-slate-900">{{ Format::money($total) }}</p>
                        </div>

                        <div class="mt-4 flex items-end justify-between gap-4">
                            <form method="POST" action="{{ route('cart.update', $package->id) }}" class="flex items-end gap-2">
                                @csrf
                                @method('PATCH')
                                <div class="w-20">
                                    <x-input name="quantity" :id="'quantity-'.$package->id" type="number" label="Số lượng" :value="$quantity" min="1" :max="$max" required />
                                </div>
                                <x-button type="submit" variant="secondary" size="sm">Cập nhật</x-button>
                            </form>
                            <form method="POST" action="{{ route('cart.destroy', $package->id) }}">
                                @csrf
                                @method('DELETE')
                                <x-button type="submit" variant="secondary" size="sm" :aria-label="'Xóa gói '.$package->name">Xóa</x-button>
                            </form>
                        </div>
                    </x-card>
                @endforeach
            </div>

            <x-card>
                <h2 class="text-lg font-bold text-slate-900">Tóm tắt</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-600">Số gói</dt><dd>{{ $lines->sum('quantity') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-600">Tổng số kWh</dt><dd>{{ Format::kwh($lines->sum(fn ($line) => $line['package']->kwh * $line['quantity'])) }}</dd></div>
                    <div class="flex justify-between border-t border-slate-200 pt-3 text-lg font-bold text-slate-900"><dt>Tổng tiền</dt><dd>{{ Format::money($lines->sum('total')) }}</dd></div>
                </dl>
                @if (Route::has('checkout.show'))
                    <x-button :href="route('checkout.show')" class="mt-5 w-full">Đặt hàng</x-button>
                @else
                    <x-button class="mt-5 w-full" disabled>Đặt hàng (sắp có)</x-button>
                @endif
            </x-card>
        </div>
    @endif
@endsection
