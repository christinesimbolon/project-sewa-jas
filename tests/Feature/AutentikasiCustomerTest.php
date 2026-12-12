<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AutentikasiCustomerTest extends TestCase
{
    use RefreshDatabase;

    private function dataRegistrasi(array $override = []): array
    {
        return array_merge([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'nomor_hp' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ], $override);
    }

    public function test_registrasi_menyimpan_akun_customer_dengan_password_ter_hash(): void
    {
        $response = $this->post('/daftar', $this->dataRegistrasi([
            'email' => 'Budi.Santoso@Example.COM',
        ]));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('sukses');

        $user = User::where('email', 'budi.santoso@example.com')->first();

        $this->assertNotNull($user, 'Akun customer harus benar-benar tersimpan di tabel users.');
        $this->assertSame(Role::Customer, $user->role);
        $this->assertNotSame('rahasia123', $user->password);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_registrasi_email_duplikat_ditolak_tanpa_membuat_akun_baru(): void
    {
        User::factory()->create(['email' => 'budi@example.com']);

        $this->post('/daftar', $this->dataRegistrasi([
            'email' => 'BUDI@example.com',
        ]))->assertSessionHasErrors('email');

        $this->assertSame(1, User::where('email', 'budi@example.com')->count());
        $this->assertDatabaseCount('users', 1);
    }

    public function test_customer_dapat_login_kembali_setelah_logout_dan_akun_tetap_ada(): void
    {
        $user = User::factory()->create([
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
        ]);

        // Login memakai email huruf besar tetap harus cocok.
        $this->post('/masuk', [
            'email' => 'BUDI@example.com',
            'password' => 'rahasia123',
        ])->assertRedirect(route('beranda'));

        $this->assertAuthenticatedAs($user);

        // Logout hanya mengakhiri sesi, bukan menghapus akun.
        $this->post('/keluar')->assertRedirect(route('beranda'));
        $this->assertGuest();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'budi@example.com',
        ]);

        // Login kembali dengan akun yang sama tanpa registrasi ulang.
        $this->post('/masuk', [
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
        ])->assertRedirect(route('beranda'));

        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_password_salah_tidak_bisa_login(): void
    {
        User::factory()->create([
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
        ]);

        $this->post('/masuk', [
            'email' => 'budi@example.com',
            'password' => 'salah123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_remember_me_membuat_token_dan_cookie(): void
    {
        $user = User::factory()->create([
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
            'remember_token' => null,
        ]);

        $response = $this->post('/masuk', [
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('beranda'));
        $response->assertCookie(Auth::guard('web')->getRecallerName());
        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_login_tanpa_remember_me_tidak_membuat_token_ingat(): void
    {
        $user = User::factory()->create([
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
            'remember_token' => null,
        ]);

        $this->post('/masuk', [
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
        ])->assertRedirect(route('beranda'));

        $this->assertNull($user->fresh()->remember_token);
    }

    public function test_admin_tetap_diarahkan_ke_dashboard(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'sewajas.tanjungpinang@gmail.com',
            'password' => '@dminwebsite123',
        ]);

        $this->post('/masuk', [
            'email' => 'sewajas.tanjungpinang@gmail.com',
            'password' => '@dminwebsite123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_halaman_login_punya_tombol_lihat_sandi_dengan_input_password_awal(): void
    {
        $response = $this->get('/masuk');

        $response->assertOk();
        $response->assertSee('id="login-password" type="password" name="password"', false);
        $response->assertSee('class="password-toggle" data-password-toggle aria-controls="login-password" aria-pressed="false"', false);
        $response->assertSee('aria-label="Lihat kata sandi"', false);
    }
}
