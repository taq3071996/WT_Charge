@extends('order.layout')
@section('title', 'Đặt hàng')
@section('content')
    @php($money = fn (int $amount) => number_format($amount, 0, ',', '.').'đ')
    <h1>Đặt hàng</h1>

    <form method="post" action="{{ route('checkout.store') }}" class="two" onsubmit="this.querySelector('#submit').disabled = true">
        @csrf
        <div style="display: grid; gap: 16px">
            <section class="card">
                <h2>Thông tin người mua</h2>
                @foreach (['name' => ['Họ tên', 'text', $user->name], 'phone' => ['Số điện thoại', 'tel', $user->phone], 'email' => ['Email', 'email', $user->email]] as $field => [$label, $type, $default])
                    <div style="margin-bottom: 12px">
                        <label for="{{ $field }}">{{ $label }}</label>
                        <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ old($field, $default) }}" required>
                        @error($field)<div class="error">{{ $message }}</div>@enderror
                    </div>
                @endforeach
            </section>
            <section class="card">
                <h2>Thanh toán</h2>
                @forelse ($methods as $key => [$label, $note])
                    <label class="option">
                        <input type="radio" name="method" value="{{ $key }}" @checked(old('method', array_key_first($methods)) === $key)>
                        <span><strong>{{ $label }}</strong><br><span class="muted">{{ $note }}</span></span>
                    </label>
                @empty
                    <p class="error">Chưa có cách thanh toán nào được bật.</p>
                @endforelse
                @error('method')<div class="error">{{ $message }}</div>@enderror
            </section>
        </div>
        <section class="card">
            <h2>Đơn hàng</h2>
            @foreach ($lines as $line)
                <div class="row">
                    <span>{{ $line['package']->name }} × {{ $line['quantity'] }}<br><span class="muted">{{ $line['package']->kwh * $line['quantity'] }} kWh, hạn {{ $line['package']->validity_days }} ngày</span></span>
                    <span>{{ $money($line['total']) }}</span>
                </div>
            @endforeach
            <div class="row total"><span>Tổng tiền</span><span>{{ $money($lines->sum('total')) }}</span></div>
            <button id="submit" class="btn wide" style="margin-top: 12px" @disabled($methods === [])>Thanh toán {{ $money($lines->sum('total')) }}</button>
        </section>
    </form>
@endsection
