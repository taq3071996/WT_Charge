@extends('layouts.app')

@section('title', 'Thông báo lỗi chuyến đi')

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

            input.is-invalid {
                border: 1px solid #dc2626;
                background: #fef2f2;
                margin-bottom: 6px;
            }

            .error-message {
                color: #dc2626;
                font-size: 13px;
                margin-bottom: 15px;
                line-height: 1.5;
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
                background: #e5e7eb;
                border-radius: 12px;
                padding: 15px;
                margin-bottom: 20px;
                min-height: 350px;
                display: flex;
                align-items: center;
                justify-content: center;
                color: #6b7280;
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

            .empty-state {
                text-align: center;
                color: #6b7280;
                padding: 25px;
                font-size: 14px;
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

                .map {
                    min-height: 250px;
                }
            }
        }
    </style>

<div class="trip-page">

@php
    $input = $input ?? request()->only([
        'start',
        'destination',
        'vehicle',
        'battery'
    ]);

    $fieldErrors = $fieldErrors ?? [
        'battery' => 'Mức pin phải nằm trong khoảng 0–100%.'
    ];

    $vehicles ??= collect(config('trip_vehicles'))->collapse()->all();

    $start = is_scalar($input['start'] ?? null)
        ? $input['start'] : '';

    $destination = is_scalar($input['destination'] ?? null)
        ? $input['destination'] : '';

    $vehicle = is_string($input['vehicle'] ?? null)
        ? $input['vehicle'] : '';

    $battery = is_scalar($input['battery'] ?? null)
        ? $input['battery'] : '';
@endphp

    <h1>Lập kế hoạch chuyến đi</h1>

    <div class="top-layout">

        <div class="card">

            <h2>Thông tin chuyến đi</h2>

            <label for="start">Điểm xuất phát</label>

            <input
                id="start"
                value="{{ $start }}"
                class="{{ isset($fieldErrors['start']) ? 'is-invalid' : '' }}"
                readonly
            >

            @if(isset($fieldErrors['start']))
                <div class="error-message">
                    {{ $fieldErrors['start'] }}
                </div>
            @endif

            <label for="destination">Điểm đến</label>

            <input
                id="destination"
                value="{{ $destination }}"
                class="{{ isset($fieldErrors['destination']) ? 'is-invalid' : '' }}"
                readonly
            >

            @if(isset($fieldErrors['destination']))
                <div class="error-message">
                    {{ $fieldErrors['destination'] }}
                </div>
            @endif

            <label for="vehicle">Loại xe</label>

            <input
                id="vehicle"
                value="{{ $vehicles[$vehicle] ?? $vehicle }}"
                class="{{ isset($fieldErrors['vehicle']) ? 'is-invalid' : '' }}"
                readonly
            >

            @if(isset($fieldErrors['vehicle']))
                <div class="error-message">
                    {{ $fieldErrors['vehicle'] }}
                </div>
            @endif

            <label for="battery">Mức pin hiện tại (%)</label>

            <input
                id="battery"
                value="{{ $battery }}"
                class="{{ isset($fieldErrors['battery']) ? 'is-invalid' : '' }}"
                readonly
            >

            @if(isset($fieldErrors['battery']))
                <div class="error-message">
                    {{ $fieldErrors['battery'] }}
                </div>
            @endif

            @if(isset($message))
                <div class="error-message">
                    {{ $message }}
                </div>
            @endif

            <a href="{{ route('trip-planner', array_filter($input, 'is_scalar')) }}"
               class="btn btn-full">
                Nhập lại thông tin
            </a>

        </div>

        <div class="map">
            Bản đồ lộ trình
        </div>

    </div>

    <h2>Kết quả chuyến đi</h2>

    <div class="summary">

        <div class="stat">
            <span>Quãng đường</span>
            <strong>— km</strong>
        </div>

        <div class="stat">
            <span>Thời gian</span>
            <strong>— giờ</strong>
        </div>

        <div class="stat">
            <span>Năng lượng</span>
            <strong>— kWh</strong>
        </div>

        <div class="stat">
            <span>Điểm sạc</span>
            <strong>— trạm</strong>
        </div>

    </div>

    <section class="card">

        <h2>Danh sách trạm sạc trên lộ trình</h2>

        <div class="empty-state">
            <p>Chưa có thông tin trạm sạc</p>
            <p>
                Vui lòng kiểm tra thông tin chuyến đi
                để xem các trạm sạc phù hợp.
            </p>
        </div>

    </section>

    <section class="card">

        <h2>Gợi ý gói sạc phù hợp</h2>

        <div class="empty-state">
            Lập kế hoạch chuyến đi để nhận gợi ý gói sạc phù hợp.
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
</div>
@endsection
