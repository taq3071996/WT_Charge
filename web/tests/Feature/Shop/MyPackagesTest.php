<?php

namespace Tests\Feature\Shop;

use App\Models\UserPackage;
use Tests\Feature\Order\OrderTestCase;

class MyPackagesTest extends OrderTestCase
{
    public function test_guest_must_log_in(): void
    {
        $this->get('/my-packages')->assertRedirect('/login');
    }

    public function test_shows_only_own_packages_with_status_and_total(): void
    {
        $this->buy('START40', 2);
        $this->buy('PLUS100');
        $this->buy('LONG250');
        [$expired, $usedUp] = UserPackage::orderBy('id')->take(2)->get()->all();
        $expired->update(['expires_at' => now()->subDay()]);
        $usedUp->update(['kwh_remaining' => 0]);
        UserPackage::where('package_id', $this->packageId('PLUS100'))->update(['kwh_remaining' => 62.5]);

        $this->actingAs($this->user)->get('/my-packages')->assertOk()
            ->assertSeeText(['312,5 kWh', '62,5 kWh', 'Còn hạn', 'Hết hạn', 'Đã dùng hết'])
            ->assertSeeInOrder(['Phổ thông', 'Đường dài', 'Khởi đầu']);

        $this->actingAs($this->newUser('khac@wtcharge.test'))->get('/my-packages')
            ->assertSeeText('Bạn chưa có gói nào')
            ->assertDontSeeText('Phổ thông');
    }
}
