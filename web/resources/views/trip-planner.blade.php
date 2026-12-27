
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lập kế hoạch chuyến đi - WT Charge</title>
<style>
    * {
        box-sizing: border-box;
    }

    body {
        font-family: Arial, sans-serif;
        background-color: #f5f7fa;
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
</style>
</head>
<body>

    <h1>Lập kế hoạch chuyến đi</h1>
    <p>Nhập thông tin để lên kế hoạch di chuyển bằng xe điện.</p>

    <form id="trip-form" action="{{ route('trip-planner.result') }}" method="GET">

        <div>
            <label for="start">Điểm xuất phát</label>
            <select id="start" name="start" required>
                <option value="">-- Chọn điểm xuất phát --</option>

                @foreach(config('trip_locations') as $region => $places)
                    <optgroup label="{{ $region }}">
                        @foreach($places as $name => $position)
                            <option value="{{ $name }}" @selected(request('start') === $name)>
                                {{ $name }}
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>

        <div>
            <label for="destination">Điểm đến</label>
            <select id="destination" name="destination" required>
                <option value="">-- Chọn điểm đến --</option>

                @foreach(config('trip_locations') as $region => $places)
                    <optgroup label="{{ $region }}">
                        @foreach($places as $name => $position)
                            <option value="{{ $name }}" @selected(request('destination') === $name)>
                                {{ $name }}
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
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

    </form>

    <script>
        const form = document.getElementById('trip-form');

        const requiredMessages = {
            start: 'Vui lòng chọn điểm xuất phát.',
            destination: 'Vui lòng chọn điểm đến.',
            vehicle: 'Vui lòng chọn mẫu xe điện.',
            battery: 'Vui lòng nhập mức pin hiện tại.'
        };

        function validateField(field) {
            field.setCustomValidity('');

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

</body>
</html>
