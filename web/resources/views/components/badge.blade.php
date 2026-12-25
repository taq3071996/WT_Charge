{{--
    Nhãn trạng thái dùng chung. Luôn ghi rõ trạng thái bằng chữ, không chỉ dựa vào màu.
    <x-badge color="green">Hoàn thành</x-badge>

    color: green, blue, orange, red, gray (mặc định)
--}}
@props(['color' => 'gray'])

@php
    $colors = [
        'green' => 'bg-emerald-50 text-emerald-800',
        'blue' => 'bg-blue-50 text-brand',
        'orange' => 'bg-orange-50 text-orange-800',
        'red' => 'bg-red-50 text-red-800',
        'gray' => 'bg-slate-100 text-slate-700',
    ];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap {$colors[$color]}"]) }}>{{ $slot }}</span>
