<?php

namespace App\Services\TripPlanner;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Gợi ý địa chỉ khi người dùng gõ, qua Photon (dữ liệu OpenStreetMap, miễn phí, không cần khóa).
 * Gọi từ máy chủ để lưu tạm kết quả, tránh gửi lặp lại tới dịch vụ dùng chung.
 */
class PlaceSearch
{
    /**
     * @return list<array{name: string, detail: string, lat: float, lng: float}>|null
     *                                                                                null khi dịch vụ không trả lời được
     */
    public function search(string $query): ?array
    {
        $query = Str::lower(Str::squish($query));
        $key = 'places:'.md5($query);

        if (($cached = Cache::get($key)) !== null) {
            return $cached;
        }

        try {
            $response = Http::timeout(5)->get(config('services.photon.url'), [
                'q' => $query,
                'limit' => 6,
                'bbox' => '102,8.3,109.6,23.5', // khung bao quanh Việt Nam
            ]);
        } catch (ConnectionException) {
            return null;
        }

        if (! $response->successful() || ! is_array($response->json('features'))) {
            return null;
        }

        $places = [];
        foreach ($response->json('features') as $feature) {
            $info = $feature['properties'] ?? [];
            [$lng, $lat] = $feature['geometry']['coordinates'] ?? [null, null];
            $address = trim(($info['housenumber'] ?? '').' '.($info['street'] ?? ''));
            $name = $info['name'] ?? $address;

            if (($info['countrycode'] ?? '') !== 'VN' || $name === '' || ! is_numeric($lat) || ! is_numeric($lng)) {
                continue;
            }

            $detail = array_diff(
                array_unique(array_filter([$address, $info['district'] ?? '', $info['city'] ?? '', $info['state'] ?? ''])),
                [$name]
            );
            $place = ['name' => $name, 'detail' => implode(', ', $detail), 'lat' => (float) $lat, 'lng' => (float) $lng];
            $places[$place['name'].'|'.$place['detail']] ??= $place;
        }

        $places = array_values($places);
        Cache::put($key, $places, now()->addDay());

        return $places;
    }
}
