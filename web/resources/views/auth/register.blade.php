<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký - WT Charge</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex items-center justify-center p-4" style="background-color: #f5f7fa;">

    <div class="w-full max-w-4xl bg-white rounded-2xl shadow-lg overflow-hidden grid grid-cols-1 md:grid-cols-2">

        <!-- Cột trái: Nhận diện thương hiệu WT Charge -->
        <div class="hidden md:flex flex-col justify-between p-10 text-white" style="background-color: #0123a1;">
            <div>
                <div class="flex items-center gap-3 mb-8">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center font-bold text-xl text-white" style="background-color: #ff8b26;">
                        ⚡
                    </div>
                    <span class="text-2xl font-bold tracking-tight">WT Charge</span>
                </div>
                <h1 class="text-3xl font-bold leading-snug mb-4">
                    Bắt đầu hành trình<br>xe điện chủ động.
                </h1>
                <p class="text-blue-100 text-sm leading-relaxed mb-6">
                    Tạo tài khoản miễn phí để lưu thông tin xe, tính toán lượng kWh cần sạc và mua gói sạc trả trước tiện lợi.
                </p>

                <!-- Điểm nổi bật -->
                <ul class="space-y-3 text-sm text-blue-100">
                    <li class="flex items-center gap-2.5">
                        <span class="w-5 h-5 rounded-full flex items-center justify-center text-xs font-bold text-white" style="background-color: #ff8b26;">✓</span>
                        Lưu nhiều xe & mức tiêu hao kWh/100km
                    </li>
                    <li class="flex items-center gap-2.5">
                        <span class="w-5 h-5 rounded-full flex items-center justify-center text-xs font-bold text-white" style="background-color: #ff8b26;">✓</span>
                        Lập lịch trình dừng sạc tự động
                    </li>
                    <li class="flex items-center gap-2.5">
                        <span class="w-5 h-5 rounded-full flex items-center justify-center text-xs font-bold text-white" style="background-color: #ff8b26;">✓</span>
                        Quét QR trừ kWh trực tiếp tại trụ
                    </li>
                </ul>
            </div>
            <div class="text-xs text-blue-200">
                © 2026 WT Charge — Nền tảng trạm sạc xe điện
            </div>
        </div>

        <!-- Cột phải: Form Đăng ký -->
        <div class="p-8 md:p-10 flex flex-col justify-center">
            <!-- Logo hiển thị trên mobile -->
            <div class="flex md:hidden items-center gap-2 mb-6">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center font-bold text-white" style="background-color: #ff8b26;">
                    ⚡
                </div>
                <span class="text-xl font-bold" style="color: #0123a1;">WT Charge</span>
            </div>

            <h2 class="text-2xl font-bold mb-1" style="color: #0123a1;">Tạo tài khoản</h2>
            <p class="text-sm text-gray-500 mb-6">Điền thông tin bên dưới để đăng ký thành viên WT Charge.</p>

            @if ($errors->any())
                <div role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif

            <form action="{{ route('register') }}" method="POST" class="space-y-4">
                @csrf

                <!-- Họ và tên -->
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Họ và tên</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
                        autocomplete="name"
                        required
                        placeholder="Nguyễn Văn A"
                        class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:border-transparent"
                        style="--tw-ring-color: #0123a1;"
                    >
                </div>

                <!-- Email -->
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        autocomplete="email"
                        required
                        placeholder="you@example.com"
                        class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:border-transparent"
                        style="--tw-ring-color: #0123a1;"
                    >
                </div>

                <!-- Mật khẩu -->
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Mật khẩu</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        minlength="8"
                        autocomplete="new-password"
                        required
                        placeholder="Tối thiểu 8 ký tự"
                        class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:border-transparent"
                        style="--tw-ring-color: #0123a1;"
                    >
                </div>

                <!-- Xác nhận mật khẩu -->
                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Xác nhận mật khẩu</label>
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        required
                        placeholder="Nhập lại mật khẩu"
                        class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:border-transparent"
                        style="--tw-ring-color: #0123a1;"
                    >
                </div>

                <!-- Đồng ý điều khoản -->
                <div class="flex items-start pt-1">
                    <input
                        type="checkbox"
                        id="terms"
                        name="terms"
                        required
                        class="w-4 h-4 mt-0.5 rounded border-gray-300"
                        style="accent-color: #0123a1;"
                    >
                    <label for="terms" class="ml-2 text-xs text-gray-600 leading-relaxed">
                        Tôi đồng ý với <a href="#" class="font-medium hover:underline" style="color: #0123a1;">Điều khoản dịch vụ</a> và <a href="#" class="font-medium hover:underline" style="color: #0123a1;">Chính sách bảo mật</a> của WT Charge.
                    </label>
                </div>

                <!-- Nút Đăng ký -->
                <button
                    type="submit"
                    class="w-full py-2.5 rounded-lg text-white font-semibold text-sm transition hover:opacity-90 cursor-pointer shadow-sm"
                    style="background-color: #ff8b26;"
                >
                    Đăng ký tài khoản
                </button>
            </form>

            <!-- Liên kết sang trang Đăng nhập -->
            <p class="mt-6 text-center text-sm text-gray-600">
                Đã có tài khoản?
                <a href="/login" class="font-semibold hover:underline" style="color: #0123a1;">
                    Đăng nhập ngay
                </a>
            </p>
        </div>

    </div>

</body>
</html>
