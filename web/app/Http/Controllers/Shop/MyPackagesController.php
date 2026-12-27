<?php

namespace App\Http\Controllers\Shop;

use App\Models\UserPackage;
use App\Services\Order\QuotaService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MyPackagesController
{
    /** GET /my-packages: gói dùng được ở trên, gói hết hạn hoặc hết kWh ở dưới. */
    public function __invoke(Request $request, QuotaService $quota): View
    {
        $userId = $request->user()->id;

        [$usable, $finished] = UserPackage::where('user_id', $userId)
            ->with('orderItem')
            ->orderBy('expires_at')
            ->orderBy('id')
            ->get()
            ->partition(fn (UserPackage $package) => $package->kwh_remaining > 0 && $package->expires_at->isFuture());

        return view('shop.my-packages', [
            'packages' => $usable->concat($finished->reverse()),
            'remaining' => $quota->remaining($userId),
        ]);
    }
}
