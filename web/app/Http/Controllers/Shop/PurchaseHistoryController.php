<?php

namespace App\Http\Controllers\Shop;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseHistoryController
{
    /** GET /purchase-history: đơn hàng của khách, mới nhất ở trên. */
    public function __invoke(Request $request): View
    {
        $orders = Order::where('user_id', $request->user()->id)
            ->with('items')
            ->latest('id')
            ->paginate(10);

        return view('shop.purchase-history', ['orders' => $orders]);
    }
}
