<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tổng quan tài khoản - WT Charge</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-[#f5f7fa] text-slate-800 antialiased">

    {{-- ===================================================================== --}}
    {{-- TOP HEADER BAR (Nền xanh #0123a1)                                     --}}
    {{-- ===================================================================== --}}
    <header class="bg-[#0123a1] text-white h-16 px-5 lg:px-7 flex items-center justify-between sticky top-0 z-30 shrink-0">
        <!-- Trái: Logo + Nhãn Cổng tài khoản -->
        <div class="flex items-center gap-4">
            <a href="/" class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-[#ff8b26] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-[#0123a1]" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M13 2L4.09 12.63a1 1 0 00.78 1.62H11l-1 7.75 8.91-10.63a1 1 0 00-.78-1.62H13l0-7.75z"/>
                    </svg>
                </span>
                <span class="text-xl font-bold tracking-tight">WT Charge</span>
            </a>
            <span class="hidden sm:inline-block h-6 w-px bg-white/25"></span>
            <span class="hidden sm:inline-block text-sm text-blue-100 font-medium">Cổng tài khoản</span>
        </div>

        <!-- Phải: Thông tin người dùng -->
        <button type="button" class="flex items-center gap-2.5 hover:bg-white/10 px-2.5 py-1.5 rounded-lg transition cursor-pointer">
            <span class="w-8 h-8 rounded-full bg-white/15 border border-white/20 flex items-center justify-center">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
            </span>
            <span class="hidden sm:inline text-sm font-medium">{{ $user->name }}</span>
            <svg class="w-4 h-4 text-blue-100" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
            </svg>
        </button>
    </header>

    {{-- ===================================================================== --}}
    {{-- KHUNG CHÍNH: SIDEBAR + NỘI DUNG                                       --}}
    {{-- ===================================================================== --}}
    <div class="flex flex-1">

        {{-- SIDEBAR BÊN TRÁI --}}
        <aside class="hidden md:flex flex-col justify-between w-60 bg-white border-r border-slate-200/80 p-4 shrink-0">
            <div>
                <p class="px-3 mb-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                    Tài khoản của tôi
                </p>

                <nav class="space-y-1">
                    <!-- Active: Hồ sơ -->
                    <a href="/account" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-[#0123a1] text-white text-sm font-semibold shadow-sm">
                        <span class="flex items-center gap-3">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                            Hồ sơ
                        </span>
                        <svg class="w-4 h-4 text-blue-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>

                    <a href="#xe-cua-toi" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50 hover:text-[#0123a1] transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 17h14M5 17a2 2 0 11-4 0m4 0a2 2 0 10-4 0m14 0a2 2 0 11-4 0m4 0a2 2 0 10-4 0M3 11l2-5h14l2 5M3 11v4h18v-4M3 11h18"/>
                        </svg>
                        Xe của tôi
                    </a>

                    <a href="#" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50 hover:text-[#0123a1] transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                        Gói sạc của tôi
                    </a>

                    <a href="#" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50 hover:text-[#0123a1] transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                        </svg>
                        Chuyến đi đã lưu
                    </a>
                </nav>

                <hr class="my-4 border-slate-200/70">

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                <button type="submit" class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium text-slate-600 hover:bg-red-50 hover:text-red-600 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    Đăng xuất
                </button>
                </form>
            </div>

            <!-- Hộp hỗ trợ dưới cùng Sidebar -->
            <div class="bg-[#f5f7fa] border border-slate-200/70 rounded-xl p-3.5">
                <div class="flex items-start gap-2.5">
                    <svg class="w-4 h-4 text-[#0123a1] mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <div>
                        <p class="text-xs font-bold text-slate-800">Cần hỗ trợ?</p>
                        <a href="#" class="text-xs font-medium text-[#0123a1] hover:underline mt-0.5 inline-flex items-center gap-1">
                            Trung tâm trợ giúp ↗
                        </a>
                    </div>
                </div>
            </div>
        </aside>

        {{-- KHU VỰC NỘI DUNG CHÍNH --}}
        <div class="flex-1 flex flex-col min-w-0">
            <main class="flex-1 w-full max-w-6xl mx-auto px-5 sm:px-8 lg:px-10 py-8">

                <!-- Breadcrumb -->
                <nav class="flex items-center gap-2 text-xs text-slate-500 mb-3">
                    <span>Tài khoản</span>
                    <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                    <span class="font-semibold text-[#0123a1]">Tổng quan</span>
                </nav>

                <!-- Tiêu đề lớn -->
                <div class="mb-7">
                    <h1 class="text-3xl font-extrabold text-[#0123a1] tracking-tight">Tổng quan tài khoản</h1>
                    <p class="text-sm text-slate-500 mt-1.5">Quản lý thông tin cá nhân và các xe điện bạn sử dụng cùng WT Charge.</p>
                </div>

                @if (session('ok'))
                    <p role="status" class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('ok') }}</p>
                @endif

                {{-- THẺ 1: HỒ SƠ NGƯỜI DÙNG --}}
                <section class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 sm:p-7 mb-9">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8">
                        <!-- Cột trái: Tiêu đề & mô tả -->
                        <div class="lg:col-span-4 lg:border-r lg:border-slate-100 lg:pr-6 flex flex-col justify-start">
                            <div class="w-11 h-11 rounded-xl bg-blue-50 text-[#0123a1] flex items-center justify-center mb-4">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                            </div>
                            <h2 class="text-xl font-bold text-[#0123a1]">Hồ sơ người dùng</h2>
                            <p class="text-sm text-slate-500 mt-1.5 leading-relaxed">
                                Cập nhật họ tên và thông tin liên hệ gắn với tài khoản của bạn.
                            </p>
                        </div>

                        <!-- Cột phải: Form thông tin -->
                        <form action="#" method="POST" class="lg:col-span-8 flex flex-col justify-between">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <!-- Họ và tên -->
                                <div>
                                    <label for="full_name" class="block text-xs font-semibold text-slate-700 mb-1.5">Họ và tên</label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                            </svg>
                                        </span>
                                        <input
                                            type="text"
                                            id="full_name"
                                            name="full_name"
                                            value="{{ $user->name }}"
                                            class="w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#0123a1] focus:border-transparent transition"
                                        >
                                    </div>
                                </div>

                                <!-- Email -->
                                <div>
                                    <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email</label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                            </svg>
                                        </span>
                                        <input
                                            type="email"
                                            id="email"
                                            name="email"
                                            value="{{ $user->email }}"
                                            class="w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#0123a1] focus:border-transparent transition"
                                        >
                                    </div>
                                </div>

                                <!-- Số điện thoại -->
                                <div>
                                    <label for="phone" class="block text-xs font-semibold text-slate-700 mb-1.5">Số điện thoại</label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                            </svg>
                                        </span>
                                        <input
                                            type="text"
                                            id="phone"
                                            name="phone"
                                            value="{{ $user->phone }}"
                                            class="w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#0123a1] focus:border-transparent transition"
                                        >
                                    </div>
                                </div>
                            </div>

                            <!-- Thanh hành động & nút Lưu -->
                            <div class="mt-6 pt-5 border-t border-slate-100 flex justify-end">
                                <button
                                    type="submit"
                                    class="px-7 py-2.5 rounded-xl bg-[#ff8b26] hover:bg-[#e87918] text-white text-sm font-semibold transition cursor-pointer shadow-xs"
                                >
                                    Lưu
                                </button>
                            </div>
                        </form>
                    </div>
                </section>

                {{-- THẺ 2: XE CỦA TÔI --}}
                <section id="xe-cua-toi">
                    <!-- Header khu vực Xe của tôi -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
                        <div>
                            <div class="flex items-center gap-2.5">
                                <h2 class="text-2xl font-bold text-[#0123a1]">Xe của tôi</h2>
                                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-[#0123a1]">{{ $vehicles->count() }}</span>
                            </div>
                            <p class="text-sm text-slate-500 mt-1">Quản lý các xe điện đã lưu trong tài khoản của bạn.</p>
                        </div>
                        <button
                            type="button"
                            onclick="document.getElementById('vehicle-new').showModal()"
                            class="inline-flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl bg-[#ff8b26] hover:bg-[#e87918] text-white text-sm font-semibold transition cursor-pointer shadow-xs shrink-0"
                        >
                            <span>+</span> Thêm xe
                        </button>
                    </div>

                    @if ($vehicles->isEmpty())
                        <p class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                            Bạn chưa lưu xe nào. Thêm xe để lưu dung lượng pin và mức tiêu hao.
                        </p>
                    @endif

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        @foreach ($vehicles as $vehicle)
                        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 flex flex-col justify-between">
                            <div class="flex items-center gap-3.5 pb-4 border-b border-slate-100">
                                <div class="w-11 h-11 rounded-xl bg-blue-50 text-[#0123a1] flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 17h14M5 17a2 2 0 11-4 0m4 0a2 2 0 10-4 0m14 0a2 2 0 11-4 0m4 0a2 2 0 10-4 0M3 11l2-5h14l2 5M3 11v4h18v-4M3 11h18"/>
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-base font-bold text-slate-900 break-words">{{ $vehicle->name }}</h3>
                                    <p class="text-xs text-slate-500">{{ $vehicle->license_plate ?: 'Chưa có biển số' }}</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 py-4 divide-x divide-slate-100">
                                <div class="pr-4">
                                    <p class="flex items-center gap-1.5 text-xs text-slate-500 mb-1">
                                        <svg class="w-3.5 h-3.5 text-[#0123a1]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h14a2 2 0 012 2v6a2 2 0 01-2 2H4a2 2 0 01-2-2V9a2 2 0 012-2zm16 4h2v2h-2"/>
                                        </svg>
                                        Dung lượng pin
                                    </p>
                                    <p class="text-lg font-extrabold text-[#0123a1]">{{ $vehicle->battery_kwh }} <span class="text-xs font-medium text-slate-500">kWh</span></p>
                                </div>
                                <div class="pl-4">
                                    <p class="flex items-center gap-1.5 text-xs text-slate-500 mb-1">
                                        <svg class="w-3.5 h-3.5 text-[#0123a1]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                        </svg>
                                        Mức tiêu hao
                                    </p>
                                    <p class="text-lg font-extrabold text-[#0123a1]">{{ $vehicle->consumption_kwh_per_100km }} <span class="text-xs font-medium text-slate-500">kWh/100km</span></p>
                                </div>
                            </div>

                            <div class="flex items-center justify-end gap-2.5 pt-1">
                                <button type="button" onclick="document.getElementById('vehicle-{{ $vehicle->id }}').showModal()" class="inline-flex items-center px-3.5 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold transition cursor-pointer text-[#0123a1] hover:bg-blue-50">Sửa</button>
                                <form method="POST" action="{{ route('vehicles.destroy', $vehicle) }}" onsubmit="return confirm('Xóa xe này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center px-3.5 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold transition cursor-pointer text-red-600 hover:bg-red-50">Xóa</button>
                                </form>
                            </div>
                            @include('account._vehicle-form', ['vehicle' => $vehicle])
                        </div>
                        @endforeach
                    </div>

                    @include('account._vehicle-form', ['vehicle' => null])
                    <datalist id="vehicle-names">
                        @foreach (collect(config('trip_vehicles'))->collapse() as $name)
                            <option value="{{ $name }}"></option>
                        @endforeach
                    </datalist>
                </section>
            </main>
        </div>
    </div>

    {{-- Nhập sai thì mở lại đúng hộp thoại vừa gửi --}}
    <script>document.querySelector('dialog[data-open]')?.showModal();</script>
</body>
</html>
