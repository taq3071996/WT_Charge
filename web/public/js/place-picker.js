// Ô nhập địa chỉ có gợi ý, dùng cho form lập lịch trình.
// Mỗi ô có hai input ẩn {id}_lat và {id}_lng; tọa độ bị xóa khi người dùng sửa chữ.
(function () {
    const MIN_LENGTH = 3;
    const DELAY_MS = 400;

    // "TP Hồ Chí Minh" -> "ho chi minh", để gõ không dấu vẫn tìm được.
    function normalize(text) {
        return text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/đ/g, 'd').replace(/\s+/g, ' ').trim().replace(/^(tp\.? ?|thanh pho )/, '');
    }

    window.setupPlacePicker = function (input, cities, searchUrl) {
        const lat = document.getElementById(input.id + '_lat');
        const lng = document.getElementById(input.id + '_lng');
        const list = document.getElementById(input.id + '_list');
        const status = document.getElementById(input.id + '_status');
        let options = [];
        let active = -1;
        let timer = null;
        let request = null;

        function close() {
            list.hidden = true;
            active = -1;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
        }

        function cancelSearch() {
            clearTimeout(timer);
            if (request) request.abort();
            request = null;
        }

        function choose(place) {
            cancelSearch();
            input.value = (place.detail ? place.name + ', ' + place.detail : place.name).slice(0, 150);
            lat.value = place.lat;
            lng.value = place.lng;
            input.setCustomValidity('');
            status.textContent = '';
            close();
        }

        function highlight(index) {
            active = index;
            Array.from(list.children).forEach(function (item, i) {
                item.setAttribute('aria-selected', String(i === active));
                if (i === active) {
                    input.setAttribute('aria-activedescendant', item.id);
                    item.scrollIntoView({ block: 'nearest' });
                }
            });
        }

        function show(places) {
            options = places;
            list.textContent = '';
            places.forEach(function (place, i) {
                // textContent, không dùng innerHTML: tên địa điểm đến từ dịch vụ bên ngoài.
                const item = document.createElement('li');
                item.id = input.id + '_option_' + i;
                item.setAttribute('role', 'option');
                const name = document.createElement('strong');
                name.textContent = place.name;
                item.appendChild(name);
                if (place.detail) {
                    const detail = document.createElement('span');
                    detail.textContent = place.detail;
                    item.appendChild(detail);
                }
                // mousedown chạy trước khi ô nhập mất focus.
                item.addEventListener('mousedown', function (event) {
                    event.preventDefault();
                    choose(place);
                });
                list.appendChild(item);
            });
            list.hidden = places.length === 0;
            input.setAttribute('aria-expanded', String(!list.hidden));
            if (places.length) highlight(0); else close();
        }

        function matchingCities(query) {
            const wanted = normalize(query);
            return cities.filter(function (city) {
                return normalize(city.name).includes(wanted);
            }).slice(0, 5);
        }

        function search() {
            cancelSearch();
            const query = input.value.trim();
            const local = matchingCities(query);
            show(local);
            status.textContent = '';
            if (query.length < MIN_LENGTH) return;

            timer = setTimeout(function () {
                const current = request = new AbortController();
                status.textContent = 'Đang tìm địa chỉ…';
                fetch(searchUrl + '?q=' + encodeURIComponent(query), { signal: current.signal, headers: { Accept: 'application/json' } })
                    .then(function (response) {
                        if (!response.ok) throw new Error('search failed');
                        return response.json();
                    })
                    .then(function (places) {
                        if (current !== request) return;
                        const all = local.concat(places);
                        show(all);
                        status.textContent = all.length ? '' : 'Không tìm thấy. Thử tên đường hoặc địa danh gần đó.';
                    })
                    .catch(function (error) {
                        if (error.name === 'AbortError' || current !== request) return;
                        status.textContent = 'Chưa tìm được địa chỉ lúc này. Bạn có thể chọn một thành phố.';
                    });
            }, DELAY_MS);
        }

        input.addEventListener('input', function () {
            lat.value = lng.value = '';
            search();
        });
        input.addEventListener('focus', function () {
            if (!lat.value) show(matchingCities(input.value));
        });
        input.addEventListener('blur', close);
        input.addEventListener('keydown', function (event) {
            if (list.hidden) return;
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                highlight((active + (event.key === 'ArrowDown' ? 1 : -1) + options.length) % options.length);
            } else if (event.key === 'Enter' && active >= 0) {
                event.preventDefault();
                choose(options[active]);
            } else if (event.key === 'Escape') {
                close();
            }
        });

        return {
            choose: choose,
            status: status,
            // Gõ đúng tên một thành phố thì không bắt buộc phải bấm vào gợi ý.
            isChosen: function () {
                return lat.value !== '' || cities.some(function (city) {
                    return normalize(city.name) === normalize(input.value);
                });
            }
        };
    };

    window.setupCurrentLocation = function (button, picker) {
        button.addEventListener('click', function () {
            if (!window.isSecureContext || !navigator.geolocation) {
                picker.status.textContent = 'Trình duyệt chỉ cho lấy vị trí trên trang HTTPS hoặc localhost. Hãy nhập địa chỉ.';
                return;
            }
            button.disabled = true;
            picker.status.textContent = 'Đang lấy vị trí…';
            navigator.geolocation.getCurrentPosition(function (position) {
                button.disabled = false;
                picker.choose({
                    name: 'Vị trí hiện tại',
                    lat: position.coords.latitude.toFixed(6),
                    lng: position.coords.longitude.toFixed(6)
                });
                if (position.coords.accuracy > 1000) {
                    picker.status.textContent = 'Vị trí chỉ chính xác trong khoảng ' + Math.round(position.coords.accuracy / 1000) + ' km.';
                }
            }, function (error) {
                button.disabled = false;
                picker.status.textContent = error.code === error.PERMISSION_DENIED
                    ? 'Bạn chưa cho phép lấy vị trí. Hãy cho phép trong trình duyệt hoặc nhập địa chỉ.'
                    : 'Không lấy được vị trí. Hãy thử lại hoặc nhập địa chỉ.';
            }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 });
        });
    };
})();
