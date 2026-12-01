<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Auth\Notifications\ResetPassword;
use Tests\TestCase;

class ResetKataSandiTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_lupa_kata_sandi_dapat_dibuka(): void
    {
        $this->get(route('password.request'))->assertOk();
    }

    public function test_link_reset_dikirim_ke_email_terdaftar(): void
    {
        Notification::fake();

        $user = User::factory()->create(['role' => Role::Customer]);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('sukses');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_kata_sandi_dapat_direset_memakai_token(): void
    {
        $user = User::factory()->create(['role' => Role::Customer]);
        $token = Password::createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'kataSandiBaru123',
            'password_confirmation' => 'kataSandiBaru123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('kataSandiBaru123', $user->fresh()->password));
    }

    public function test_admin_dapat_mereset_kata_sandi_customer(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['role' => Role::Customer]);

        $this->actingAs($admin)
            ->post(route('admin.pengguna.reset-password', $customer), [
                'password' => 'kataSandiBaru123',
                'password_confirmation' => 'kataSandiBaru123',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('kataSandiBaru123', $customer->fresh()->password));
    }
}
