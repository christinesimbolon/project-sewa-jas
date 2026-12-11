<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorController extends Controller
{
    public function setup(Google2FA $google2fa): View|RedirectResponse
    {
        $user = auth()->user();

        if ($user->two_factor_confirmed_at) {
            return redirect()->route('admin.2fa.verify');
        }

        if (! $user->two_factor_secret) {
            $user->update(['two_factor_secret' => $google2fa->generateSecretKey()]);
        }

        $uri = $google2fa->getQRCodeUrl(
            'Sewa Jas Tanjungpinang',
            $user->email,
            $user->two_factor_secret,
        );
        $qr = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data='.rawurlencode($uri);

        return view('admin.2fa.setup', compact('qr'), ['secret' => $user->two_factor_secret]);
    }

    public function enable(Request $request, Google2FA $google2fa): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Kode 6 digit wajib diisi.',
            'code.digits' => 'Kode harus 6 digit.',
        ]);

        $user = auth()->user();
        if (! $user->two_factor_secret || ! $google2fa->verifyKey($user->two_factor_secret, $data['code'], 1)) {
            return back()->with('error', 'Kode tidak valid. Pastikan waktu HP kamu sudah akurat.');
        }

        $user->update(['two_factor_confirmed_at' => now()]);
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

    public function verifyPost(Request $request, Google2FA $google2fa): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Kode 6 digit wajib diisi.',
            'code.digits' => 'Kode harus 6 digit.',
        ]);

        $user = auth()->user();
        if (! $user->two_factor_secret || ! $google2fa->verifyKey($user->two_factor_secret, $data['code'], 1)) {
            return back()->with('error', 'Kode salah atau sudah kedaluwarsa. Coba lagi.');
        }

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
        if (! Hash::check($data['password'], $user->password)
            || ! $google2fa->verifyKey($user->two_factor_secret ?? '', $data['code'], 1)) {
            return back()->with('error', 'Password atau kode 2FA tidak benar.');
        }

        $user->update(['two_factor_secret' => null, 'two_factor_confirmed_at' => null]);
        $request->session()->forget('2fa_verified');

        return redirect()->route('admin.dashboard')->with('sukses', '2FA sudah dinonaktifkan.');
    }
}
