<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - WT Charge</title>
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
                    Sạc xe điện thông minh,<br>lập lịch trình dễ dàng.
                </h1>
                <p class="text-blue-100 text-sm leading-relaxed">
                    Quản lý gói sạc kWh trả trước, theo dõi mức tiêu hao xe của bạn và tìm trạm sạc gần nhất trên mọi hành trình.
                </p>
            </div>
            <div class="text-xs text-blue-200">
                © 2026 WT Charge — Nền tảng trạm sạc xe điện
            </div>
        </div>

        <!-- Cột phải: Form Đăng nhập -->
        <div class="p-8 md:p-10 flex flex-col justify-center">
            <!-- Logo hiển thị trên mobile -->
            <div class="flex md:hidden items-center gap-2 mb-6">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center font-bold text-white" style="background-color: #ff8b26;">
                    ⚡
                </div>
                <span class="text-xl font-bold" style="color: #0123a1;">WT Charge</span>
            </div>

            <h2 class="text-2xl font-bold mb-1" style="color: #0123a1;">Đăng nhập</h2>
            <p class="text-sm text-gray-500 mb-6">Chào mừng bạn quay lại! Vui lòng nhập thông tin tài khoản.</p>

            @if ($errors->any())
                <div role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif

            <form action="{{ route('login') }}" method="POST" class="space-y-4">
                @csrf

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
                    <div class="flex items-center justify-between mb-1">
                        <label for="password" class="block text-sm font-medium text-gray-700">Mật khẩu</label>
                        <a href="#" class="text-xs font-medium hover:underline" style="color: #0123a1;">Quên mật khẩu?</a>
                    </div>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        placeholder="••••••••"
                        class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:border-transparent"
                        style="--tw-ring-color: #0123a1;"
                    >
                </div>

                <!-- Ghi nhớ đăng nhập -->
                <div class="flex items-center">
                    <input
                        type="checkbox"
                        id="remember"
                        name="remember"
                        class="w-4 h-4 rounded border-gray-300"
                        style="accent-color: #0123a1;"
                    >
                    <label for="remember" class="ml-2 text-sm text-gray-600">Ghi nhớ đăng nhập</label>
                </div>

                <!-- Nút Đăng nhập -->
                <button
                    type="submit"
                    class="w-full py-2.5 rounded-lg text-white font-semibold text-sm transition hover:opacity-90 cursor-pointer shadow-sm"
                    style="background-color: #ff8b26;"
                >
                    Đăng nhập
                </button>
            </form>

            <!-- Liên kết sang trang Đăng ký -->
            <p class="mt-6 text-center text-sm text-gray-600">
                Chưa có tài khoản?
                <a href="/register" class="font-semibold hover:underline" style="color: #0123a1;">
                    Đăng ký ngay
                </a>
            </p>
        </div>

    </div>

</body>
</html>
