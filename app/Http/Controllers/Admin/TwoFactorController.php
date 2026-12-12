<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorController extends Controller
{
    private const EMAIL_METODE = 'email:';

    public function setup(Request $request, Google2FA $google2fa): View|RedirectResponse
    {
        $user = auth()->user();

        if ($user->two_factor_confirmed_at) {
            return redirect()->route('admin.2fa.verify');
        }

        $metode = $request->input('metode', 'authenticator');

        if ($metode === 'email' && ! $user->two_factor_secret) {
            $user->update(['two_factor_secret' => self::EMAIL_METODE.'pending']);
        } elseif ($metode === 'authenticator' && str_starts_with((string) $user->two_factor_secret, self::EMAIL_METODE)) {
            $user->update(['two_factor_secret' => null]);
        }

        $qr = null;
        if ($metode !== 'email') {
            if (! $user->two_factor_secret) {
                $user->update(['two_factor_secret' => $google2fa->generateSecretKey()]);
            }
            $uri = $google2fa->getQRCodeUrl(
                'Sewa Jas Tanjungpinang',
                $user->email,
                $user->two_factor_secret,
            );
            $qr = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data='.rawurlencode($uri);
        }

        return view('admin.2fa.setup', [
            'qr' => $qr,
            'secret' => $user->two_factor_secret,
            'metode' => $metode,
        ]);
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

    public function enable(Request $request, Google2FA $google2fa): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'digits:6'],
            'metode' => ['required', 'in:authenticator,email'],
        ], [
            'code.required' => 'Kode 6 digit wajib diisi.',
            'code.digits' => 'Kode harus 6 digit.',
        ]);

        $user = auth()->user();

        if ($data['metode'] === 'email') {
            if (! $this->cekOtpEmail($request, $data['code'])) {
                return back()->with('error', 'Kode OTP salah atau sudah kedaluwarsa.');
            }
            $user->update(['two_factor_secret' => self::EMAIL_METODE.'aktif']);
        } else {
            if (! $user->two_factor_secret
                || str_starts_with((string) $user->two_factor_secret, self::EMAIL_METODE)
                || ! $google2fa->verifyKey($user->two_factor_secret, $data['code'], 1)) {
                return back()->with('error', 'Kode tidak valid. Pastikan waktu HP kamu sudah akurat.');
            }
        }

        $user->update(['two_factor_confirmed_at' => now()]);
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

        return view('admin.2fa.verify', [
            'metodeEmail' => str_starts_with((string) $user->two_factor_secret, self::EMAIL_METODE),
        ]);
    }

    public function verifyPost(Request $request, Google2FA $google2fa): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Kode 6 digit wajib diisi.',
            'code.digits' => 'Kode harus 6 digit.',
        ]);

        $user = auth()->user();

        if (str_starts_with((string) $user->two_factor_secret, self::EMAIL_METODE)) {
            $valid = $this->cekOtpEmail($request, $data['code']);
        } else {
            $valid = $user->two_factor_secret
                && $google2fa->verifyKey($user->two_factor_secret, $data['code'], 1);
        }

        if (! $valid) {
            return back()->with('error', 'Kode salah atau sudah kedaluwarsa. Coba lagi.');
        }

        $request->session()->forget(['2fa_email_otp', '2fa_email_otp_expired']);
        $request->session()->put('2fa_verified', true);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function disable(Request $request, Google2FA $google2fa): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required'],
            'code' => ['required', 'digits:6'],
        ]);

        $user = auth()->user();

        if (! Hash::check($data['password'], $user->password)) {
            return back()->with('error', 'Password akun tidak benar.');
        }

        if (str_starts_with((string) $user->two_factor_secret, self::EMAIL_METODE)) {
            $valid = $this->cekOtpEmail($request, $data['code']);
        } else {
            $valid = $user->two_factor_secret
                && $google2fa->verifyKey($user->two_factor_secret, $data['code'], 1);
        }

        if (! $valid) {
            return back()->with('error', 'Kode 2FA tidak benar.');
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
