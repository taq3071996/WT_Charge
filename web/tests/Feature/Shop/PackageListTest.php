<?php

namespace Tests\Feature\Shop;

use App\Models\Package;
use Tests\Feature\Order\OrderTestCase;

class PackageListTest extends OrderTestCase
{
    public function test_guest_sees_active_packages_only(): void
    {
        Package::where('code', 'LONG250')->update(['is_active' => false]);

        $this->get('/packages')->assertOk()
            ->assertSeeTextInOrder(['2 gói phù hợp', 'Khởi đầu', 'Phổ thông'])
            ->assertDontSeeText('Đường dài');
    }

    public function test_filters_and_sorts(): void
    {
        $this->get('/packages?kwh=medium')->assertSeeText(['1 gói phù hợp', 'Phổ thông']);
        $this->get('/packages?price=low')->assertSeeText(['1 gói phù hợp', 'Khởi đầu']);
        $this->get('/packages?days=60&sort=-price')->assertSeeTextInOrder(['2 gói phù hợp', 'Đường dài', 'Phổ thông']);
        $this->get('/packages?kwh=small&days=90')->assertSeeText('Không có gói nào khớp');
    }

    public function test_ignores_unknown_values(): void
    {
        $this->get('/packages?kwh=x&price[]=low&days=1&sort[]=kwh&need=abc')->assertOk()
            ->assertSeeText('3 gói phù hợp')->assertDontSeeText('Chuyến đi của bạn');
    }

    public function test_suggests_smallest_package_for_a_trip(): void
    {
        $this->get('/packages?need=62.5')->assertSeeText(['62,5 kWh', 'Xem gói Phổ thông']);
        $this->get('/packages?need=900')->assertSeeText('Chưa có gói nào đủ cho cả chuyến');
    }
}
