<?php

namespace App\Http\Controllers\Shop;

use App\Models\Package;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PackageListController
{
    /** Mỗi lựa chọn: [chữ hiển thị, cột, từ, đến]. null là không giới hạn. */
    private const FILTERS = [
        'kwh' => [
            'small' => ['Đến 50 kWh', 'kwh', null, 50],
            'medium' => ['Trên 50 đến 150 kWh', 'kwh', 50.001, 150],
            'large' => ['Trên 150 kWh', 'kwh', 150.001, null],
        ],
        'price' => [
            'low' => ['Đến 200.000đ', 'price', null, 200000],
            'medium' => ['Trên 200.000đ đến 500.000đ', 'price', 200001, 500000],
            'high' => ['Trên 500.000đ', 'price', 500001, null],
        ],
        'days' => [
            '30' => ['Từ 30 ngày', 'validity_days', 30, null],
            '60' => ['Từ 60 ngày', 'validity_days', 60, null],
            '90' => ['Từ 90 ngày', 'validity_days', 90, null],
        ],
    ];

    private const SORTS = [
        'price' => ['Giá tăng dần', 'price', 'asc'],
        '-price' => ['Giá giảm dần', 'price', 'desc'],
        'kwh' => ['Số kWh tăng dần', 'kwh', 'asc'],
        '-kwh' => ['Số kWh giảm dần', 'kwh', 'desc'],
    ];

    /**
     * GET /packages?kwh=&price=&days=&sort=&need=
     *
     * need là số kWh một chuyến đi cần, do trang lịch trình gửi sang để được gợi ý gói.
     * Giá trị lạ trên địa chỉ trang thì bỏ qua, coi như không lọc.
     */
    public function __invoke(Request $request): View
    {
        $selected = [];
        foreach (self::FILTERS as $name => $options) {
            $value = $request->query($name);
            $selected[$name] = is_string($value) && isset($options[$value]) ? $value : null;
        }

        $sort = $request->query('sort');
        $sort = is_string($sort) && isset(self::SORTS[$sort]) ? $sort : 'price';
        [, $column, $direction] = self::SORTS[$sort];

        $query = Package::active()->orderBy($column, $direction)->orderBy('id');
        foreach (array_filter($selected, fn ($value) => $value !== null) as $name => $value) {
            $this->filter($query, self::FILTERS[$name][$value]);
        }

        $need = $request->query('need');
        $need = is_numeric($need) && $need > 0 && $need <= 1000000 ? (float) $need : null;

        return view('shop.packages', [
            'packages' => $query->get(),
            'options' => array_map(fn ($options) => array_map(fn ($option) => $option[0], $options), self::FILTERS),
            'sorts' => array_map(fn ($option) => $option[0], self::SORTS),
            'selected' => $selected,
            'sort' => $sort,
            'need' => $need,
            'suggested' => $need ? Package::smallestFor($need) : null,
        ]);
    }

    private function filter(Builder $query, array $option): void
    {
        [, $column, $from, $to] = $option;

        $query->when($from !== null, fn ($q) => $q->where($column, '>=', $from))
            ->when($to !== null, fn ($q) => $q->where($column, '<=', $to));
    }
}
