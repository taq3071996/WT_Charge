@extends('layouts.app')

@section('title', 'Lịch sử chuyến đi')

@section('full')
    <style>
        .trip-page {
            /* Tailwind bỏ khoảng cách mặc định của các thẻ này, đặt lại cho nội dung trang. */
            h1, h2, h3 { font-weight: bold; line-height: 1.3; }
            h1 { margin: 0 0 20px; font-size: 32px; }
            h2 { margin: 0 0 16px; font-size: 24px; }
            h3 { margin: 0 0 12px; font-size: 18px; }
            p { margin: 12px 0; }

            & {
                margin: 0;
                color: #1f2937;
            }

            & {
                max-width: 72rem;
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
                color: #0123a1;
                margin-bottom: 8px;
                overflow-wrap: anywhere;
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

            .badge-danger {
                background: #fee2e2;
                color: #991b1b;
            }

            .summary {
                display: grid;
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: 15px;
                margin: 20px 0;
            }

            .stat {
                background: #f5f7fa;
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
                color: #0123a1;
                font-size: 20px;
                overflow-wrap: anywhere;
            }

            .trip-info {
                font-size: 14px;
                line-height: 1.8;
                overflow-wrap: anywhere;
            }

            .actions {
                display: flex;
                gap: 12px;
                flex-wrap: wrap;
                margin-top: 20px;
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

            .btn-outline {
                background: white;
                color: #0123a1;
                border: 1px solid #0123a1;
            }

            .btn-outline:hover {
                background: #e8edff;
            }

            button:disabled {
                background: #e5e7eb;
                color: #6b7280;
                cursor: not-allowed;
            }

            .empty-state {
                text-align: center;
                padding: 45px 20px;
            }

            .empty-state h2 {
                color: #0123a1;
            }

            .empty-state p {
                color: #6b7280;
                line-height: 1.6;
                margin-bottom: 24px;
            }

            @media (max-width: 768px) {
                .summary {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                }

                .page-heading {
                    align-items: flex-start;
                }
            }

            @media (max-width: 480px) {
                & {
                    padding: 16px;
                }

                .card {
                    padding: 16px;
                }

                .actions .btn,
                .actions button {
                    width: 100%;
                }
            }
        }
    </style>

<div class="trip-page">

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

    @if($isDemo)
        <div class="demo-note">
            Dữ liệu chuyến đi minh họa.
            Chưa kết nối cơ sở dữ liệu lịch sử chuyến đi.
        </div>
    @endif

    @forelse($trips as $trip)

        <section class="card">

            <div class="trip-heading">

                <div>
                    <h2>
                        {{ $trip['origin_name'] }}
                        →
                        {{ $trip['destination_name'] }}
                    </h2>

                    <span class="trip-date">
                        Ngày lập kế hoạch:
                        {{ $trip['created_at'] }}
                    </span>
                </div>

                <span class="badge {{ $trip['feasible'] ? '' : 'badge-danger' }}">
                    {{ $trip['feasible'] ? 'Khả thi' : 'Không khả thi' }}
                </span>

            </div>

            <div class="summary">

                <div class="stat">
                    <span>Quãng đường</span>
                    <strong>
                        {{ isset($trip['total_distance_km'])
                            ? number_format($trip['total_distance_km'], 0, ',', '.') . ' km'
                            : '—' }}
                    </strong>
                </div>

                <div class="stat">
                    <span>Thời gian</span>
                    <strong>
                        {{ isset($trip['duration_hours'])
                            ? number_format($trip['duration_hours'], 1, ',', '.') . ' giờ'
                            : '—' }}
                    </strong>
                </div>

                <div class="stat">
                    <span>Năng lượng</span>
                    <strong>
                        {{ isset($trip['energy_kwh'])
                            ? $trip['energy_kwh'] . ' kWh'
                            : '—' }}
                    </strong>
                </div>

                <div class="stat">
                    <span>Điểm sạc</span>
                    <strong>
                        {{ isset($trip['stops_count'])
                            ? $trip['stops_count'] . ' trạm'
                            : '—' }}
                    </strong>
                </div>

            </div>

            <div class="trip-info">

                <div>
                    <strong>Loại xe:</strong>
                    {{ $trip['vehicle_name'] ?? 'Chưa xác định' }}
                </div>

                <div>
                    <strong>Mức pin ban đầu:</strong>
                    {{ $trip['start_battery_percent'] }}%
                </div>

                <div>
                    <strong>Gói sạc đề xuất:</strong>
                    {{ $trip['suggested_package'] ?? 'Chưa có đề xuất' }}
                </div>

                @if(!$trip['feasible'] && !empty($trip['reason']))
                    <div>
                        <strong>Lý do:</strong>
                        {{ $trip['reason'] }}
                    </div>
                @endif

            </div>

            <div class="actions">

                @if($isDemo && $trip['feasible'] && !empty($trip['vehicle_code']))
                    <a
                        href="{{ route('trip-planner.result', [
                            'start' => $trip['origin_name'],
                            'destination' => $trip['destination_name'],
                            'vehicle' => $trip['vehicle_code'],
                            'battery' => $trip['start_battery_percent']
                        ]) }}"
                        class="btn btn-outline"
                    >
                        Xem chi tiết minh họa
                    </a>
                @elseif(!$isDemo && !empty($trip['id']))
                    <a href="{{ route('trip-planner.detail', ['trip' => $trip['id']]) }}"
                    class="btn btn-outline">
                        Xem chi tiết
                    </a>
                @else
                    <button type="button" disabled>
                        Xem chi tiết
                    </button>
                @endif


                <button type="button" disabled>
                    Xóa chuyến đi
                </button>

            </div>

        </section>

    @empty

        <section class="card empty-state">

            <h2>Chưa có chuyến đi nào</h2>

            <p>
                Bạn chưa có lịch sử chuyến đi.
                Hãy bắt đầu lập kế hoạch cho chuyến đi đầu tiên.
            </p>

            <a href="{{ route('trip-planner') }}" class="btn">
                Lập kế hoạch ngay
            </a>

        </section>

    @endforelse

    <a href="{{ route('trip-planner') }}"
       class="btn btn-outline">
        Quay lại lập kế hoạch chuyến đi
    </a>
</div>
@endsection
