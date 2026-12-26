<?php

namespace Tests\Feature\Shop;

use App\Models\Package;
use Tests\Feature\Order\OrderTestCase;

class PackageDetailTest extends OrderTestCase
{
    public function test_guest_sees_package_details(): void
    {
        $this->get('/packages/'.$this->packageId('PLUS100'))
            ->assertOk()
            ->assertSeeText(['Gói Phổ thông', '100 kWh', '380.000đ', '3.800đ', '60 ngày từ khi mua', '660 km']);
    }

    public function test_inactive_or_unknown_package_is_not_found(): void
    {
        $id = $this->packageId('PLUS100');
        Package::whereKey($id)->update(['is_active' => false]);

        $this->get('/packages/'.$id)->assertNotFound();
        $this->get('/packages/999999')->assertNotFound();
    }
}
