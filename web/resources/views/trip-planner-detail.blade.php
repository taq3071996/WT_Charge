@extends('layouts.app')

@section('title', 'Chi tiết chuyến đi')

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

            h1, h2 { color: #0123a1; }

            .card {
                background: white;
                padding: 24px;
                border-radius: 12px;
                border: 1px solid #e5e7eb;
                margin-bottom: 20px;
                overflow-wrap: anywhere;
            }

            .summary {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 15px;
            }

            .stat {
                background: #f5f7fa;
                padding: 16px;
                border-radius: 8px;
            }

            .stat strong {
                display: block;
                color: #0123a1;
                margin-top: 8px;
            }

            .badge {
                display: inline-block;
                padding: 8px 14px;
                border-radius: 20px;
                background: #dcfce7;
                color: #166534;
                font-weight: bold;
            }

            .badge-danger {
                background: #fee2e2;
                color: #991b1b;
            }

            .btn {
                display: inline-block;
                padding: 12px 20px;
                background: #ff8b26;
                color: #111827;
                border-radius: 6px;
                text-decoration: none;
                font-weight: bold;
                margin: 5px 8px 5px 0;
            }

            .stop {
                background: #f5f7fa;
                padding: 16px;
                border-radius: 8px;
                margin-bottom: 12px;
            }

            @media (max-width: 600px) {
                .summary {
                    grid-template-columns: 1fr;
                }

                & { padding: 16px; }
            }
        }
    </style>

<div class="trip-page">

    <h1>Chi tiết chuyến đi</h1>

    <section class="card">

        <h2>
            {{ $trip->origin_name }}
            &rarr;
            {{ $trip->destination_name }}
        </h2>

        <p>
            Ngày lập kế hoạch:
            {{ $trip->created_at->copy()->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}
        </p>

        <span class="badge {{ $trip->feasible ? '' : 'badge-danger' }}">
            {{ $trip->feasible ? 'Khả thi' : 'Không khả thi' }}
        </span>

        @if(!$trip->feasible && $trip->reason)
            <p><strong>Lý do:</strong> {{ $trip->reason }}</p>
        @endif

    </section>

    <section class="card">

        <h2>Thông tin phương tiện</h2>

        <p>
            <strong>Loại xe:</strong>
            {{ $trip->vehicle_name ?? $trip->vehicle?->name ?? 'Chưa xác định' }}
        </p>

        <p>
            <strong>Dung lượng pin:</strong>
            {{ $trip->battery_kwh }} kWh
        </p>

        <p>
            <strong>Mức tiêu thụ:</strong>
            {{ $trip->consumption_kwh_per_100km }} kWh/100 km
        </p>

        <p>
            <strong>Mức pin ban đầu:</strong>
            {{ $trip->start_battery_percent }}%
        </p>

    </section>

    <section class="card">

        <h2>Kết quả chuyến đi</h2>

        <div class="summary">

            <div class="stat">
                Quãng đường
                <strong>
                    {{ $trip->total_distance_km !== null
                        ? $trip->total_distance_km . ' km'
                        : 'Chưa có dữ liệu' }}
                </strong>
            </div>

            <div class="stat">
                Thời gian di chuyển
                <strong>
                    {{ $trip->driving_minutes !== null
                        ? $trip->driving_minutes . ' phút'
                        : 'Chưa có dữ liệu' }}
                </strong>
            </div>

            <div class="stat">
                Thời gian sạc
                <strong>
                    {{ $trip->charging_minutes !== null
                        ? $trip->charging_minutes . ' phút'
                        : 'Chưa có dữ liệu' }}
                </strong>
            </div>

            <div class="stat">
                Năng lượng cần sạc
                <strong>
                    {{ $trip->total_charge_kwh !== null
                        ? $trip->total_charge_kwh . ' kWh'
                        : 'Chưa có dữ liệu' }}
                </strong>
            </div>

            <div class="stat">
                Mức pin khi đến nơi
                <strong>
                    {{ $trip->arrival_battery_percent !== null
                        ? $trip->arrival_battery_percent . '%'
                        : 'Chưa có dữ liệu' }}
                </strong>
            </div>

            <div class="stat">
                Số điểm dừng sạc
                <strong>{{ $trip->stops->count() }}</strong>
            </div>

        </div>

    </section>

    <section class="card">

        <h2>Danh sách điểm dừng sạc</h2>

        @forelse($trip->stops as $stop)

            <div class="stop">

                <h3>Điểm dừng {{ $stop->stop_order }}</h3>

                <p>
                    Khoảng cách từ điểm xuất phát:
                    {{ $stop->distance_from_start_km }} km
                </p>

                <p>
                    Pin khi đến:
                    {{ $stop->arrival_battery_percent }}%
                </p>

                <p>
                    Pin khi rời đi:
                    {{ $stop->departure_battery_percent }}%
                </p>

                <p>
                    Năng lượng sạc:
                    {{ $stop->charge_kwh }} kWh
                </p>

                <p>
                    Thời gian sạc:
                    {{ $stop->charge_minutes }} phút
                </p>

            </div>

        @empty

            <p>Không có điểm dừng sạc được lưu.</p>

        @endforelse

    </section>

    <section class="card">

        <h2>Gói sạc đề xuất</h2>

        <p>
            {{ $trip->suggestedPackage?->name ?? 'Chưa có đề xuất' }}
        </p>

    </section>

    <a href="{{ route('trip-planner.history') }}" class="btn">
        Quay lại lịch sử
    </a>

    <a href="{{ route('trip-planner') }}" class="btn">
        Lập chuyến đi mới
    </a>
</div>
@endsection
