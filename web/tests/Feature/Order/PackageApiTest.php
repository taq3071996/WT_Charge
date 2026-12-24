<?php

namespace Tests\Feature\Order;

use App\Models\Package;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PackageApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PackageSeeder::class);
    }

    public function test_lists_only_active_packages(): void
    {
        Package::where('code', 'LONG250')->update(['is_active' => false]);

        $this->getJson('/api/packages')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.code', 'START40')->assertJsonPath('data.0.price', 160000);
    }

    public function test_filters_and_sorts(): void
    {
        $this->getJson('/api/packages?min_kwh=50&max_price=900000&min_days=60&sort=-price')->assertOk()
            ->assertJsonCount(2, 'data')->assertJsonPath('data.0.code', 'LONG250');

        $this->get('/api/packages?sort=abc')->assertStatus(422);
    }

    public function test_suggests_smallest_package_that_is_enough(): void
    {
        $this->getJson('/api/packages/suggest?kwh=40')->assertJsonPath('data.code', 'START40');
        $this->getJson('/api/packages/suggest?kwh=40.1')->assertJsonPath('data.code', 'PLUS100');
        $this->getJson('/api/packages/suggest?kwh=251')->assertOk()->assertJsonPath('data', null);
    }
}
