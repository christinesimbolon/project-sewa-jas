<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TwoFactorEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_kode_otp_email_bisa_mengaktifkan_dan_memverifikasi_2fa(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create([
            'email' => 'admin-otp@example.com',
        ]);

        $this->actingAs($admin)
            ->post('/admin/2fa/kirim-otp')
            ->assertRedirect();

        $kode = session('2fa_email_otp');
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $kode);

        $this->post('/admin/2fa/enable', [
            'metode' => 'email',
            'code' => $kode,
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertNotNull($admin->fresh()->two_factor_confirmed_at);
        $this->assertStringStartsWith('email:', (string) $admin->fresh()->two_factor_secret);

        // Simulasikan login berikutnya: verifikasi belum lolos.
        session()->forget('2fa_verified');

        $this->post('/admin/2fa/kirim-otp')->assertRedirect();
        $kodeBaru = session('2fa_email_otp');

        $this->post('/admin/2fa/verify', ['code' => $kodeBaru])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertTrue(session()->get('2fa_verified'));
    }
}
