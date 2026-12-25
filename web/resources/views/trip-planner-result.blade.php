
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kết quả chuyến đi - WT Charge</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f7f5;
            color: #1f2937;
        }

        header {
            background: white;
            padding: 20px 5%;
            color: #166534;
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
            color: #166534;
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
        }

        .top-layout {
            display: grid;
            grid-template-columns: 320px 1fr;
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
            background: #16a34a;
            color: white;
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
            background: #15803d;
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
            color: #166534;
            border: 1px solid #166534;
        }

        .btn-outline:hover {
            background: #dcfce7;
        }

        .map {
            background: #e7efe7;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }

        .map svg {
            width: 100%;
            height: auto;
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
            color: #166534;
            font-size: 24px;
        }

        .stations {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .station {
            background: #f4f7f5;
            padding: 16px;
            border-radius: 8px;
        }

        .station h3 {
            color: #166534;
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
            color: #166534;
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
        }
    </style>
</head>

<body>

<header>WT Charge</header>

<main>

    <h1>Lập kế hoạch chuyến đi</h1>

    <div class="demo-note">
        Dữ liệu minh họa theo thiết kế Figma.
        Chưa kết nối thuật toán tính toán lộ trình thực tế.
    </div>

    <div class="top-layout">

        <div class="card">

            <h2>Thông tin chuyến đi</h2>

            <label for="start">Điểm xuất phát</label>
            <input id="start" value="{{ request('start', 'TP Hồ Chí Minh') }}" readonly>

            <label for="destination">Điểm đến</label>
            <input id="destination" value="{{ request('destination', 'Đà Lạt') }}" readonly>

            <label for="vehicle">Loại xe</label>
            <input id="vehicle" value="{{ 'VinFast VF ' . substr(request('vehicle', 'vf8'), 2) }}" readonly>

            <label for="battery">Mức pin hiện tại (%)</label>
            <input id="battery" type="number" value="{{ request('battery', 80) }}" readonly>

            <a href="{{ route('trip-planner') }}"
               class="btn btn-full">
                Tính toán lại
            </a>

        </div>

        <div class="map">

            <svg viewBox="0 0 600 350"
                 role="img"
                 aria-label="Sơ đồ lộ trình minh họa">

                <polyline
                    points="50,300 130,250 130,200 310,200 390,100 540,30"
                    fill="none"
                    stroke="#166534"
                    stroke-width="4"
                    stroke-linejoin="round"
                />

                <circle cx="50" cy="300" r="7" fill="#166534"/>
                <circle cx="130" cy="200" r="7" fill="#f59e0b"/>
                <circle cx="390" cy="100" r="7" fill="#f59e0b"/>
                <circle cx="540" cy="30" r="7" fill="#dc2626"/>

                <g font-size="13" fill="#374151">
                    <text x="55" y="320">TP Hồ Chí Minh</text>
                    <text x="105" y="185">Trạm sạc 1</text>
                    <text x="400" y="120">Trạm sạc 2</text>
                    <text x="510" y="18">Đà Lạt</text>
                </g>

                <rect x="445" y="255" width="145" height="85"
                      rx="6" fill="white"/>

                <circle cx="460" cy="272" r="4" fill="#166534"/>
                <circle cx="460" cy="295" r="4" fill="#f59e0b"/>
                <circle cx="460" cy="318" r="4" fill="#dc2626"/>

                <g font-size="12" fill="#374151">
                    <text x="470" y="276">Điểm xuất phát</text>
                    <text x="470" y="299">Trạm sạc</text>
                    <text x="470" y="322">Điểm đến</text>
                </g>

            </svg>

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

            <button type="button" disabled>
                Xem gói sạc
            </button>

        </div>

    </section>

    <div class="actions">

        <button type="button" disabled>
            Lưu chuyến đi
        </button>

        <a href="{{ route('trip-planner.history') }}"
           class="btn btn-outline">
            Xem lại chuyến đi
        </a>

    </div>

</main>

</body>
</html>
