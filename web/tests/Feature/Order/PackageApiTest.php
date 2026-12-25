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

        $this->getJson('/api/packages')->assertOk()->assertJsonCount(5, 'data')
            ->assertJsonPath('data.0.code', 'START40')->assertJsonPath('data.0.price', 160000);
    }

    public function test_filters_and_sorts(): void
    {
        $this->getJson('/api/packages?min_kwh=50&max_price=900000&min_days=60&sort=-price')->assertOk()
            ->assertJsonCount(3, 'data')->assertJsonPath('data.0.code', 'LONG250');

        $this->get('/api/packages?sort=abc')->assertStatus(422);
    }

    public function test_suggests_smallest_package_that_is_enough(): void
    {
        $this->getJson('/api/packages/suggest?kwh=40')->assertJsonPath('data.code', 'START40');
        $this->getJson('/api/packages/suggest?kwh=40.1')->assertJsonPath('data.code', 'CITY70');
        $this->getJson('/api/packages/suggest?kwh=601')->assertOk()->assertJsonPath('data', null);
    }

    public function test_searches_without_vietnamese_accents_and_in_any_order(): void
    {
        $codes = fn (string $query) => $this->getJson("/api/packages?$query")->assertOk()->json('data.*.code');

        $this->assertSame(['PLUS100'], $codes('q=pho+thong'));
        $this->assertSame(['PLUS100'], $codes('q='.urlencode('PHỔ THÔNG')));
        $this->assertSame(['FAMILY150'], $codes('q=lich+dinh'));
        $this->assertSame([], $codes('q='.urlencode('%')));
        $this->assertSame([], $codes('q='.urlencode("' OR 1=1 --")));
    }

    public function test_combines_category_with_other_filters(): void
    {
        $codes = fn (string $query) => $this->getJson("/api/packages?$query")->assertOk()->json('data.*.code');

        $this->assertSame(['PLUS100', 'FAMILY150', 'LONG250'], $codes('category=du-lich'));
        $this->assertSame(['LONG250', 'FAMILY150'], $codes('category=du-lich&max_unit_price=3700&sort=-kwh'));
        $this->assertSame(['FLEET600'], $codes('min_days=100'));
        $this->assertSame([], $codes('category=khong-co'));
    }

    public function test_search_text_follows_package_edits(): void
    {
        Package::where('code', 'START40')->first()->update(['name' => 'Tiết kiệm']);

        $this->assertSame(['START40'], $this->getJson('/api/packages?q=tiet+kiem')->json('data.*.code'));
        $this->assertSame([], $this->getJson('/api/packages?q=khoi+dau')->json('data.*.code'));
    }

    public function test_search_page_shows_results_and_survives_bad_input(): void
    {
        $this->get('/packages?category=ca-nhan')->assertOk()->assertSee('Thành phố')->assertDontSee('Đường dài')->assertSee('2 gói phù hợp');
        $this->get('/packages?min_kwh=abc&sort=xyz')->assertOk()->assertSee('6 gói phù hợp')->assertSee('Giá trị không hợp lệ');
        $this->get('/packages?q='.urlencode('<script>alert(1)</script>'))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }
}
