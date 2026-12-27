<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private const FORM = [
        'name' => 'Nguyễn Văn An',
        'email' => 'An@WTcharge.test',
        'password' => 'matkhau123',
        'password_confirmation' => 'matkhau123',
        'terms' => 'on',
    ];

    private function user(string $role = 'customer'): User
    {
        $user = new User;
        $user->forceFill(['name' => 'Khách', 'email' => "$role@wtcharge.test", 'password' => 'matkhau123', 'role' => $role])->save();

        return $user;
    }

    public function test_register_creates_a_customer_and_logs_in(): void
    {
        $this->post('/register', self::FORM + ['role' => 'admin'])->assertRedirect('/')->assertSessionHas('ok');

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('an@wtcharge.test', $user->email);
        $this->assertSame('customer', $user->role);
        $this->assertNotSame('matkhau123', $user->password);
        $this->get('/cart')->assertOk();
    }

    public function test_register_rejects_bad_input_and_shows_the_reason(): void
    {
        $this->user();

        $this->post('/register', ['email' => 'CUSTOMER@wtcharge.test'] + self::FORM)->assertSessionHasErrors(['email' => 'Email này đã có tài khoản.']);
        $this->post('/register', ['password_confirmation' => 'khac12345'] + self::FORM)->assertSessionHasErrors('password');
        $this->post('/register', ['password' => 'ngan', 'password_confirmation' => 'ngan'] + self::FORM)->assertSessionHasErrors('password');
        $this->post('/register', array_diff_key(self::FORM, ['terms' => 1]))->assertSessionHasErrors('terms');
        $this->assertGuest();
        $this->assertSame(1, User::count());

        $this->from('/register')->followingRedirects()->post('/register', ['email' => 'sai'] + self::FORM)
            ->assertSee('Email chưa đúng.')->assertSee('Nguyễn Văn An')->assertDontSee('matkhau123');
    }

    public function test_login_returns_to_the_page_the_customer_wanted(): void
    {
        $user = $this->user();
        $this->get('/my-packages')->assertRedirect('/login');

        $this->post('/login', ['email' => 'Customer@wtcharge.test', 'password' => 'matkhau123'])->assertRedirect('/my-packages');
        $this->assertAuthenticatedAs($user);
        $this->get('/login')->assertRedirect('/');
    }

    public function test_wrong_password_is_rejected_then_blocked(): void
    {
        $this->user();
        $wrong = ['email' => 'customer@wtcharge.test', 'password' => 'saimatkhau'];

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', $wrong)->assertSessionHasErrors(['email' => 'Email hoặc mật khẩu không đúng.']);
        }

        $this->post('/login', ['password' => 'matkhau123'] + $wrong)->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/login', ['password' => 'matkhau123'] + $wrong)->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_logout(): void
    {
        $this->actingAs($this->user())->withSession(['cart' => [1 => 2]])->post('/logout')->assertRedirect('/')->assertSessionMissing('cart');
        $this->assertGuest();
    }

    public function test_only_admin_can_open_admin_page(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs($this->user())->get('/admin')->assertForbidden();
        $this->actingAs($this->user('admin'))->get('/admin')->assertOk();

        auth()->logout();
        $this->post('/login', ['email' => 'admin@wtcharge.test', 'password' => 'matkhau123'])->assertRedirect('/admin');
    }

    public function test_account_page_shows_the_logged_in_user(): void
    {
        $this->get('/account')->assertRedirect('/login');
        $this->actingAs($this->user())->get('/account')->assertOk()->assertSee('customer@wtcharge.test')->assertDontSee('Trương Anh Quân');
    }
}
