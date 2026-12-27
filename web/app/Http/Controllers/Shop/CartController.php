<?php

namespace App\Http\Controllers\Shop;

use App\Models\Package;
use App\Services\Shop\Cart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class CartController
{
    public function __construct(private Cart $cart) {}

    /** GET /cart */
    public function index(): View
    {
        $lines = $this->cart->lines();

        // Bỏ các gói đã ngừng bán khỏi giỏ và báo cho khách biết.
        $removed = array_diff(array_keys($this->cart->items()), $lines->pluck('package.id')->all());
        array_walk($removed, fn (int $id) => $this->cart->remove($id));

        return view('shop.cart', [
            'lines' => $lines,
            'hasRemoved' => $removed !== [],
            'max' => Cart::MAX_QUANTITY,
        ]);
    }

    /** POST /cart */
    public function store(Request $request): RedirectResponse
    {
        $package = Package::active()->findOrFail($request->integer('package_id'));
        $quantity = $this->quantity($request);

        if ($quantity === null || ! $this->cart->add($package->id, $quantity)) {
            return back()->with('error', $this->limitMessage());
        }

        return redirect()->route('cart.index')->with('ok', "Đã thêm gói {$package->name} vào giỏ.");
    }

    /** PATCH /cart/{id} */
    public function update(Request $request, int $id): RedirectResponse
    {
        abort_unless(isset($this->cart->items()[$id]), 404);
        $quantity = $this->quantity($request);

        if ($quantity === null) {
            return redirect()->route('cart.index')->with('error', $this->limitMessage());
        }

        $this->cart->put($id, $quantity);

        return redirect()->route('cart.index')->with('ok', 'Đã cập nhật số lượng.');
    }

    /** DELETE /cart/{id} */
    public function destroy(int $id): RedirectResponse
    {
        $this->cart->remove($id);

        return redirect()->route('cart.index')->with('ok', 'Đã xóa gói khỏi giỏ.');
    }

    /** Số lượng hợp lệ, hoặc null. */
    private function quantity(Request $request): ?int
    {
        $valid = Validator::make($request->only('quantity'), [
            'quantity' => ['required', 'integer', 'between:1,'.Cart::MAX_QUANTITY],
        ])->passes();

        return $valid ? $request->integer('quantity') : null;
    }

    private function limitMessage(): string
    {
        return 'Mỗi gói mua từ 1 đến '.Cart::MAX_QUANTITY.' cái trong một đơn.';
    }
}
