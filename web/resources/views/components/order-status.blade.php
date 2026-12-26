{{-- Nhãn trạng thái đơn hàng: <x-order-status :status="$order->status" /> --}}
@props(['status'])

@php
    [$color, $label] = [
        \App\Models\Order::PENDING => ['orange', 'Chờ thanh toán'],
        \App\Models\Order::PAID => ['green', 'Hoàn thành'],
        \App\Models\Order::CANCELLED => ['red', 'Đã hủy'],
    ][$status] ?? ['gray', $status];
@endphp

<x-badge :color="$color" {{ $attributes }}>{{ $label }}</x-badge>
