@extends('layouts.app')

@section('title', 'Bản đồ trạm sạc')

@section('full')
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
        crossorigin=""
    >
    <style>
        .stations-page, .stations-page *, .stations-page *::before, .stations-page *::after { box-sizing: border-box; }
        .stations-page { max-width: 1440px; margin: 0 auto; padding: 28px 20px 40px; color: #172033; font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        .stations-page .heading { margin-bottom: 20px; }
        .stations-page .breadcrumb { margin: 0 0 14px; color: #475569; font-size: .9rem; }
        .stations-page .breadcrumb a { color: #172554; font-weight: 600; text-decoration: none; }
        .stations-page .breadcrumb a:hover { text-decoration: underline; }
        .stations-page .breadcrumb [aria-current="page"] { color: #64748b; }
        .stations-page .eyebrow { margin: 0 0 6px; color: #ea580c; font-size: .78rem; font-weight: 800; letter-spacing: .11em; text-transform: uppercase; }
        .stations-page h1 { margin: 0; font-size: clamp(1.65rem, 4vw, 2.25rem); font-weight: 700; letter-spacing: -.025em; }
        .stations-page .intro { margin: 8px 0 0; color: #536078; }
        .stations-page .notice { margin: 18px 0; padding: 13px 16px; border: 1px solid #e2e8f0; border-left: 4px solid #f59e0b; border-radius: 10px; background: #fff; color: #334155; line-height: 1.5; }
        .stations-page .panel { padding: 18px; border: 1px solid #e0e6ef; border-radius: 14px; background: #fff; box-shadow: 0 5px 22px rgb(26 43 72 / 5%); }
        .stations-page .toolbar { display: grid; grid-template-columns: repeat(3, minmax(150px, 1fr)); gap: 14px; align-items: end; }
        .stations-page .field label { display: block; margin-bottom: 6px; color: #46536b; font-size: .88rem; font-weight: 700; }
        .stations-page select, .stations-page button { width: 100%; min-height: 42px; padding: 9px 11px; border: 1px solid #cbd4e1; border-radius: 8px; background: #fff; color: #172033; font: inherit; }
        .stations-page select:focus, .stations-page button:focus-visible { outline: 3px solid rgb(234 88 12 / 22%); outline-offset: 1px; }
        .stations-page .actions { display: flex; flex-wrap: wrap; gap: 9px; grid-column: 1 / -1; }
        .stations-page button { width: auto; cursor: pointer; font-weight: 700; }
        .stations-page button.primary { border-color: #ea580c; background: #ea580c; color: #fff; }
        .stations-page button:hover { filter: brightness(.96); }
        .stations-page button:disabled { cursor: wait; opacity: .65; }
        .stations-page .summary { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 10px; margin-top: 14px; color: #536078; font-size: .94rem; }
        .stations-page .summary strong { color: #172033; }
        .stations-page .map-layout { display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: 16px; margin-top: 18px; }
        .stations-page #map { min-height: 560px; border-radius: 12px; background: #e5edf3; }
        .stations-page .side-panel h2 { margin: 0 0 8px; font-size: 1.1rem; font-weight: 700; }
        .stations-page .hint, .stations-page .result { color: #59667d; font-size: .93rem; line-height: 1.55; }
        .stations-page .result { margin-top: 14px; padding: 13px; border: 1px solid #fed7aa; border-radius: 10px; background: #fff7ed; color: #334155; }
        .stations-page .result[hidden] { display: none; }
        .stations-page .result p { margin: 5px 0; }
        .stations-page .legend { display: grid; gap: 9px; margin-top: 20px; color: #46536b; font-size: .9rem; }
        .stations-page .legend-item { display: flex; align-items: center; gap: 8px; }
        .stations-page .dot { width: 11px; height: 11px; border-radius: 50%; }
        .stations-page .green { background: #16834a; }
        .stations-page .orange { background: #e98716; }
        .stations-page .red { background: #d33c3c; }
        .stations-page .error { margin-top: 10px; color: #b42318; font-size: .92rem; }
        .stations-page .error:empty { display: none; }
        @media (max-width: 850px) {
            .stations-page .map-layout { grid-template-columns: 1fr; }
            .stations-page #map { min-height: 460px; }
            .stations-page .toolbar { grid-template-columns: repeat(2, minmax(130px, 1fr)); }
        }
        @media (max-width: 520px) {
            .stations-page { padding: 20px 12px 28px; }
            .stations-page .toolbar { grid-template-columns: 1fr; }
            .stations-page .actions { display: grid; grid-template-columns: 1fr; }
            .stations-page .actions button { width: 100%; }
            .stations-page #map { min-height: 390px; }
        }
    </style>

<div class="stations-page">
    <header class="heading">
        <nav class="breadcrumb" aria-label="Điều hướng">
            <a href="{{ url('/') }}">← Trang chủ</a>
            <span aria-current="page"> / Bản đồ trạm sạc</span>
        </nav>
        <p class="eyebrow">WT Charge · Dữ liệu &amp; bản đồ</p>
        <h1>Bản đồ trạm sạc</h1>
        <p class="intro">Tra cứu trạm sạc xe điện và ước lượng khoảng cách từ vị trí của bạn.</p>
    </header>

    <div class="notice" role="note">
        <strong>Lưu ý:</strong> Dữ liệu trạm sạc, công suất, số cổng và trạng thái hiển thị là dữ liệu mô phỏng phục vụ mục đích nghiên cứu/trình diễn.
    </div>

    <section class="panel" aria-label="Bộ lọc trạm sạc">
        <div class="toolbar">
            <div class="field">
                <label for="province-filter">Tỉnh/Thành phố</label>
                <select id="province-filter">
                    <option value="">Tất cả tỉnh/thành phố</option>
                    @foreach (collect($stations)->pluck('province')->unique()->sort()->values() as $province)
                        <option value="{{ $province }}">{{ $province }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="power-filter">Công suất</label>
                <select id="power-filter">
                    <option value="">Tất cả công suất</option>
                    <option value="30">30 kW</option>
                    <option value="60">60 kW</option>
                    <option value="120">120 kW</option>
                    <option value="150">150 kW</option>
                </select>
            </div>
            <div class="field">
                <label for="status-filter">Trạng thái</label>
                <select id="status-filter">
                    <option value="">Tất cả trạng thái</option>
                    <option value="available">Còn cổng trống</option>
                    <option value="busy">Đang bận</option>
                    <option value="maintenance">Bảo trì</option>
                </select>
            </div>
            <div class="field">
                <label for="manual-location">Vị trí thủ công (khi không dùng được GPS)</label>
                <select id="manual-location">
                    <option value="">Chọn tỉnh/thành phố lớn</option>
                    <option value="21.0285,105.8542">Hà Nội · Bắc</option>
                    <option value="20.8449,106.6881">Hải Phòng · Bắc</option>
                    <option value="21.0064,107.2925">Hạ Long · Bắc</option>
                    <option value="18.6796,105.6813">Vinh · Trung</option>
                    <option value="16.4637,107.5909">Huế · Trung</option>
                    <option value="16.0544,108.2022">Đà Nẵng · Trung</option>
                    <option value="12.2388,109.1967">Nha Trang · Trung</option>
                    <option value="10.8231,106.6297">TP. Hồ Chí Minh · Nam</option>
                    <option value="10.0452,105.7469">Cần Thơ · Nam</option>
                    <option value="9.1768,105.1524">Cà Mau · Nam</option>
                </select>
            </div>
            <div class="actions">
                <button type="button" id="reset-filters">Đặt lại bộ lọc</button>
                <button type="button" class="primary" id="nearest-button">Tìm trạm gần nhất</button>
            </div>
        </div>
        <div class="summary">
            <span>Đang hiển thị <strong id="station-count">{{ count($stations) }}</strong> trạm</span>
            <span id="filter-message" aria-live="polite"></span>
        </div>
        <p class="error" id="error-message" role="alert"></p>
    </section>

    <section class="map-layout">
        <div id="map" aria-label="Bản đồ vị trí trạm sạc"></div>
        <aside class="panel side-panel">
            <h2>Tìm trạm gần nhất</h2>
            <div class="result" id="nearest-result" aria-live="polite" hidden></div>
            <div class="legend" aria-label="Chú giải trạng thái">
                <div class="legend-item"><span class="dot green"></span>Còn cổng trống</div>
                <div class="legend-item"><span class="dot orange"></span>Đang bận</div>
                <div class="legend-item"><span class="dot red"></span>Bảo trì</div>
            </div>
        </aside>
    </section>
</div>

<script
    src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
    crossorigin=""
></script>
<script>
    const initialStations = @json($stations);
    const stationsUrl = @json(url('/api/stations'));
    const nearestUrl = @json(url('/api/stations/nearest'));

    const vietnamBounds = L.latLngBounds(
        [8.18, 102.14],
        [23.39, 109.46]
    );

    const map = L.map('map', {
        maxBounds: vietnamBounds,
        maxBoundsViscosity: 1.0,
        minZoom: 6
    }).setView([16.2, 107.4], 6);

   L.tileLayer('https://mt{s}.google.com/vt/lyrs=m&hl=vi&x={x}&y={y}&z={z}', {
    subdomains: ['0', '1', '2', '3'],
    maxZoom: 20,
    attribution: '&copy; Google Maps'
}).addTo(map);

    const markersLayer = L.layerGroup().addTo(map);
    let routeLine = null;
    let userMarker = null;
    let nearestMarker = null;
    let activeStations = initialStations;

    const statusLabels = {
        available: 'Còn cổng trống',
        busy: 'Đang bận',
        maintenance: 'Bảo trì'
    };
    const statusColors = {
        available: '#16834a',
        busy: '#e98716',
        maintenance: '#d33c3c'
    };

    function escapeHtml(value) {
        const element = document.createElement('span');
        element.textContent = String(value ?? '');
        return element.innerHTML;
    }

    function popupContent(station) {
        const status = statusLabels[station.status] || station.status;
        return `<strong>${escapeHtml(station.name)}</strong><br>
            Tỉnh: ${escapeHtml(station.province)}<br>
            Miền: ${escapeHtml(station.region)}<br>
            Công suất: ${escapeHtml(station.power_kw)} kW<br>
            Cổng trống/tổng: ${escapeHtml(station.available_ports)}/${escapeHtml(station.total_ports)}<br>
            Trạng thái: ${escapeHtml(status)}`;
    }

    function renderStations(stations) {
        activeStations = stations;
        markersLayer.clearLayers();

        stations.forEach((station) => {
            L.circleMarker([Number(station.lat), Number(station.lng)], {
                radius: 8,
                color: '#fff',
                weight: 2,
                fillColor: statusColors[station.status] || '#64748b',
                fillOpacity: 0.95
            }).bindPopup(popupContent(station)).addTo(markersLayer);
        });

        document.getElementById('station-count').textContent = String(stations.length);
    }

    async function applyFilters() {
        const params = new URLSearchParams();
        const province = document.getElementById('province-filter').value;
        const power = document.getElementById('power-filter').value;
        const status = document.getElementById('status-filter').value;

        if (province) params.set('province', province);
        if (power) params.set('power_kw', power);
        if (status) params.set('status', status);

        try {
            const response = await fetch(`${stationsUrl}?${params.toString()}`, {
                headers: { Accept: 'application/json' }
            });
            if (!response.ok) throw new Error('Không thể tải danh sách trạm.');
            renderStations(await response.json());
            document.getElementById('error-message').textContent = '';
            document.getElementById('filter-message').textContent = '';
        } catch (error) {
            document.getElementById('error-message').textContent = error.message;
        }
    }

    async function findNearest(latitude, longitude) {
        const button = document.getElementById('nearest-button');
        const error = document.getElementById('error-message');
        const result = document.getElementById('nearest-result');
        button.disabled = true;
        error.textContent = '';
        result.hidden = true;

        try {
            const params = new URLSearchParams({ lat: String(latitude), lng: String(longitude) });
            const response = await fetch(`${nearestUrl}?${params.toString()}`, {
                headers: { Accept: 'application/json' }
            });
            const payload = await response.json();

            if (!response.ok) {
                throw new Error(payload.message || 'Không tìm được trạm sạc gần nhất.');
            }

            const station = payload.station;
            const userPosition = [Number(latitude), Number(longitude)];
            const stationPosition = [Number(station.lat), Number(station.lng)];

            if (routeLine) map.removeLayer(routeLine);
            if (userMarker) map.removeLayer(userMarker);
            if (nearestMarker) map.removeLayer(nearestMarker);

            routeLine = L.polyline([userPosition, stationPosition], {
                color: '#2563eb',
                weight: 4,
                opacity: 0.8,
                dashArray: '8, 7'
            }).addTo(map);
            userMarker = L.circleMarker(userPosition, {
                radius: 7,
                color: '#fff',
                weight: 2,
                fillColor: '#2563eb',
                fillOpacity: 1
            }).bindPopup('Vị trí của bạn').addTo(map);
            nearestMarker = L.circleMarker(stationPosition, {
                radius: 10,
                color: '#fff',
                weight: 3,
                fillColor: statusColors.available,
                fillOpacity: 1
            }).bindPopup(popupContent(station)).addTo(map);

            map.fitBounds(L.latLngBounds(userPosition, stationPosition), {
                padding: [35, 35],
                maxZoom: 14
            });

            result.innerHTML = `<strong>Trạm gần nhất còn cổng trống</strong>
                <p>${escapeHtml(station.name)}</p>
                <p>${escapeHtml(station.province)} · ${escapeHtml(station.region)}</p>
                <p>Khoảng cách ước lượng: <strong>${escapeHtml(payload.estimated_distance_km)} km</strong></p>
                <p>${escapeHtml(station.available_ports)}/${escapeHtml(station.total_ports)} cổng trống · ${escapeHtml(station.power_kw)} kW</p>`;
            result.hidden = false;
            document.getElementById('filter-message').textContent =
                activeStations.some((item) => item.code === station.code)
                    ? ''
                    : 'Trạm gần nhất vẫn hiển thị trên bản đồ dù không khớp bộ lọc hiện tại.';
        } catch (exception) {
            document.getElementById('filter-message').textContent = '';
            error.textContent = exception.message;
        } finally {
            button.disabled = false;
        }
    }

    document.querySelectorAll('#province-filter, #power-filter, #status-filter')
        .forEach((filter) => filter.addEventListener('change', applyFilters));

    document.getElementById('reset-filters').addEventListener('click', () => {
        document.getElementById('province-filter').value = '';
        document.getElementById('power-filter').value = '';
        document.getElementById('status-filter').value = '';
        applyFilters();
    });

    document.getElementById('nearest-button').addEventListener('click', () => {
        const manualPosition = document.getElementById('manual-location').value;
        if (manualPosition) {
            const [latitude, longitude] = manualPosition.split(',').map(Number);
            findNearest(latitude, longitude);
            return;
        }

        if (!navigator.geolocation) {
            document.getElementById('error-message').textContent =
                'Trình duyệt không hỗ trợ GPS. Hãy chọn vị trí thủ công rồi thử lại.';
            return;
        }

        navigator.geolocation.getCurrentPosition(
            (position) => findNearest(position.coords.latitude, position.coords.longitude),
            () => {
                document.getElementById('error-message').textContent =
                    'Không thể lấy vị trí GPS. Hãy chọn vị trí thủ công rồi thử lại.';
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
        );
    });

    renderStations(initialStations);
</script>
@endsection
