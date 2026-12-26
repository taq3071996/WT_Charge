<?php

namespace App\Support;

use Carbon\CarbonInterface;

/** Cách hiển thị số và ngày dùng chung cho các trang cửa hàng. */
class Format
{
    /** 380000 thành "380.000đ" */
    public static function money(int|float $amount): string
    {
        return number_format($amount, 0, ',', '.').'đ';
    }

    /** 62.5 thành "62,5 kWh", 100.0 thành "100 kWh" */
    public static function kwh(float $kwh): string
    {
        $text = number_format($kwh, 3, ',', '.');

        return rtrim(rtrim($text, '0'), ',').' kWh';
    }

    /** Ngày theo giờ Việt Nam. CSDL lưu giờ UTC nên phải đổi trước khi hiển thị. */
    public static function date(CarbonInterface $date): string
    {
        return $date->copy()->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y');
    }
}
