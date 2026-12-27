<?php

namespace Tests\Feature\Account;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleTest extends TestCase
{
    use RefreshDatabase;

    private const FORM = ['name' => 'VinFast VF 9', 'license_plate' => '51K-123.45', 'battery_kwh' => 123, 'consumption_kwh_per_100km' => 25.5];

    public function test_guest_must_log_in(): void
    {
        $this->post('/account/vehicles', self::FORM)->assertRedirect('/login');
        $this->assertSame(0, Vehicle::count());
    }

    public function test_customer_adds_edits_and_deletes_a_vehicle(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/account')->assertOk()->assertSee('Bạn chưa lưu xe nào')->assertDontSee('Long Range AWD');

        $this->post('/account/vehicles', self::FORM + ['user_id' => 999])->assertRedirect('/account#xe-cua-toi')->assertSessionHas('ok');
        $vehicle = Vehicle::sole();
        $this->assertSame($user->id, $vehicle->user_id);
        $this->get('/account')->assertSee('VinFast VF 9')->assertSee('51K-123.45')->assertSee('25.5');

        $this->put("/account/vehicles/$vehicle->id", ['battery_kwh' => 92, 'license_plate' => ''] + self::FORM)->assertSessionHasNoErrors();
        $this->assertSame(92.0, $vehicle->refresh()->battery_kwh);
        $this->assertNull($vehicle->license_plate);

        $this->delete("/account/vehicles/$vehicle->id")->assertRedirect('/account#xe-cua-toi');
        $this->assertSame(0, Vehicle::count());
    }

    public function test_bad_numbers_are_rejected_and_the_form_opens_again(): void
    {
        $this->actingAs(User::factory()->create());

        foreach ([['battery_kwh' => 0], ['battery_kwh' => 'abc'], ['consumption_kwh_per_100km' => 101], ['name' => '']] as $bad) {
            $this->post('/account/vehicles', $bad + self::FORM)->assertSessionHasErrorsIn('vehicle-new', array_keys($bad));
        }
        $this->assertSame(0, Vehicle::count());

        $this->from('/account')->followingRedirects()->post('/account/vehicles', ['battery_kwh' => 0] + self::FORM)
            ->assertSee('Dung lượng pin phải là số từ 1 đến 300 kWh.')->assertSee('data-open', false)->assertSee('value="VinFast VF 9"', false);
    }

    public function test_cannot_touch_vehicle_of_another_customer(): void
    {
        $vehicle = Vehicle::create(self::FORM + ['user_id' => User::factory()->create()->id]);
        $this->actingAs(User::factory()->create());

        $this->get('/account')->assertDontSee('51K-123.45');
        $this->put("/account/vehicles/$vehicle->id", ['name' => 'Khác'] + self::FORM)->assertNotFound();
        $this->delete("/account/vehicles/$vehicle->id")->assertNotFound();
        $this->assertSame('VinFast VF 9', $vehicle->refresh()->name);
    }
}
