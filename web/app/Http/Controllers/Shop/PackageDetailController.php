<?php

namespace App\Http\Controllers\Shop;

use App\Models\Package;
use Illuminate\View\View;

class PackageDetailController
{
    /** Mức tiêu hao giả định để ước tính quãng đường, theo ví dụ trong mô tả đề tài. */
    private const KWH_PER_100_KM = 15;

    /** GET /packages/{id}: gói đã ngừng bán thì trả 404. */
    public function __invoke(int $id): View
    {
        $package = Package::active()->findOrFail($id);

        return view('shop.package', [
            'package' => $package,
            // Làm tròn xuống hàng chục để không hứa quá quãng đường thật.
            'rangeKm' => (int) floor($package->kwh / self::KWH_PER_100_KM * 10) * 10,
            'consumption' => self::KWH_PER_100_KM,
        ]);
    }
}
