<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kết quả chuyến đi - WT Charge</title>

    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
        crossorigin=""
    >

    <style>
        :root {
            --primary: #0123a1;
            --accent: #ff8b26;
            --background: #f5f7fa;
            --text: #1f2937;
            --muted: #64748b;
            --border: #e5e7eb;
            --available: #16a34a;
            --busy: #f59e0b;
            --maintenance: #dc2626;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: var(--background);
            color: var(--text);
        }

        header {
            background: white;
            padding: 20px 5%;
            color: var(--primary);
            font-size: 22px;
            font-weight: bold;
            border-bottom: 1px solid var(--border);
        }

        main {
            max-width: 1200px;
            margin: auto;
            padding: 24px;
        }

        h1 {
            font-size: 26px;
            color: var(--primary);
            margin: 0 0 20px;
        }

        h2 {
            font-size: 20px;
            margin: 0 0 18px;
        }

        h3 {
            font-size: 16px;
        }

        .demo-note {
            background: #fffbeb;
            color: #92400e;
            padding: 14px 16px;
            border: 1px solid #fde68a;
            border-left: 4px solid #f59e0b;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            line-height: 1.6;
        }

        .top-layout {
            display: grid;
            grid-template-columns: 300px minmax(0, 1fr);
            align-items: start;
            gap: 20px;
            margin-bottom: 24px;
        }

        .card,
        .map {
            background: white;
            border-radius: 12px;
            border: 1px solid var(--border);
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05);
        }

        .card {
            padding: 20px;
            margin-bottom: 20px;
        }

        .top-layout > .card {
            height: fit-content;
            margin-bottom: 0;
        }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 7px;
            font-size: 14px;
        }

        input,
        select {
            width: 100%;
            padding: 12px;
            margin-bottom: 16px;
            border: 1px solid #d1d5db;
            border-radius: 7px;
            background: white;
            font-size: 14px;
            color: var(--text);
        }

        input[readonly] {
            background: #f8fafc;
        }

        button,
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--accent);
            color: #111827;
            padding: 12px 20px;
            border: 1px solid transparent;
            border-radius: 7px;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            text-align: center;
            transition: background 0.2s;
        }

        button:hover,
        .btn:hover {
            background: #f57b15;
        }

        button:disabled {
            background: #e5e7eb;
            color: #9ca3af;
            cursor: not-allowed;
        }

        .btn-full {
            width: 100%;
        }

        .btn-outline {
            background: white;
            color: var(--primary);
            border: 1px solid var(--primary);
        }

        .btn-outline:hover {
            background: #e8edff;
        }

        /* Map layout */

        .map {
            padding: 18px;
            min-width: 0;
        }

        .map-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 14px;
        }

        .map-header h2 {
            margin: 0;
        }

        .map-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 6px;
            background: #eff6ff;
            color: var(--primary);
            font-size: 11px;
            font-weight: 600;
        }

        #trip-map {
            width: 100%;
            height: 420px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: #e7efe7;
            z-index: 0;
        }

        /* Map legends */

        .legend-panel {
            margin-top: 14px;
            padding: 14px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 9px;
        }

        .legend-group + .legend-group {
            border-top: 1px solid #e2e8f0;
            margin-top: 12px;
            padding-top: 12px;
        }

        .legend-heading {
            font-size: 12px;
            font-weight: 700;
            color: #475569;
            margin: 0 0 10px;
        }

        .map-legend {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 0;
            min-height: 24px;
            font-size: 12px;
            color: #374151;
            line-height: 1.5;
        }

        .legend-dot {
            display: inline-block;
            width: 12px;
            height: 12px;
            min-width: 12px;
            flex-shrink: 0;
            border-radius: 50%;
        }

        .legend-available {
            background: var(--available);
        }

        .legend-busy {
            background: var(--busy);
        }

        .legend-maintenance {
            background: var(--maintenance);
        }

        .legend-route-marker {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 23px;
            height: 23px;
            min-width: 23px;
            flex-shrink: 0;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            font-size: 11px;
            font-weight: bold;
        }

        .map-note {
            font-size: 12px;
            color: var(--muted);
            margin: 12px 0 0;
            line-height: 1.6;
        }

        .map-notice {
            padding: 10px 12px;
            background: #f1f5f9;
            border-left: 3px solid #94a3b8;
            border-radius: 4px;
        }

        .map-error {
            font-size: 13px;
            color: #b91c1c;
            margin-top: 10px;
            line-height: 1.5;
        }

        .map-error:empty {
            display: none;
        }

        /* Route markers */

        .route-marker-icon {
            background: transparent;
            border: none;
        }

        .route-marker {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 28px;
            height: 28px;
            background: var(--primary);
            color: white;
            border: 2px solid white;
            border-radius: 50%;
            font-size: 12px;
            font-weight: bold;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.25);
        }

        .station-popup strong {
            display: block;
            color: var(--primary);
            font-size: 14px;
            margin-bottom: 8px;
        }

        .station-popup p {
            margin: 5px 0;
            font-size: 12px;
        }

        /* Trip summary */

        .section-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 15px;
        }

        .section-heading h2 {
            margin: 0;
        }

        .summary {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 15px;
            margin-bottom: 24px;
        }

        .stat {
            background: white;
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 3px 10px rgba(15, 23, 42, 0.04);
        }

        .stat span {
            display: block;
            color: #6b7280;
            font-size: 13px;
            margin-bottom: 10px;
        }

        .stat strong {
            color: var(--primary);
            font-size: 24px;
        }

        /* Charging stops */

        .stations {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .station {
            background: #f8fafc;
            padding: 16px;
            border: 1px solid #e2e8f0;
            border-radius: 9px;
        }

        .station-heading {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
        }

        .station-number {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            min-width: 28px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            font-size: 13px;
            font-weight: bold;
        }

        .station h3 {
            color: var(--primary);
            margin: 0;
        }

        .station p {
            font-size: 14px;
            margin: 8px 0;
            line-height: 1.5;
        }

        /* Charging package */

        .package {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
        }

        .package-info {
            flex: 1;
            min-width: 0;
        }

        .package strong {
            color: var(--primary);
            font-size: 18px;
        }

        .package p {
            font-size: 14px;
            line-height: 1.6;
            margin: 8px 0;
        }

        .package .btn {
            flex-shrink: 0;
        }

        .package .package-note {
            color: var(--muted);
            font-size: 12px;
        }

        /* Actions */

        .actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 24px;
            padding-bottom: 20px;
        }

        .actions form {
            margin: 0;
        }

        /* Responsive layout */

        @media (max-width: 768px) {
            .top-layout {
                grid-template-columns: 1fr;
            }

            .summary {
                grid-template-columns: 1fr 1fr;
            }

            .stations {
                grid-template-columns: 1fr;
            }

            .package {
                flex-direction: column;
                align-items: flex-start;
            }

            #trip-map {
                height: 320px;
            }
        }

        @media (max-width: 480px) {
            main {
                padding: 15px;
            }

            h1 {
                font-size: 22px;
            }

            h2 {
                font-size: 18px;
            }

            .card,
            .map {
                padding: 14px;
            }

            .map-legend {
                grid-template-columns: 1fr;
                gap: 8px;
            }

            .stat {
                padding: 15px 10px;
            }

            .stat strong {
                font-size: 20px;
            }

            .actions {
                flex-direction: column;
            }

            .actions .btn,
            .actions button,
            .actions form {
                width: 100%;
            }

            .package .btn {
                width: 100%;
            }
        }
                /* Fix Leaflet layer controls */

        .leaflet-control-layers label {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 6px 0;
            font-size: 12px;
            font-weight: 400;
        }

        .leaflet-control-layers label > span {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .leaflet-control-layers input {
            width: auto;
            height: auto;
            margin: 0;
            padding: 0;
            top: 0;
        }

        .leaflet-control-layers-expanded {
            padding: 10px 12px;
            border-radius: 8px;
        }
    </style>
</head>

<body>

<header>
    WT Charge
</header>

<main>

    <h1>Lập kế hoạch chuyến đi</h1>

    <div class="demo-note">
        <strong>Lưu ý:</strong>
        Dữ liệu kết quả minh họa theo thiết kế Figma.
        Bản đồ đang hiển thị tuyến mẫu TP Hồ Chí Minh – Đà Lạt,
        chưa thay đổi theo thông tin nhập và chưa kết nối
        thuật toán tính toán lộ trình.
        Danh sách trạm sạc trên bản đồ được tải từ
        bộ dữ liệu chung của dự án.
    </div>

    <div class="top-layout">

        <!-- Trip information -->

        <div class="card">

            <h2>Thông tin chuyến đi</h2>

            <label for="start">
                Điểm xuất phát
            </label>

            <input id="start" value="{{ request('start', 'TP Hồ Chí Minh') }}"
                readonly
            >

            <label for="destination">
                Điểm đến
            </label>

            <input id="destination" value="{{ request('destination', 'Đà Lạt') }}"
                readonly
            >

            <label for="vehicle">
                Loại xe
            </label>

            <input id="vehicle" value="{{ collect(config('trip_vehicles'))->collapse()->get(request('vehicle', 'vf8'), 'Không xác định') }}"
                readonly
            >

            <label for="battery">
                Mức pin hiện tại (%)
            </label>

            <input id="battery" type="number" value="{{ request('battery', 80) }}"
                readonly
            >

            <a href="{{ route('trip-planner') }}"
               class="btn btn-full">
                Tính toán lại
            </a>

        </div>

        <!-- Interactive map -->

        <div class="map">

            <div class="map-header">

                <h2>Bản đồ lộ trình minh họa</h2>

                <span class="map-badge">
                    Dữ liệu mô phỏng
                </span>

            </div>

            <div
                id="trip-map"
                aria-label="Bản đồ lộ trình chuyến đi minh họa"
            ></div>

            <!-- Map legend panel -->

            <div class="legend-panel">

                <div class="legend-group">

                    <p class="legend-heading">
                        Tuyến đường minh họa
                    </p>

                    <div class="map-legend">

                        <div class="legend-item">

                            <span class="legend-route-marker">
                                A
                            </span>

                            <span>Điểm xuất phát</span>

                        </div>

                        <div class="legend-item">

                            <span class="legend-route-marker">
                                1
                            </span>

                            <span>Điểm dừng sạc</span>

                        </div>

                        <div class="legend-item">

                            <span class="legend-route-marker">
                                B
                            </span>

                            <span>Điểm đến</span>

                        </div>

                    </div>

                </div>

                <div class="legend-group">

                    <p class="legend-heading">
                        Trạng thái trạm sạc từ bộ dữ liệu
                    </p>

                    <div class="map-legend">

                        <div class="legend-item">

                            <span class="legend-dot legend-available">
                            </span>

                            <span>Khả dụng</span>

                        </div>

                        <div class="legend-item">

                            <span class="legend-dot legend-busy">
                            </span>

                            <span>Đang bận</span>

                        </div>

                        <div class="legend-item">

                            <span class="legend-dot legend-maintenance">
                            </span>

                            <span>Bảo trì</span>

                        </div>

                    </div>

                </div>

            </div>

            <p class="map-note map-notice">
                Đường nét đứt màu xanh và các điểm A, B,
                1, 2 là tuyến đường minh họa.
                Các chấm màu xanh lá, cam và đỏ là trạm sạc
                từ bộ dữ liệu dự án, không phải dữ liệu
                trạng thái theo thời gian thực.
            </p>

            <p
                id="map-error"
                class="map-error"
                role="alert"
            ></p>

        </div>

    </div>

    <!-- Trip summary -->

    <div class="section-heading">

        <h2>Kết quả chuyến đi</h2>

        <span class="map-badge">
            Kết quả minh họa
        </span>

    </div>

    <div class="summary">

        <div class="stat">

            <span>Quãng đường</span>

            <strong>310 km</strong>

        </div>

        <div class="stat">

            <span>Thời gian</span>

            <strong>6,5 giờ</strong>

        </div>

        <div class="stat">

            <span>Năng lượng</span>

            <strong>65 kWh</strong>

        </div>

        <div class="stat">

            <span>Điểm sạc</span>

            <strong>2 trạm</strong>

        </div>

    </div>

    <!-- Charging stops -->

    <section class="card">

        <div class="section-heading">

            <h2>Danh sách trạm sạc trên lộ trình</h2>

            <span class="map-badge">
                Minh họa
            </span>

        </div>

        <div class="stations">

            <div class="station">

                <div class="station-heading">

                    <span class="station-number">1</span>

                    <h3>Trạm sạc 1</h3>

                </div>

                <p>Vị trí: Điểm dừng thứ nhất</p>

                <p>Công suất: 60 kW</p>

                <p>Năng lượng cần sạc: 15 kWh</p>

            </div>

            <div class="station">

                <div class="station-heading">

                    <span class="station-number">2</span>

                    <h3>Trạm sạc 2</h3>

                </div>

                <p>Vị trí: Điểm dừng thứ hai</p>

                <p>Công suất: 60 kW</p>

                <p>Năng lượng cần sạc: 10 kWh</p>

            </div>

        </div>

        <p class="map-note">
            Các điểm dừng sạc trên đây là dữ liệu minh họa,
            chưa được lựa chọn bằng thuật toán lập lịch trình.
        </p>

    </section>

    <!-- Charging package suggestion -->

    <section class="card">

        <div class="section-heading">
            <h2>Gợi ý gói sạc phù hợp</h2>
            <span class="map-badge">Minh họa</span>
        </div>

        <div class="package">

            <div class="package-info">

                @if ($suggestedPackage)

                    <strong>
                        Gói sạc đề xuất:
                        {{ $suggestedPackage->name }}
                        - {{ $suggestedPackage->kwh }} kWh
                    </strong>

                    <p>
                        Giá gói:
                        {{ number_format($suggestedPackage->price, 0, ',', '.') }} đ
                    </p>

                    <p>
                        Hạn sử dụng:
                        {{ $suggestedPackage->validity_days }} ngày
                    </p>

                @else

                    <strong>
                        Chưa có gói sạc phù hợp
                    </strong>

                    <p>
                        Không có gói đơn lẻ đang bán
                        đủ đáp ứng nhu cầu năng lượng.
                    </p>

                @endif

                <p>
                    Tổng năng lượng cần sạc thêm:
                    {{ $demoChargingNeed }} kWh
                </p>

                <p class="package-note">
                    Nhu cầu năng lượng là dữ liệu minh họa.
                    Gói sạc được lựa chọn từ dữ liệu cửa hàng
                    và sẽ cập nhật khi tích hợp thuật toán thực tế.
                </p>

            </div>

            <a href="{{ route('packages.index', ['need' => $demoChargingNeed]) }}"
               class="btn btn-outline">
                Xem gói sạc
            </a>

        </div>

    </section>

    <!-- Save and history actions -->

    <div class="actions">

        @php
            $savedResult = session('trip_planner_result');

            $canSave = auth()->check()
                && is_array($savedResult)
                && ($savedResult['is_demo'] ?? true) === false
                && ($savedResult['user_id'] ?? null) === auth()->id()
                && is_array($savedResult['data'] ?? null);
        @endphp

        @if($canSave)

            <form
                method="POST"
                action="{{ route('trip-planner.save') }}"
            >

                @csrf

                <button type="submit">
                    Lưu chuyến đi
                </button>

            </form>

        @else

            <button
                type="button"
                disabled
                title="Chưa có kết quả thực tế để lưu"
            >
                Lưu chuyến đi
            </button>

        @endif

        <a
            href="{{ route('trip-planner.history') }}"
            class="btn btn-outline"
        >
            Xem lại chuyến đi
        </a>

    </div>

</main>

<!-- Leaflet library -->

<script
    src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
    crossorigin=""
></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        const mapError = document.getElementById('map-error');

        if (typeof L === 'undefined') {

            mapError.textContent =
                'Không thể tải bản đồ. Vui lòng kiểm tra kết nối Internet.';

            return;

        }

        // Display map errors without overwriting existing messages.

        function showMapError(message) {

            if (!mapError.textContent.includes(message)) {

                mapError.textContent = mapError.textContent
                    ? mapError.textContent + ' ' + message
                    : message;

            }

        }

        // Temporary demonstration route.
        // Replace with actual algorithm results later.

        const demoRoute = [
            {
                name: 'TP Hồ Chí Minh',
                lat: 10.8231,
                lng: 106.6297,
                type: 'start',
                description: 'Điểm xuất phát minh họa'
            },
            {
                name: 'Trạm sạc 1',
                lat: 10.9574,
                lng: 107.2260,
                type: 'station',
                description: 'Trạm giả định · 60 kW · Sạc 15 kWh'
            },
            {
                name: 'Trạm sạc 2',
                lat: 11.5475,
                lng: 107.8078,
                type: 'station',
                description: 'Trạm giả định · 60 kW · Sạc 10 kWh'
            },
            {
                name: 'Đà Lạt',
                lat: 11.9404,
                lng: 108.4583,
                type: 'destination',
                description: 'Điểm đến minh họa'
            }
        ];

        // Initialize Leaflet map.

        const map = L.map('trip-map').setView(
            [11.4, 107.5],
            8
        );

        const tileLayer = L.tileLayer(
            'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
            {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }
        ).addTo(map);

        tileLayer.on('tileerror', function () {

            showMapError(
                'Một số ô bản đồ chưa tải được. Vui lòng kiểm tra Internet.'
            );

        });

        // Charging station status colors.

        const stationColors = {
            available: '#16a34a',
            busy: '#f59e0b',
            maintenance: '#dc2626'
        };

        const stationStatuses = {
            available: 'Khả dụng',
            busy: 'Đang bận',
            maintenance: 'Bảo trì'
        };

        // Separate map layers.

        const stationLayer = L.layerGroup().addTo(map);

        const routeLayer = L.layerGroup().addTo(map);

        // Load charging stations from the shared API.

        fetch(@json(url('/api/stations')))

            .then(function (response) {

                if (!response.ok) {

                    throw new Error('Station API error');

                }

                return response.json();

            })

            .then(function (stations) {

                if (!Array.isArray(stations)) {

                    throw new Error('Invalid station data');

                }

                stations.forEach(function (station) {

                    const lat = Number(station.lat);

                    const lng = Number(station.lng);

                    if (
                        station.lat === null ||
                        station.lng === null ||
                        station.lat === '' ||
                        station.lng === '' ||
                        !Number.isFinite(lat) ||
                        !Number.isFinite(lng) ||
                        lat < -90 ||
                        lat > 90 ||
                        lng < -180 ||
                        lng > 180
                    ) {

                        return;

                    }

                    const popup = document.createElement('div');

                    popup.className = 'station-popup';

                    const title = document.createElement('strong');

                    title.textContent = station.name;

                    popup.appendChild(title);

                    const details = [

                        'Khu vực: ' +
                            station.province,

                        'Công suất: ' +
                            station.power_kw +
                            ' kW',

                        'Cổng trống: ' +
                            station.available_ports +
                            '/' +
                            station.total_ports,

                        'Trạng thái: ' +
                            (
                                stationStatuses[station.status]
                                || 'Không xác định'
                            )

                    ];

                    details.forEach(function (detail) {

                        const p = document.createElement('p');

                        p.textContent = detail;

                        popup.appendChild(p);

                    });

                    L.circleMarker(
                        [lat, lng],
                        {
                            radius: 6,
                            color: '#ffffff',
                            weight: 1.5,
                            fillColor:
                                stationColors[station.status]
                                || '#64748b',
                            fillOpacity: 0.9
                        }
                    )
                    .bindPopup(popup)
                    .addTo(stationLayer);

                });

            })

            .catch(function () {

                showMapError(
                    'Không thể tải danh sách trạm sạc.'
                );

            });

        // Draw the demonstration route.

        const routeCoordinates = demoRoute.map(function (point) {

            return [point.lat, point.lng];

        });

        const routeLine = L.polyline(
            routeCoordinates,
            {
                color: '#0123a1',
                weight: 4,
                opacity: 0.9,
                dashArray: '8, 6'
            }
        ).addTo(routeLayer);

        // Add numbered route markers: A, 1, 2, B.

        let stopNumber = 0;

        demoRoute.forEach(function (point) {

            let markerLabel;

            if (point.type === 'start') {

                markerLabel = 'A';

            } else if (point.type === 'destination') {

                markerLabel = 'B';

            } else {

                stopNumber++;

                markerLabel = String(stopNumber);

            }

            const routeIcon = L.divIcon({
                className: 'route-marker-icon',

                html:
                    '<div class="route-marker">' +
                    markerLabel +
                    '</div>',

                iconSize: [28, 28],

                iconAnchor: [14, 14],

                popupAnchor: [0, -14]
            });

            const popup = document.createElement('div');

            popup.className = 'station-popup';

            const title = document.createElement('strong');

            title.textContent = point.name;

            const description = document.createElement('p');

            description.textContent = point.description;

            popup.appendChild(title);

            popup.appendChild(description);

            L.marker(
                [point.lat, point.lng],
                {
                    icon: routeIcon,
                    zIndexOffset: 1000
                }
            )
            .bindPopup(popup)
            .addTo(routeLayer);

        });

        // Allow users to toggle map layers.

        L.control.layers(
            null,
            {
                'Tuyến đường minh họa': routeLayer,
                'Trạm sạc từ bộ dữ liệu': stationLayer
            },
            {
                position: 'topright',
                collapsed: true
            }
        ).addTo(map);

        // Fit the map to the demonstration route.

        map.fitBounds(
            routeLine.getBounds(),
            {
                padding: [30, 30],
                maxZoom: 12
            }
        );

    });
</script>

</body>
</html>