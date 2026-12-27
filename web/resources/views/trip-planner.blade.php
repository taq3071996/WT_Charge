@extends('layouts.app')

@section('title', 'Lập kế hoạch chuyến đi')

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
                padding: 40px 20px;
                color: #1f2937;
            }

            h1 {
                text-align: center;
                color: #0123a1;
                margin-bottom: 10px;
            }

            p {
                text-align: center;
                color: #6b7280;
                margin-bottom: 30px;
            }

            form {
                max-width: 480px;
                margin: 0 auto;
                padding: 30px;
                background: white;
                border-radius: 16px;
                box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            }

            form div {
                margin-bottom: 20px;
            }

            label {
                display: block;
                font-weight: 600;
                margin-bottom: 8px;
            }

            input, select {
                width: 100%;
                padding: 12px;
                border: 1px solid #d1d5db;
                border-radius: 8px;
                font-size: 15px;
                background: white;
            }

            input:focus, select:focus {
                outline: 2px solid #0123a1;
                border-color: #0123a1;
            }

            form .place-picker {
                position: relative;
                margin-bottom: 0;
            }

            .place-list {
                position: absolute;
                z-index: 10;
                top: 100%;
                left: 0;
                right: 0;
                max-height: 320px;
                overflow-y: auto;
                margin: 4px 0 0;
                padding: 4px;
                list-style: none;
                background: white;
                border: 1px solid #d1d5db;
                border-radius: 8px;
                box-shadow: 0 8px 24px rgba(15, 23, 42, 0.15);
            }

            .place-list li {
                padding: 10px;
                border-radius: 6px;
                cursor: pointer;
                font-size: 14px;
                overflow-wrap: anywhere;
            }

            .place-list li:hover,
            .place-list li[aria-selected="true"] {
                background: #e8edff;
            }

            .place-list strong,
            .place-list span {
                display: block;
            }

            .place-list span {
                margin-top: 2px;
                color: #6b7280;
                font-size: 13px;
            }

            form .location-button {
                width: auto;
                margin-top: 8px;
                padding: 8px 12px;
                background: white;
                color: #0123a1;
                border: 1px solid #0123a1;
                font-size: 14px;
            }

            form .location-button:hover {
                background: #e8edff;
            }

            .hint:empty {
                display: none;
            }

            .hint {
                display: block;
                margin-top: 6px;
                color: #6b7280;
                font-size: 13px;
                line-height: 1.5;
            }

            button {
                width: 100%;
                padding: 14px;
                background: #ff8b26;
                color: #111827;
                border: none;
                border-radius: 8px;
                font-size: 16px;
                font-weight: bold;
                cursor: pointer;
            }

            button:hover {
                background: #f57b15;
            }
        }
    </style>

<div class="trip-page">

    <h1>Lập kế hoạch chuyến đi</h1>
    <p>Nhập thông tin để lên kế hoạch di chuyển bằng xe điện.</p>

    <form id="trip-form" action="{{ route('trip-planner.result') }}" method="GET">

        <div>
            <label for="start">Điểm xuất phát</label>
            <div class="place-picker">
                <input type="text" id="start" name="start"
                       value="{{ request()->string('start') }}"
                       placeholder="Nhập địa chỉ hoặc thành phố"
                       maxlength="150" autocomplete="off" required
                       role="combobox" aria-autocomplete="list" aria-expanded="false"
                       aria-controls="start_list" aria-describedby="start_status">
                <ul id="start_list" class="place-list" role="listbox" hidden></ul>
            </div>
            <input type="hidden" id="start_lat" name="start_lat" value="{{ request()->string('start_lat') }}">
            <input type="hidden" id="start_lng" name="start_lng" value="{{ request()->string('start_lng') }}">
            <button type="button" id="current-location" class="location-button">
                Dùng vị trí hiện tại
            </button>
            <small id="start_status" class="hint" role="status"></small>
        </div>

        <div>
            <label for="destination">Điểm đến</label>
            <div class="place-picker">
                <input type="text" id="destination" name="destination"
                       value="{{ request()->string('destination') }}"
                       placeholder="Nhập địa chỉ hoặc thành phố"
                       maxlength="150" autocomplete="off" required
                       role="combobox" aria-autocomplete="list" aria-expanded="false"
                       aria-controls="destination_list" aria-describedby="destination_status">
                <ul id="destination_list" class="place-list" role="listbox" hidden></ul>
            </div>
            <input type="hidden" id="destination_lat" name="destination_lat" value="{{ request()->string('destination_lat') }}">
            <input type="hidden" id="destination_lng" name="destination_lng" value="{{ request()->string('destination_lng') }}">
            <small id="destination_status" class="hint" role="status"></small>
        </div>

        <div>
            <label for="vehicle">Loại xe điện</label>
            <select id="vehicle" name="vehicle" required>
                <option value="">-- Chọn loại xe điện --</option>

                @if($myVehicles)
                    <optgroup label="Xe của tôi">
                        @foreach($myVehicles as $code => $vehicle)
                            <option value="{{ $code }}" @selected(request('vehicle') === $code)>
                                {{ $vehicle['name'] }} ({{ $vehicle['battery_kwh'] }} kWh)
                            </option>
                        @endforeach
                    </optgroup>
                @endif

                @foreach(config('trip_vehicles') as $brand => $models)
                    <optgroup label="{{ $brand }}">
                        @foreach($models as $code => $name)
                            <option value="{{ $code }}" @selected(request('vehicle') === $code)>
                                {{ $name }}
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            <small class="hint">
                @auth
                    Thêm xe ở trang <a href="{{ url('/account') }}">Xe của tôi</a> để tính theo đúng thông số xe của bạn.
                @else
                    Mẫu xe có sẵn dùng thông số tham khảo. Đăng nhập để dùng xe của bạn.
                @endauth
            </small>
        </div>

        <div>
            <label for="battery">Mức pin hiện tại (%)</label>
            <input type="number" id="battery" name="battery"
                   min="0" max="100" step="1"
                   value="{{ request('battery') }}"
                   placeholder="Nhập mức pin" required>
            <small class="hint">Xem % pin trên màn hình xe của bạn. Lịch trình luôn giữ lại 15% pin dự phòng.</small>
        </div>

        <button type="submit">Lập kế hoạch</button>

        <small class="hint">
            Gợi ý địa chỉ từ <a href="https://photon.komoot.io" rel="noopener" target="_blank">Photon</a>,
            dữ liệu &copy; <a href="https://www.openstreetmap.org/copyright" rel="noopener" target="_blank">OpenStreetMap</a>.
            Số nhà có thể chỉ tìm được tới tên đường.
        </small>

    </form>

    @php
        $cities = collect(config('trip_locations'))->collapse()
            ->map(fn ($position, $name) => ['name' => $name, 'lat' => $position[0], 'lng' => $position[1]])
            ->values();
    @endphp

    <script src="{{ asset('js/place-picker.js') }}?v={{ filemtime(public_path('js/place-picker.js')) }}"></script>

    <script>
        const cities = @json($cities);
        const placesUrl = @json(route('trip-planner.places'));

        const pickers = ['start', 'destination'].map(function (id) {
            const input = document.getElementById(id);

            return { input: input, picker: setupPlacePicker(input, cities, placesUrl) };
        });

        setupCurrentLocation(document.getElementById('current-location'), pickers[0].picker);

        document.querySelector('#trip-form [type="submit"]').addEventListener('click', function () {
            pickers.forEach(function (item) {
                if (item.input.value.trim() !== '') {
                    item.input.setCustomValidity(item.picker.isChosen()
                        ? ''
                        : 'Vui lòng chọn một địa chỉ trong danh sách gợi ý.');
                }
            });
        });

        const form = document.getElementById('trip-form');

        const requiredMessages = {
            start: 'Vui lòng nhập điểm xuất phát.',
            destination: 'Vui lòng nhập điểm đến.',
            vehicle: 'Vui lòng chọn mẫu xe điện.',
            battery: 'Vui lòng nhập mức pin hiện tại.'
        };

        function validateField(field) {
            if (field.validity.customError) {
                return;
            }

            if (field.validity.badInput) {
                field.setCustomValidity(
                    'Vui lòng nhập mức pin hợp lệ.'
                );
            } else if (field.validity.valueMissing) {
                field.setCustomValidity(
                    requiredMessages[field.id] || 'Vui lòng nhập thông tin.'
                );
            } else if (
                field.validity.rangeUnderflow ||
                field.validity.rangeOverflow
            ) {
                field.setCustomValidity(
                    'Mức pin phải nằm trong khoảng từ 0 đến 100%.'
                );
            } else if (field.validity.stepMismatch) {
                field.setCustomValidity(
                    'Vui lòng nhập mức pin là số nguyên.'
                );
            } else if (field.validity.tooLong) {
                field.setCustomValidity(
                    'Địa điểm không được vượt quá 150 ký tự.'
                );
            }
        }

        form.querySelectorAll('input, select').forEach(function (field) {
            field.addEventListener('invalid', function () {
                validateField(field);
            });

            field.addEventListener('input', function () {
                field.setCustomValidity('');
            });

            field.addEventListener('change', function () {
                field.setCustomValidity('');
            });
        });
    </script>
</div>
@endsection
