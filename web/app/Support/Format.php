<?php

namespace App\Support;

/** Cách hiển thị số dùng chung cho các trang cửa hàng. */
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
}
