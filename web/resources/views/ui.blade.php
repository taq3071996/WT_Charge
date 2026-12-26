{{--
    Trang xem thử component dùng chung, chỉ mở được khi chạy local.
    Thêm mẫu mới: thêm một dòng code vào $sections. Trang tự hiển thị kết quả và đoạn code để sao chép.
--}}
@php
    $colors = [
        ['name' => 'brand', 'hex' => '#0123a1', 'class' => 'bg-brand', 'use' => 'Header, tiêu đề, liên kết'],
        ['name' => 'accent', 'hex' => '#ff8b26', 'class' => 'bg-accent', 'use' => 'Nút chính'],
        ['name' => 'surface', 'hex' => '#f5f7fa', 'class' => 'bg-surface', 'use' => 'Nền trang'],
    ];

    $sections = [
        'Nút' => [
            '<x-button>Mua gói</x-button>',
            '<x-button variant="secondary">Xem chi tiết</x-button>',
            '<x-button size="sm">Mua gói</x-button>',
            '<x-button variant="secondary" size="sm">Xem chi tiết</x-button>',
            '<x-button href="/login">Đăng nhập</x-button>',
            '<x-button type="submit">Gửi form</x-button>',
            '<x-button disabled>Hết hàng</x-button>',
        ],
        'Form' => [
            '<x-input name="full_name" label="Họ tên" placeholder="Nguyễn Văn A" required />',
            '<x-input name="battery" type="number" label="Mức pin hiện tại (%)" hint="Từ 0 đến 100" min="0" max="100" />',
            '<x-input name="email" type="email" label="Email" value="an@example" error="Email không đúng định dạng." />',
            '<x-input name="order_code" label="Mã đơn hàng" value="WT-1084" disabled />',
            '<x-select name="power" label="Công suất" placeholder="Tất cả" :options="[\'60\' => \'60 kW\', \'120\' => \'120 kW\']" />',
        ],
        'Thẻ' => [
            '<x-card>Nội dung trong thẻ</x-card>',
            '<x-card class="text-center">Nội dung căn giữa</x-card>',
        ],
        'Nhãn trạng thái' => [
            '<x-badge color="green">Hoàn thành</x-badge>',
            '<x-badge color="blue">Đang xử lý</x-badge>',
            '<x-badge color="orange">Chờ thanh toán</x-badge>',
            '<x-badge color="red">Đã hủy</x-badge>',
            '<x-badge>Hết hạn</x-badge>',
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Component dùng chung - WT Charge</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface text-slate-800 antialiased">
    <main class="max-w-4xl mx-auto px-4 sm:px-6 py-10 space-y-10">
        <header>
            <h1 class="text-3xl font-bold tracking-tight text-brand">Component dùng chung</h1>
            <p class="mt-2 text-slate-600">Xem mẫu rồi sao chép đoạn code bên cạnh vào trang của bạn.</p>
        </header>

        <section>
            <h2 class="text-xl font-bold text-slate-900">Màu</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-3">
                @foreach ($colors as $color)
                    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
                        <div class="h-20 border-b border-slate-200 {{ $color['class'] }}"></div>
                        <div class="p-4 text-sm">
                            <p class="font-semibold text-slate-900">{{ $color['name'] }}</p>
                            <p class="mt-1 text-slate-600">{{ $color['use'] }}</p>
                            <code class="mt-2 block text-slate-700">{{ $color['class'] }} · {{ $color['hex'] }}</code>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        @foreach ($sections as $title => $examples)
            <section>
                <h2 class="text-xl font-bold text-slate-900">{{ $title }}</h2>
                <div class="mt-4 bg-white border border-slate-200 rounded-2xl divide-y divide-slate-200">
                    @foreach ($examples as $code)
                        <div class="p-4 sm:p-5 grid gap-3 md:grid-cols-2 md:items-center md:gap-6">
                            <div>{!! Blade::render($code) !!}</div>
                            <pre class="min-w-0 whitespace-pre-wrap break-words rounded-lg bg-slate-100 p-3 text-xs text-slate-800"><code>{{ $code }}</code></pre>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </main>
</body>
</html>
