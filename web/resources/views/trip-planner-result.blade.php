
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
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f5f7fa;
            color: #1f2937;
        }

        header {
            background: white;
            padding: 20px 5%;
            color: #0123a1;
            font-size: 22px;
            font-weight: bold;
        }

        main {
            max-width: 1200px;
            margin: auto;
            padding: 24px;
        }

        h1 {
            font-size: 26px;
            color: #0123a1;
        }

        h2 {
            font-size: 20px;
            margin-top: 0;
        }

        h3 {
            font-size: 16px;
        }

        .demo-note {
            background: #fef3c7;
            color: #92400e;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            line-height: 1.5;
        }

        .top-layout {
            display: grid;
            grid-template-columns: 320px minmax(0, 1fr);
            gap: 20px;
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #e5e7eb;
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
            font-size: 14px;
        }

        input, select {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            background: white;
        }

        button, .btn {
            display: inline-block;
            background: #ff8b26;
            color: #111827;
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            text-align: center;
        }

        button:hover, .btn:hover {
            background: #f57b15;
        }

        button:disabled {
            background: #d1d5db;
            color: #6b7280;
            cursor: not-allowed;
        }

        .btn-full {
            width: 100%;
        }

        .btn-outline {
            background: white;
            color: #0123a1;
            border: 1px solid #0123a1;
        }

        .btn-outline:hover {
            background: #e8edff;
        }

        .map {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 20px;
            min-width: 0;
        }

        #trip-map {
            width: 100%;
            height: 450px;
            border-radius: 8px;
            background: #e7efe7;
            z-index: 0;
        }

        .map-legend {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 12px;
            font-size: 13px;
            color: #374151;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .legend-dot {
            width: 11px;
            height: 11px;
            border-radius: 50%;
        }

        .legend-start {
            background: #166534;
        }

        .legend-station {
            background: #f59e0b;
        }

        .legend-destination {
            background: #dc2626;
        }

        .map-note {
            font-size: 12px;
            color: #6b7280;
            margin: 10px 0 0;
            line-height: 1.5;
        }

        .map-error {
            font-size: 13px;
            color: #b91c1c;
            margin-top: 10px;
        }

        .map-error:empty {
            display: none;
        }

        .summary {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
        }

        .stat span {
            display: block;
            color: #6b7280;
            font-size: 14px;
            margin-bottom: 8px;
        }

        .stat strong {
            color: #0123a1;
            font-size: 24px;
        }

        .stations {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .station {
            background: #f5f7fa;
            padding: 16px;
            border-radius: 8px;
        }

        .station h3 {
            color: #0123a1;
            margin-top: 0;
        }

        .station p {
            font-size: 14px;
            margin: 8px 0;
        }

        .package {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        .package strong {
            color: #0123a1;
        }

        .actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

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
                height: 300px;
            }
        }
    </style>
</head>

<body>

<header>WT Charge</header>

<main>

    <h1>Lập kế hoạch chuyến đi</h1>

    <div class="demo-note">
        Dữ liệu kết quả minh họa theo thiết kế Figma.
        Bản đồ đang hiển thị tuyến mẫu TP Hồ Chí Minh – Đà Lạt,
        chưa thay đổi theo thông tin nhập và chưa kết nối
        thuật toán tính toán lộ trình.
    </div>

    <div class="top-layout">

        <div class="card">

            <h2>Thông tin chuyến đi</h2>

            <label for="start">Điểm xuất phát</label>
            <input id="start" value="{{ request('start', 'TP Hồ Chí Minh') }}" readonly>

            <label for="destination">Điểm đến</label>
            <input id="destination" value="{{ request('destination', 'Đà Lạt') }}" readonly>

            <label for="vehicle">Loại xe</label>
            <input id="vehicle" value="{{ collect(config('trip_vehicles'))->collapse()->get(request('vehicle', 'vf8'), 'Không xác định') }}" readonly>

            <label for="battery">Mức pin hiện tại (%)</label>
            <input id="battery" type="number" value="{{ request('battery', 80) }}" readonly>

            <a href="{{ route('trip-planner') }}"
               class="btn btn-full">
                Tính toán lại
            </a>

        </div>

        <div class="map">

            <h2>Bản đồ lộ trình minh họa</h2>

            <div id="trip-map"
                 aria-label="Bản đồ lộ trình chuyến đi minh họa">
            </div>

            <div class="map-legend">

                <div class="legend-item">
                    <span class="legend-dot legend-start"></span>
                    Điểm xuất phát
                </div>

                <div class="legend-item">
                    <span class="legend-dot legend-station"></span>
                    Trạm sạc
                </div>

                <div class="legend-item">
                    <span class="legend-dot legend-destination"></span>
                    Điểm đến
                </div>

            </div>

            <p class="map-note">
                Đường nét đứt và vị trí trạm sạc chỉ là dữ liệu
                minh họa, không phải tuyến đường được tính toán
                hoặc vị trí trạm sạc đã xác minh.
            </p>

            <p id="map-error"
               class="map-error"
               role="alert"></p>

        </div>

    </div>

    <h2>Kết quả chuyến đi</h2>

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

    <section class="card">

        <h2>Danh sách trạm sạc trên lộ trình</h2>

        <div class="stations">

            <div class="station">
                <h3>Trạm sạc 1</h3>
                <p>Vị trí: Điểm dừng thứ nhất</p>
                <p>Công suất: 60 kW</p>
                <p>Năng lượng cần sạc: 15 kWh</p>
            </div>

            <div class="station">
                <h3>Trạm sạc 2</h3>
                <p>Vị trí: Điểm dừng thứ hai</p>
                <p>Công suất: 60 kW</p>
                <p>Năng lượng cần sạc: 10 kWh</p>
            </div>

        </div>

    </section>

    <section class="card">

        <h2>Gợi ý gói sạc phù hợp</h2>

        <div class="package">

            <div>
                <strong>Gói sạc đề xuất: 30 kWh</strong>
                <p>Tổng năng lượng cần sạc thêm: 25 kWh</p>
                <p>Gói sạc đáp ứng nhu cầu năng lượng cần thêm.</p>
            </div>

            <a href="{{ route('packages.index') }}"
               class="btn btn-outline">
                Xem gói sạc
            </a>

            <p>
                Gợi ý gói theo nhu cầu năng lượng sẽ được
                cập nhật khi có kết quả tính toán thực tế.
            </p>

        </div>

    </section>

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
            <form method="POST"
                action="{{ route('trip-planner.save') }}">
                @csrf

                <button type="submit">
                    Lưu chuyến đi
                </button>
            </form>
        @else
            <button type="button" disabled
                    title="Chưa có kết quả thực tế để lưu">
                Lưu chuyến đi
            </button>
        @endif

        <a href="{{ route('trip-planner.history') }}"
           class="btn btn-outline">
            Xem lại chuyến đi
        </a>

    </div>

</main>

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

        // Dữ liệu minh họa tạm thời.
        // Sẽ thay bằng dữ liệu trả về từ thuật toán của Sơn.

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
            mapError.textContent =
                'Một số ô bản đồ chưa tải được. Vui lòng kiểm tra Internet.';
        });

        const colors = {
            start: '#166534',
            station: '#f59e0b',
            destination: '#dc2626'
        };

        const routeCoordinates = demoRoute.map(function (point) {
            return [point.lat, point.lng];
        });

        const routeLine = L.polyline(routeCoordinates, {
            color: '#166534',
            weight: 4,
            opacity: 0.85,
            dashArray: '8, 7'
        }).addTo(map);

        demoRoute.forEach(function (point) {

            const popup = document.createElement('div');

            const title = document.createElement('strong');
            title.textContent = point.name;

            const description = document.createElement('p');
            description.textContent = point.description;

            popup.appendChild(title);
            popup.appendChild(description);

            L.circleMarker([point.lat, point.lng], {
                radius: 9,
                color: '#ffffff',
                weight: 2,
                fillColor: colors[point.type],
                fillOpacity: 1
            })
            .bindPopup(popup)
            .addTo(map);

        });

        map.fitBounds(routeLine.getBounds(), {
            padding: [20, 20],
            maxZoom: 12
        });

    });
</script>

</body>
</html>
