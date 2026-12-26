{{-- Trang độc lập, chưa dùng layout chung. Khi Tài có layout thì bọc phần <main> vào layout đó. --}}
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mô phỏng phiên sạc - WT Charge</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; background: #f5f7fb; color: #0f172a; }
        main { max-width: 680px; margin: 0 auto; padding: 24px 16px; }
        section { background: #fff; border: 1px solid #dfe5ef; border-radius: 8px; padding: 16px; margin-bottom: 16px; }
        label { display: block; margin: 12px 0 4px; font-weight: 600; }
        input, select { width: 100%; padding: 10px; font-size: 16px; border: 1px solid #94a3b8; border-radius: 6px; box-sizing: border-box; }
        button { margin-top: 16px; padding: 12px 18px; font-size: 16px; border: 0; border-radius: 6px; background: #0123a1; color: #fff; cursor: pointer; }
        .note { background: #fff6dc; border-color: #e5cf8a; }
        .error { background: #fdeaea; border-color: #e2a5a5; }
        .scroll { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 8px 6px; border-bottom: 1px solid #e6ebf3; white-space: nowrap; }
    </style>
</head>
<body>
<main>
    <h1>Mô phỏng phiên sạc</h1>
    <section class="note">Dữ liệu mô phỏng. Trang này gọi cùng API mà core sẽ dùng khi sạc xong.</section>

    @if ($errors->any())
        <section class="error" role="alert">
            @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </section>
    @endif

    @if ($result = session('result'))
        <section role="status">
            Đã ghi phiên {{ $result['session_code'] }}: sạc {{ $result['kwh'] }} kWh,
            trừ {{ $result['deducted_kwh'] }} kWh, còn lại {{ $result['remaining_kwh'] }} kWh.
            @if ($result['excess_kwh'] > 0)
                <strong>Vượt gói {{ $result['excess_kwh'] }} kWh.</strong>
            @endif
        </section>
    @endif

    <section>
        <div>Số kWh còn lại: <strong>{{ $remaining }} kWh</strong></div>
        @if ($stations->isEmpty())
            <p>Chưa có trạm nào trong CSDL. Hãy nạp dữ liệu trạm trước.</p>
        @else
            <form method="post" action="{{ route('charging.simulate.store') }}">
                @csrf
                <input type="hidden" name="session_code" value="{{ $sessionCode }}">
                <label for="station_code">Trạm sạc</label>
                <select id="station_code" name="station_code">
                    @foreach ($stations as $station)
                        <option value="{{ $station->code }}" @selected(old('station_code') === $station->code)>{{ $station->name }}</option>
                    @endforeach
                </select>
                <label for="kwh">Số kWh đã sạc</label>
                <input id="kwh" name="kwh" type="number" step="0.001" min="0.001" max="200" value="{{ old('kwh', 10) }}" required>
                <button type="submit">Mô phỏng phiên sạc</button>
            </form>
        @endif
    </section>

    <section>
        <h2>Các phiên gần đây</h2>
        <div class="scroll">
            <table>
                <thead><tr><th>Kết thúc</th><th>Trạm</th><th>Sạc</th><th>Đã trừ</th><th>Vượt</th></tr></thead>
                <tbody>
                @forelse ($sessions as $session)
                    <tr>
                        <td>{{ $session->ended_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</td>
                        <td>{{ $session->station_code }}</td>
                        <td>{{ $session->kwh }}</td>
                        <td>{{ $session->kwh_deducted }}</td>
                        <td>{{ $session->kwh_excess }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Chưa có phiên nào.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
