<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LupaKataSandiTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_bisa_minta_link_reset_kata_sandi(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'customer@example.com']);

        $this->post('/lupa-kata-sandi', ['email' => $user->email])
            ->assertSessionHas('sukses');

        Notification::assertSentTo($user, ResetPassword::class);
    }
}
