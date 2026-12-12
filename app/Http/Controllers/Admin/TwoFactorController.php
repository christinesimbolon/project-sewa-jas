<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    private const EMAIL_METODE = 'email:';

    public function setup(): View|RedirectResponse
    {
        $user = auth()->user();

        if ($user->two_factor_confirmed_at) {
            return redirect()->route('admin.2fa.verify');
        }

        if (! $user->two_factor_secret) {
            $user->update(['two_factor_secret' => self::EMAIL_METODE.'pending']);
        }

        return view('admin.2fa.setup');
    }

    /** Kirim kode OTP 6 digit ke email admin. */
    public function kirimOtp(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $kode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $request->session()->put('2fa_email_otp', $kode);
        $request->session()->put('2fa_email_otp_expired', now()->addMinutes(5)->timestamp);

        try {
            Mail::raw(
                'Kode verifikasi Sewa Jas Tanjungpinang: '.$kode.'. Berlaku selama 5 menit. Jangan bagikan kode ini kepada siapa pun.',
                fn ($m) => $m->to($user->email)->subject('Kode 2FA Sewa Jas Tanjungpinang'),
            );
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal mengirim email: '.$e->getMessage());
        }

        return back()->with('sukses', 'Kode OTP sudah dikirim ke '.$user->email);
    }

    public function enable(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Kode 6 digit wajib diisi.',
            'code.digits' => 'Kode harus 6 digit.',
        ]);

        if (! $this->cekOtpEmail($request, $data['code'])) {
            return back()->with('error', 'Kode OTP salah atau sudah kedaluwarsa.');
        }

        $user = auth()->user();
        $user->update([
            'two_factor_secret' => self::EMAIL_METODE.'aktif',
            'two_factor_confirmed_at' => now(),
        ]);
        $request->session()->forget(['2fa_email_otp', '2fa_email_otp_expired']);
        $request->session()->put('2fa_verified', true);

        return redirect()->route('admin.dashboard')->with('sukses', 'Two-Factor Authentication sudah aktif.');
    }

    public function verify(): View|RedirectResponse
    {
        $user = auth()->user();

        if (! $user->two_factor_confirmed_at) {
            return redirect()->route('admin.2fa.setup');
        }

        return view('admin.2fa.verify');
    }

    public function verifyPost(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Kode 6 digit wajib diisi.',
            'code.digits' => 'Kode harus 6 digit.',
        ]);

        if (! $this->cekOtpEmail($request, $data['code'])) {
            return back()->with('error', 'Kode salah atau sudah kedaluwarsa. Coba lagi.');
        }

        $request->session()->forget(['2fa_email_otp', '2fa_email_otp_expired']);
        $request->session()->put('2fa_verified', true);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function disable(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required'],
            'code' => ['required', 'digits:6'],
        ]);

        $user = auth()->user();

        if (! Hash::check($data['password'], $user->password)) {
            return back()->with('error', 'Password akun tidak benar.');
        }

        if (! $this->cekOtpEmail($request, $data['code'])) {
            return back()->with('error', 'Kode OTP tidak benar.');
        }

        $user->update(['two_factor_secret' => null, 'two_factor_confirmed_at' => null]);
        $request->session()->forget(['2fa_verified', '2fa_email_otp', '2fa_email_otp_expired']);

        return redirect()->route('admin.dashboard')->with('sukses', '2FA sudah dinonaktifkan.');
    }

    private function cekOtpEmail(Request $request, string $code): bool
    {
        $simpan = (string) $request->session()->get('2fa_email_otp');
        $kedaluwarsa = (int) $request->session()->get('2fa_email_otp_expired', 0);

        return $simpan !== '' && hash_equals($simpan, $code) && $kedaluwarsa > now()->timestamp;
    }
}
