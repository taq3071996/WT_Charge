{{--
    Khung trắng dùng chung.
    <x-card>Nội dung</x-card>
    <x-card class="text-center">Thêm class khi cần</x-card>
--}}
<div {{ $attributes->merge(['class' => 'bg-white border border-slate-200 rounded-2xl p-6']) }}>
    {{ $slot }}
</div>
