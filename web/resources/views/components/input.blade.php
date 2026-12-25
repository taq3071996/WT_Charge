{{--
    Ô nhập dùng chung, gồm nhãn, gợi ý và thông báo lỗi.
    <x-input name="email" type="email" label="Email" required />

    Lỗi tự lấy từ validation của Laravel theo name. Muốn tự đặt lỗi thì truyền error="...".
    Khi form báo lỗi, ô giữ lại giá trị đã nhập (trừ mật khẩu).
--}}
@props([
    'name',
    'label',
    'type' => 'text',
    'id' => $name,
    'value' => null,
    'hint' => null,
    'error' => null,
])

@php
    $error ??= $errors->first($name);
    $value = $type === 'password' ? null : old($name, $value);
    $describedBy = trim(($hint ? "{$id}-hint " : '') . ($error ? "{$id}-error" : ''));

    $classes = 'block w-full rounded-lg border bg-white px-4 py-2.5 text-base sm:text-sm text-slate-900 placeholder:text-slate-400 '
        . 'focus:outline-none focus:ring-2 disabled:bg-slate-100 disabled:text-slate-500 '
        . ($error ? 'border-red-600 focus:ring-red-600' : 'border-slate-300 focus:ring-brand');
@endphp

<div>
    <label for="{{ $id }}" class="block mb-1 text-sm font-medium text-slate-700">{{ $label }}</label>
    <input
        type="{{ $type }}"
        id="{{ $id }}"
        name="{{ $name }}"
        value="{{ $value }}"
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($error) aria-invalid="true" @endif
        {{ $attributes->merge(['class' => $classes]) }}
    >
    @if ($hint)
        <p id="{{ $id }}-hint" class="mt-1 text-sm text-slate-600">{{ $hint }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="mt-1 text-sm text-red-700">{{ $error }}</p>
    @endif
</div>
