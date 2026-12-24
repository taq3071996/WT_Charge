{{--
    Ghi chú cho nhóm:
    - Giao diện tĩnh (mock data) cho trang Quản trị WT Charge, bám sát wireframe.
    - Viết 100% Tailwind CSS + Chart.js (qua CDN), không dùng inline style.
    - Khi Mai hoàn tất PostgreSQL, chỉ cần thay 2 mảng dữ liệu trong script Chart.js
      bằng @json($selectedWeek) và @json($priorWeek).
--}}
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tổng quan quản trị - WT Charge</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <!-- Thư viện Chart.js để vẽ biểu đồ đường -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="min-h-screen flex bg-[#f5f7fa] text-slate-800 antialiased">

    {{-- ===================================================================== --}}
    {{-- SIDEBAR BÊN TRÁI (Nền xanh đậm #0123a1)                               --}}
    {{-- ===================================================================== --}}
    <aside class="hidden md:flex flex-col justify-between w-60 bg-[#0123a1] text-white p-4 shrink-0 sticky top-0 h-screen">
        <div>
            <!-- Logo WT Charge -->
            <a href="/" class="flex items-center gap-2.5 px-2 pt-1 pb-6">
                <span class="w-8 h-8 rounded-lg bg-[#ff8b26] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-[#0123a1]" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M13 2L4.09 12.63a1 1 0 00.78 1.62H11l-1 7.75 8.91-10.63a1 1 0 00-.78-1.62H13l0-7.75z"/>
                    </svg>
                </span>
                <span class="text-xl font-bold tracking-tight">WT Charge</span>
            </a>

            <!-- Nhóm menu KHÔNG GIAN LÀM VIỆC -->
            <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-blue-200/70">
                Không gian làm việc
            </p>

            <nav class="space-y-1">
                <!-- Active: Tổng quan -->
                <a href="/admin" class="relative flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-white/15 text-white text-sm font-semibold">
                    <span class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-[#ff8b26]"></span>
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                        </svg>
                        Tổng quan
                    </span>
                    <svg class="w-4 h-4 text-blue-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>

                <a href="#" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium text-blue-100 hover:bg-white/10 hover:text-white transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                    Gói sạc
                </a>

                <a href="#" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium text-blue-100 hover:bg-white/10 hover:text-white transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                    Đơn hàng
                </a>

                <a href="#" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium text-blue-100 hover:bg-white/10 hover:text-white transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    Trạm sạc
                </a>

                <a href="#" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium text-blue-100 hover:bg-white/10 hover:text-white transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    Người dùng
                </a>
            </nav>
        </div>

        <!-- Trạng thái hệ thống dưới cùng Sidebar -->
        <div class="bg-white/10 border border-white/10 rounded-xl p-3">
            <div class="flex items-center gap-2 text-xs font-semibold text-white">
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                Hệ thống hoạt động tốt
            </div>
            <p class="text-[11px] text-blue-200/80 mt-1 pl-4">Bảng điều khiển WT Charge</p>
        </div>
    </aside>

    {{-- ===================================================================== --}}
    {{-- CỘT PHẢI: HEADER TRẮNG + NỘI DUNG CHÍNH                               --}}
    {{-- ===================================================================== --}}
    <div class="flex-1 flex flex-col min-w-0">

        <!-- Header trắng trên cùng -->
        <header class="h-14 bg-white border-b border-slate-200/80 px-5 sm:px-8 flex items-center justify-between sticky top-0 z-20 shrink-0">
            <!-- Breadcrumb -->
            <nav class="flex items-center gap-2 text-xs text-slate-500">
                <span>Không gian làm việc</span>
                <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                </svg>
                <span class="font-semibold text-[#0123a1]">Tổng quan</span>
            </nav>

            <!-- Thông báo & Tài khoản Admin -->
            <div class="flex items-center gap-3">
                <button type="button" class="w-9 h-9 rounded-lg border border-slate-200 flex items-center justify-center text-slate-500 hover:bg-slate-50 transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                </button>
                <button type="button" class="flex items-center gap-2 pl-2 pr-2.5 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 transition cursor-pointer">
                    <span class="w-6 h-6 rounded-full bg-blue-50 text-[#0123a1] flex items-center justify-center">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </span>
                    <span class="text-xs font-semibold text-slate-700">Quản trị viên</span>
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
            </div>
        </header>

        <!-- Nội dung chính -->
        <main class="flex-1 w-full max-w-7xl mx-auto px-5 sm:px-8 py-6 space-y-6">

            <!-- Tiêu đề trang + Bộ lọc ngày + Nút Xuất báo cáo -->
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Hiệu suất cửa hàng</p>
                    <h1 class="text-3xl font-extrabold text-[#0123a1] tracking-tight">Tổng quan</h1>
                    <p class="text-sm text-slate-500 mt-1">Theo dõi doanh thu, sản lượng điện và đơn hàng trên toàn mạng lưới trạm sạc.</p>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <!-- Bộ chọn khoảng ngày -->
                    <button type="button" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition cursor-pointer shadow-xs">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        18/10 – 24/10/2025
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <!-- Nút Xuất báo cáo -->
                    <button type="button" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#ff8b26] hover:bg-[#e87918] text-white text-xs font-semibold transition cursor-pointer shadow-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                        Xuất báo cáo
                    </button>
                </div>
            </div>

            {{-- 4 THẺ KPI --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <!-- KPI 1: Tổng doanh thu -->
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-semibold text-slate-500">Tổng doanh thu</span>
                        <span class="w-7 h-7 rounded-lg bg-orange-50 text-[#ff8b26] flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </span>
                    </div>
                    <p class="text-2xl font-extrabold text-[#0123a1]">48.562.000đ</p>
                    <div class="flex items-center gap-2 mt-2 text-xs">
                        <span class="px-1.5 py-0.5 rounded bg-orange-50 text-[#ff8b26] font-semibold">↗ 24,8%</span>
                        <span class="text-slate-400">so với tuần trước</span>
                    </div>
                </div>

                <!-- KPI 2: Tổng kWh đã bán -->
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-semibold text-slate-500">Tổng kWh đã bán</span>
                        <span class="w-7 h-7 rounded-lg bg-orange-50 text-[#ff8b26] flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                        </span>
                    </div>
                    <p class="text-2xl font-extrabold text-[#0123a1]">8.420</p>
                    <div class="flex items-center gap-2 mt-2 text-xs">
                        <span class="px-1.5 py-0.5 rounded bg-orange-50 text-[#ff8b26] font-semibold">↗ 16,2%</span>
                        <span class="text-slate-400">so với tuần trước</span>
                    </div>
                </div>

                <!-- KPI 3: Tổng kWh đã sạc -->
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-semibold text-slate-500">Tổng kWh đã sạc</span>
                        <span class="w-7 h-7 rounded-lg bg-orange-50 text-[#ff8b26] flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                        </span>
                    </div>
                    <p class="text-2xl font-extrabold text-[#0123a1]">6.784</p>
                    <div class="flex items-center gap-2 mt-2 text-xs">
                        <span class="px-1.5 py-0.5 rounded bg-orange-50 text-[#ff8b26] font-semibold">↗ 12,4%</span>
                        <span class="text-slate-400">so với tuần trước</span>
                    </div>
                </div>

                <!-- KPI 4: Đơn hàng đang hoạt động -->
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-semibold text-slate-500">Đơn hàng đang xử lý</span>
                        <span class="w-7 h-7 rounded-lg bg-orange-50 text-[#ff8b26] flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                            </svg>
                        </span>
                    </div>
                    <p class="text-2xl font-extrabold text-[#0123a1]">128</p>
                    <div class="flex items-center gap-2 mt-2 text-xs">
                        <span class="px-1.5 py-0.5 rounded bg-orange-50 text-[#ff8b26] font-semibold">↗ 8,5%</span>
                        <span class="text-slate-400">so với tuần trước</span>
                    </div>
                </div>
            </div>

            {{-- BIỂU ĐỒ DOANH THU THEO THỜI GIAN (CHART.JS) --}}
            <section class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
                    <div>
                        <h2 class="text-lg font-bold text-[#0123a1]">Doanh thu theo thời gian</h2>
                        <p class="text-xs text-slate-500 mt-0.5">So sánh doanh thu hằng ngày với tuần trước</p>
                    </div>
                    <!-- Chú thích (Legend) -->
                    <div class="flex items-center gap-5 text-xs font-medium text-slate-600">
                        <span class="flex items-center gap-2">
                            <span class="w-3 h-0.5 bg-[#0123a1] rounded-full"></span>
                            Tuần đang chọn
                        </span>
                        <span class="flex items-center gap-2">
                            <span class="w-3 h-0.5 border-b-2 border-dashed border-[#ff8b26]"></span>
                            Tuần trước
                        </span>
                    </div>
                </div>

                <!-- Khung chứa Canvas biểu đồ -->
                <div class="relative h-64 w-full">
                    <canvas id="revenueChart"></canvas>
                </div>
            </section>

            {{-- BẢNG ĐƠN HÀNG GẦN ĐÂY --}}
            <section class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-lg font-bold text-[#0123a1]">Đơn hàng gần đây</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Các giao dịch mua gói sạc mới nhất</p>
                    </div>
                    <a href="#" class="px-3.5 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-[#0123a1] hover:bg-blue-50 transition">
                        Xem tất cả →
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                <th class="py-3 pr-4">Mã đơn</th>
                                <th class="py-3 px-3">Khách hàng</th>
                                <th class="py-3 px-3">Gói sạc</th>
                                <th class="py-3 px-3">Số kWh</th>
                                <th class="py-3 px-3">Thành tiền</th>
                                <th class="py-3 px-3">Trạng thái</th>
                                <th class="py-3 pl-3 text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <!-- Đơn 1 -->
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3.5 pr-4 font-semibold text-[#0123a1]">#WT-1084</td>
                                <td class="py-3.5 px-3 text-slate-700 font-medium">Nguyễn Minh Khoa</td>
                                <td class="py-3.5 px-3 text-slate-600">Gói Fleet 250</td>
                                <td class="py-3.5 px-3 text-slate-700">250</td>
                                <td class="py-3.5 px-3 font-semibold text-slate-800">950.000đ</td>
                                <td class="py-3.5 px-3">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Hoàn thành
                                    </span>
                                </td>
                                <td class="py-3.5 pl-3 text-right">
                                    <button type="button" class="w-7 h-7 rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-100 transition cursor-pointer">•••</button>
                                </td>
                            </tr>

                            <!-- Đơn 2 -->
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3.5 pr-4 font-semibold text-[#0123a1]">#WT-1083</td>
                                <td class="py-3.5 px-3 text-slate-700 font-medium">Trần Thu Hà</td>
                                <td class="py-3.5 px-3 text-slate-600">Gói Plus 100</td>
                                <td class="py-3.5 px-3 text-slate-700">100</td>
                                <td class="py-3.5 px-3 font-semibold text-slate-800">390.000đ</td>
                                <td class="py-3.5 px-3">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-50 text-[#0123a1]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#0123a1]"></span>
                                        Đang xử lý
                                    </span>
                                </td>
                                <td class="py-3.5 pl-3 text-right">
                                    <button type="button" class="w-7 h-7 rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-100 transition cursor-pointer">•••</button>
                                </td>
                            </tr>

                            <!-- Đơn 3 -->
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3.5 pr-4 font-semibold text-[#0123a1]">#WT-1082</td>
                                <td class="py-3.5 px-3 text-slate-700 font-medium">Lê Hoàng Nam</td>
                                <td class="py-3.5 px-3 text-slate-600">Gói Starter 40</td>
                                <td class="py-3.5 px-3 text-slate-700">40</td>
                                <td class="py-3.5 px-3 font-semibold text-slate-800">160.000đ</td>
                                <td class="py-3.5 px-3">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Hoàn thành
                                    </span>
                                </td>
                                <td class="py-3.5 pl-3 text-right">
                                    <button type="button" class="w-7 h-7 rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-100 transition cursor-pointer">•••</button>
                                </td>
                            </tr>

                            <!-- Đơn 4 -->
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3.5 pr-4 font-semibold text-[#0123a1]">#WT-1081</td>
                                <td class="py-3.5 px-3 text-slate-700 font-medium">Phạm Quốc Bảo</td>
                                <td class="py-3.5 px-3 text-slate-600">Gói Plus 100</td>
                                <td class="py-3.5 px-3 text-slate-700">100</td>
                                <td class="py-3.5 px-3 font-semibold text-slate-800">390.000đ</td>
                                <td class="py-3.5 px-3">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#ff8b26]"></span>
                                        Chờ thanh toán
                                    </span>
                                </td>
                                <td class="py-3.5 pl-3 text-right">
                                    <button type="button" class="w-7 h-7 rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-100 transition cursor-pointer">•••</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <p class="text-xs text-slate-400 mt-4 pt-3 border-t border-slate-100">
                    Đang hiển thị 4 đơn hàng gần đây nhất
                </p>
            </section>
        </main>
    </div>

    {{-- ===================================================================== --}}
    {{-- CẤU HÌNH BIỂU ĐỒ CHART.JS                                             --}}
    {{-- ===================================================================== --}}
    <script>
        const ctx = document.getElementById('revenueChart').getContext('2d');

        // Tạo màu nền mờ nhẹ phía dưới đường xanh
        const gradient = ctx.createLinearGradient(0, 0, 0, 260);
        gradient.addColorStop(0, 'rgba(1, 35, 161, 0.08)');
        gradient.addColorStop(1, 'rgba(1, 35, 161, 0.0)');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['18/10', '19/10', '20/10', '21/10', '22/10', '23/10', '24/10'],
                datasets: [
                    {
                        label: 'Tuần đang chọn',
                        data: [4800000, 5600000, 6200000, 5800000, 7900000, 8200000, 10152000],
                        borderColor: '#0123a1',
                        backgroundColor: gradient,
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.35,
                        pointRadius: 3.5,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#0123a1',
                        pointBorderWidth: 2,
                        pointHoverRadius: 5,
                    },
                    {
                        label: 'Tuần trước',
                        data: [3900000, 4600000, 4400000, 5500000, 6500000, 6400000, 7300000],
                        borderColor: '#ff8b26',
                        borderWidth: 2,
                        borderDash: [5, 5],
                        fill: false,
                        tension: 0.35,
                        pointRadius: 0,
                        pointHoverRadius: 4,
                        pointHoverBackgroundColor: '#ff8b26',
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        display: false // Đã tự vẽ chú thích phía trên cho đẹp
                    },
                    tooltip: {
                        backgroundColor: '#0123a1',
                        padding: 10,
                        callbacks: {
                            label: function (context) {
                                return context.dataset.label + ': ' + context.parsed.y.toLocaleString('vi-VN') + 'đ';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#64748b', font: { size: 11 } }
                    },
                    y: {
                        beginAtZero: true,
                        max: 12000000,
                        grid: { color: '#f1f5f9' },
                        border: { display: false },
                        ticks: {
                            stepSize: 3000000,
                            color: '#64748b',
                            font: { size: 11 },
                            callback: function (value) {
                                return (value / 1000000) + 'tr';
                            }
                        }
                    }
                }
            }
        });
    </script>

</body>
</html>
