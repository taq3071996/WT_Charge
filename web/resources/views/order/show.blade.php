@extends('order.layout')
@section('title', 'Đơn hàng '.$order->code)
@section('content')
    @php($money = fn (int $amount) => number_format($amount, 0, ',', '.').'đ')
    @php([$label, $color] = ['pending' => ['Chờ thanh toán', 'orange'], 'paid' => ['Hoàn thành', 'green'], 'cancelled' => ['Đã hủy', 'red']][$order->status])
    <h1>Đơn hàng {{ $order->code }}</h1>
    <span class="badge {{ $color }}">{{ $label }}</span>
    <span class="muted">Đặt lúc {{ $order->created_at->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y') }}</span>

    @if ($order->status === 'paid')
        <div class="notice ok">Đã cộng <strong>{{ $order->total_kwh }} kWh</strong> vào tài khoản. Bạn đang có <strong>{{ $remaining }} kWh</strong>.</div>
    @endif

    <div class="two">
        <section class="card">
            <h2>Các gói đã đặt</h2>
            @foreach ($order->items as $item)
                <div class="row">
                    <span>{{ $item->package_name }} × {{ $item->quantity }}<br><span class="muted">{{ $item->unit_kwh * $item->quantity }} kWh, hạn {{ $item->validity_days }} ngày</span></span>
                    <span>{{ $money($item->line_total) }}</span>
                </div>
            @endforeach
            <div class="row total"><span>Tổng tiền</span><span>{{ $money($order->total_amount) }}</span></div>
        </section>
        <div style="display: grid; gap: 16px">
            <section class="card">
                <h2>Người mua</h2>
                <div>{{ $order->customer_name }}</div>
                <div class="muted">{{ $order->customer_phone }}</div>
                <div class="muted">{{ $order->customer_email }}</div>
            </section>
            @if ($order->payments->isNotEmpty())
                <section class="card">
                    <h2>Các lần thanh toán</h2>
                    @foreach ($order->payments as $payment)
                        <div class="row"><span>{{ $payment->method === 'vnpay' ? 'VNPay' : 'Thử nghiệm' }}</span>
                            <span class="muted">{{ ['pending' => 'Đang chờ', 'success' => 'Thành công', 'failed' => 'Không thành công', 'refund_needed' => 'Chờ hoàn tiền'][$payment->status] }}</span></div>
                    @endforeach
                </section>
            @endif
            @if ($order->status === 'pending')
                <section class="card">
                    <h2>Thanh toán đơn này</h2>
                    @foreach ($methods as $key => [$label, $note])
                        <form method="post" action="{{ route('orders.pay', $order) }}" style="margin-bottom: 8px">
                            @csrf<input type="hidden" name="method" value="{{ $key }}"><button class="btn wide">{{ $label }}</button>
                        </form>
                    @endforeach
                    <form method="post" action="{{ route('orders.cancel', $order) }}">@csrf<button class="btn alt wide">Hủy đơn</button></form>
                </section>
            @endif
        </div>
    </div>
@endsection
