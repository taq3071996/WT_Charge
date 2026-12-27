{{-- Hộp thoại thêm hoặc sửa xe. $vehicle = null là thêm mới. --}}
@php
    $bag = 'vehicle-'.($vehicle?->id ?? 'new');
    $failed = $errors->getBag($bag);
    // Chỉ lấy lại dữ liệu vừa nhập cho đúng form bị lỗi.
    $value = fn (string $field) => $failed->any() ? old($field) : $vehicle?->$field;
    $fields = [
        ['name', 'Tên xe', 'text', 'Ví dụ: VinFast VF 8', 'required maxlength=100 list=vehicle-names'],
        ['license_plate', 'Biển số (không bắt buộc)', 'text', 'Ví dụ: 30A-678.90', 'maxlength=20'],
        ['battery_kwh', 'Dung lượng pin (kWh)', 'number', 'Ví dụ: 75', 'required min=1 max=300 step=0.01'],
        ['consumption_kwh_per_100km', 'Mức tiêu hao (kWh/100 km)', 'number', 'Ví dụ: 18', 'required min=1 max=100 step=0.01'],
    ];
@endphp
<dialog id="{{ $bag }}" @if ($failed->any()) data-open @endif aria-labelledby="{{ $bag }}-title"
    class="w-full max-w-md rounded-2xl p-6 shadow-xl backdrop:bg-slate-900/50">
    <h3 id="{{ $bag }}-title" class="text-lg font-bold text-[#0123a1]">{{ $vehicle ? 'Sửa thông tin xe' : 'Thêm xe' }}</h3>
    <form method="POST" action="{{ $vehicle ? route('vehicles.update', $vehicle) : route('vehicles.store') }}" class="mt-4 space-y-4">
        @csrf
        @if ($vehicle) @method('PUT') @endif
        @foreach ($fields as [$field, $label, $type, $placeholder, $rules])
            <div>
                <label for="{{ $bag }}-{{ $field }}" class="block text-xs font-semibold text-slate-700 mb-1.5">{{ $label }}</label>
                <input type="{{ $type }}" id="{{ $bag }}-{{ $field }}" name="{{ $field }}" value="{{ $value($field) }}" placeholder="{{ $placeholder }}" {{ $rules }}
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#0123a1] focus:border-transparent">
                @if ($failed->has($field))
                    <p role="alert" class="mt-1 text-xs font-medium text-red-700">{{ $failed->first($field) }}</p>
                @endif
            </div>
        @endforeach
        <div class="flex justify-end gap-2.5 pt-2">
            <button type="button" onclick="this.closest('dialog').close()" class="px-5 py-2.5 rounded-xl border border-slate-200 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition">Đóng</button>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#ff8b26] hover:bg-[#e87918] text-white text-sm font-semibold transition">Lưu</button>
        </div>
    </form>
</dialog>
