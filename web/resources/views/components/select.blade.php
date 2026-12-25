{{--
    Ô chọn dùng chung, gồm nhãn, gợi ý và thông báo lỗi (cách lấy lỗi giống x-input).
    <x-select name="power" label="Công suất" :options="['60' => '60 kW', '120' => '120 kW']" placeholder="Tất cả" />

    options có dạng [giá trị gửi đi => chữ hiển thị]. value là lựa chọn ban đầu.
--}}
@props([
    'name',
    'label',
    'options',
    'id' => $name,
    'value' => null,
    'placeholder' => null,
    'hint' => null,
    'error' => null,
])

@php
    $error ??= $errors->first($name);
    $value = old($name, $value);
    $describedBy = trim(($hint ? "{$id}-hint " : '') . ($error ? "{$id}-error" : ''));

    $classes = 'block w-full rounded-lg border bg-white px-3 py-2.5 text-base sm:text-sm text-slate-900 '
        . 'focus:outline-none focus:ring-2 disabled:bg-slate-100 disabled:text-slate-500 '
        . ($error ? 'border-red-600 focus:ring-red-600' : 'border-slate-300 focus:ring-brand');
@endphp

<div>
    <label for="{{ $id }}" class="block mb-1 text-sm font-medium text-slate-700">{{ $label }}</label>
    <select
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($error) aria-invalid="true" @endif
        {{ $attributes->merge(['class' => $classes]) }}
    >
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) $optionValue === (string) $value)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    @if ($hint)
        <p id="{{ $id }}-hint" class="mt-1 text-sm text-slate-600">{{ $hint }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="mt-1 text-sm text-red-700">{{ $error }}</p>
    @endif
</div>
