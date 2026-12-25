<?php

namespace Tests\Feature\Order;

use App\Models\ChargingSession;
use App\Models\UserPackage;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class InternalApiTest extends OrderTestCase
{
    public function test_requires_the_right_key_for_each_api(): void
    {
        $quota = "/api/internal/users/{$this->user->id}/quota";

        $this->getJson($quota)->assertUnauthorized();
        $this->withHeader('X-Internal-Key', 'khoa-sessions')->getJson($quota)->assertUnauthorized();
        $this->withHeader('X-Internal-Key', 'khoa-quota')
            ->postJson('/api/internal/charging-sessions', $this->sessionData())->assertUnauthorized();

        config(['charging.internal_keys.quota' => null]);
        $this->withHeader('X-Internal-Key', '')->getJson($quota)->assertUnauthorized();
    }

    public function test_quota_counts_only_unexpired_packages(): void
    {
        $this->getQuota()->assertOk()->assertJson(['max_kwh' => 0]);
        $this->buy('START40');  // 30 ngày
        $this->buy('PLUS100'); // 60 ngày
        $this->getQuota()->assertJson(['max_kwh' => 140]);

        $this->travel(31)->days();
        $this->getQuota()->assertJson(['max_kwh' => 100]);
        $this->getQuota(999999)->assertNotFound();
    }

    public function test_same_session_sent_twice_is_deducted_once(): void
    {
        $this->buy('START40');

        $first = $this->postSession()->assertOk()->assertJson(['deducted_kwh' => 12.5, 'remaining_kwh' => 27.5])->json();
        $this->buy('PLUS100'); // số dư đổi giữa hai lần gửi, kết quả cũ vẫn phải giữ nguyên
        $second = $this->postSession()->assertOk()->json();

        $this->assertSame($first, $second);
        $this->assertSame(1, ChargingSession::count());
        $this->getQuota()->assertJson(['max_kwh' => 127.5]);
    }

    public function test_deducts_from_package_that_expires_first(): void
    {
        $this->buy('PLUS100'); // mua trước nhưng hết hạn sau
        $this->buy('START40');

        $this->postSession(['kwh' => 45])->assertJson(['remaining_kwh' => 95]);

        $left = UserPackage::with('package')->get()->mapWithKeys(fn ($p) => [$p->package->code => $p->kwh_remaining]);
        $this->assertEquals(['PLUS100' => 95, 'START40' => 0], $left->all());

        $deductions = ChargingSession::first()->deductedPackages->map(fn ($p) => (float) $p->pivot->kwh)->sort()->values()->all();
        $this->assertSame([5.0, 40.0], $deductions);
    }

    public function test_excess_is_recorded_and_balance_never_negative(): void
    {
        $this->buy('START40');

        $this->postSession(['kwh' => 42.345])
            ->assertJson(['deducted_kwh' => 40, 'excess_kwh' => 2.345, 'remaining_kwh' => 0]);
        $this->assertSame(1, ChargingSession::withExcess()->count());
        $this->assertEquals(0, UserPackage::min('kwh_remaining'));
    }

    public function test_many_small_sessions_have_no_rounding_error(): void
    {
        $this->buy('START40');
        for ($i = 1; $i <= 30; $i++) {
            $this->postSession(['session_code' => "S-$i", 'kwh' => 0.1])->assertOk();
        }

        $this->getQuota()->assertExactJson(['max_kwh' => 37]);
    }

    public function test_late_report_still_uses_package_valid_when_charging_started(): void
    {
        $this->buy('START40');
        $times = ['started_at' => now()->toIso8601String(), 'ended_at' => now()->addHour()->toIso8601String()];
        $this->travel(31)->days();

        $this->postSession($times)->assertJson(['deducted_kwh' => 12.5, 'excess_kwh' => 0, 'remaining_kwh' => 0]);
    }

    public function test_stores_time_with_vietnam_offset_correctly(): void
    {
        $this->postSession(['started_at' => '2026-03-01T08:00:00+07:00', 'ended_at' => '2026-03-01T08:30:00+07:00'])->assertOk();

        $this->assertSame('2026-03-01 01:00:00', ChargingSession::first()->started_at->utc()->toDateTimeString());
    }

    public function test_rejects_invalid_data_as_json_without_accept_header(): void
    {
        $this->withHeader('X-Internal-Key', 'khoa-sessions')
            ->post('/api/internal/charging-sessions', $this->sessionData(['kwh' => -1, 'user_id' => 999999, 'ended_at' => '2000-01-01']))
            ->assertStatus(422)->assertJsonValidationErrors(['kwh', 'user_id', 'ended_at']);

        $this->postSession()->assertOk();
        $other = $this->newUser('khac@wtcharge.test');
        $this->postSession(['user_id' => $other->id])->assertStatus(422);
    }

    public function test_database_refuses_negative_balance(): void
    {
        $this->buy('START40');

        $this->expectException(QueryException::class);
        DB::table('user_packages')->update(['kwh_remaining' => -1]);
    }
}
