{{--
    Nút dùng chung.
    <x-button>Mua gói</x-button>
    <x-button type="submit">Gửi form</x-button>
    <x-button variant="secondary" size="sm" href="/login">Đăng nhập</x-button>

    Có href thì tạo thẻ <a>, không có thì tạo thẻ <button>.
--}}
@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-lg border font-semibold transition '
        . 'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-500 '
        . 'disabled:opacity-50 disabled:pointer-events-none';

    $variants = [
        'primary' => 'border-transparent bg-accent text-slate-900 hover:bg-orange-300',
        'secondary' => 'border-slate-300 bg-white text-brand hover:bg-blue-50',
    ];

    $sizes = [
        'sm' => 'px-3 py-2 text-sm',
        'md' => 'px-6 py-3 text-base',
    ];

    $classes = "{$base} {$variants[$variant]} {$sizes[$size]}";
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => $classes]) }}>{{ $slot }}</button>
@endif
