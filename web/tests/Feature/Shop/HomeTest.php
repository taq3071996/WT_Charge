<?php

namespace Tests\Feature\Shop;

use Tests\Feature\Order\OrderTestCase;

class HomeTest extends OrderTestCase
{
    public function test_main_button_matches_the_visitor(): void
    {
        $this->get('/')->assertOk()->assertSeeText('Tạo tài khoản');
        $this->actingAs($this->user)->get('/')->assertDontSeeText('Tạo tài khoản')->assertSee(route('my-packages'));

        $this->user->forceFill(['role' => 'admin'])->save();
        $this->get('/')->assertOk()->assertDontSee(route('my-packages'));
    }
}
