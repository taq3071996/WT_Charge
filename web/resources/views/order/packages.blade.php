@extends('order.layout')
@section('title', 'Gói sạc')
@section('content')
    @php($value = fn (string $key) => $filters[$key] ?? '')
    <h1>Gói sạc</h1>
    <div class="muted">Mua trước số kWh bạn cần, dùng dần tại mọi trạm WT Charge.</div>

    <form method="get" class="card filters">
        <div style="grid-column: 1 / -1">
            <label for="q">Từ khóa</label>
            <input id="q" name="q" value="{{ $value('q') }}" maxlength="100" placeholder="Ví dụ: du lich, gia dinh, 100">
        </div>
        <div>
            <label for="category">Danh mục</label>
            <select id="category" name="category">
                <option value="">Tất cả</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->slug }}" @selected($value('category') === $category->slug)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        @foreach ([
            'min_kwh' => 'Số kWh từ', 'max_kwh' => 'Số kWh đến',
            'min_price' => 'Giá từ (đồng)', 'max_price' => 'Giá đến (đồng)',
            'min_days' => 'Hạn dùng ít nhất (ngày)', 'max_unit_price' => 'Giá mỗi kWh tối đa (đồng)',
        ] as $name => $label)
            <div>
                <label for="{{ $name }}">{{ $label }}</label>
                <input id="{{ $name }}" name="{{ $name }}" type="number" min="0" value="{{ $value($name) }}">
                @if ($filterErrors->has($name))<div class="error">Giá trị không hợp lệ.</div>@endif
            </div>
        @endforeach
        <div>
            <label for="sort">Sắp xếp</label>
            <select id="sort" name="sort">
                @foreach (['price' => 'Giá tăng dần', '-price' => 'Giá giảm dần', 'kwh' => 'kWh tăng dần', '-kwh' => 'kWh giảm dần', '-validity_days' => 'Hạn dùng dài nhất'] as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['sort'] ?? 'price') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div style="display: flex; gap: 8px">
            <button class="btn">Lọc</button>
            <a class="btn alt" href="{{ route('packages.index') }}">Xóa lọc</a>
        </div>
    </form>

    <p class="muted">{{ $packages->count() }} gói phù hợp</p>

    @if ($packages->isEmpty())
        <div class="card">Không có gói nào khớp. Hãy bỏ bớt điều kiện lọc.</div>
    @endif

    <div class="grid">
        @foreach ($packages as $package)
            <article class="card">
                @if ($package->category)<span class="badge">{{ $package->category->name }}</span>@endif
                <h2 style="margin: 8px 0 0">{{ $package->name }}</h2>
                <div class="muted">{{ $package->description }}</div>
                <div class="kwh">{{ $package->kwh }} kWh</div>
                <div class="row"><span class="muted">Hạn dùng</span><span>{{ $package->validity_days }} ngày</span></div>
                <div class="row"><span class="muted">Giá mỗi kWh</span><span>{{ number_format($package->price / $package->kwh, 0, ',', '.') }}đ</span></div>
                <div class="row total"><span>{{ number_format($package->price, 0, ',', '.') }}đ</span></div>
                <a class="btn wide" style="margin-top: 12px" href="/checkout?package_id={{ $package->id }}">Mua ngay</a>
            </article>
        @endforeach
    </div>
@endsection
