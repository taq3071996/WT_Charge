
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lịch sử chuyến đi - WT Charge</title>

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

        .page-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .subtitle {
            color: #6b7280;
            font-size: 14px;
        }

        .demo-note {
            background: #fef3c7;
            color: #92400e;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #e5e7eb;
            margin-bottom: 20px;
        }

        .trip-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .trip-heading h2 {
            color: #166534;
            margin-bottom: 8px;
        }

        .trip-date {
            font-size: 13px;
            color: #6b7280;
        }

        .badge {
            background: #dcfce7;
            color: #166534;
            border-radius: 20px;
            padding: 7px 12px;
            font-size: 13px;
            font-weight: bold;
        }

        .summary {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin: 20px 0;
        }

        .stat {
            background: #f4f7f5;
            border-radius: 8px;
            padding: 16px;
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
            font-size: 20px;
        }

        .trip-info {
            font-size: 14px;
            line-height: 1.8;
        }

        .actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 20px;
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

        .btn-outline {
            background: white;
            color: #166534;
            border: 1px solid #166534;
        }

        .btn-outline:hover {
            background: #dcfce7;
        }

        button:disabled {
            background: #e5e7eb;
            color: #6b7280;
            cursor: not-allowed;
        }

        @media (max-width: 768px) {
            .summary {
                grid-template-columns: 1fr 1fr;
            }

            .page-heading {
                align-items: flex-start;
            }
        }
    </style>
</head>

<body>

<header>WT Charge</header>

<main>

    <div class="page-heading">

        <div>
            <h1>Lịch sử chuyến đi</h1>

            <p class="subtitle">
                Quản lý và xem lại các chuyến đi đã lưu.
            </p>
        </div>

        <a href="{{ route('trip-planner') }}" class="btn">
            + Lập kế hoạch chuyến đi mới
        </a>

    </div>

    <div class="demo-note">
        Dữ liệu chuyến đi minh họa.
        Chưa kết nối cơ sở dữ liệu lịch sử chuyến đi.
    </div>

    <section class="card">

        <div class="trip-heading">

            <div>
                <h2>TP Hồ Chí Minh → Đà Lạt</h2>

                <span class="trip-date">
                    Ngày lập kế hoạch: 25/12/2026
                </span>
            </div>

            <span class="badge">
                Khả thi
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

        <div class="trip-info">
            <div>
                <strong>Loại xe:</strong> VinFast VF 8
            </div>

            <div>
                <strong>Mức pin ban đầu:</strong> 80%
            </div>

            <div>
                <strong>Gói sạc đề xuất:</strong> 30 kWh
            </div>
        </div>

        <div class="actions">

            <a
                href="{{ route('trip-planner.result', [
                    'start' => 'TP Hồ Chí Minh',
                    'destination' => 'Đà Lạt',
                    'vehicle' => 'vf8',
                    'battery' => 80
                ]) }}"
                class="btn btn-outline"
            >
                Xem chi tiết minh họa
            </a>

            <button type="button" disabled>
                Xóa chuyến đi
            </button>

        </div>

    </section>

    <a href="{{ route('trip-planner') }}"
       class="btn btn-outline">
        Quay lại lập kế hoạch chuyến đi
    </a>

</main>

</body>
</html>