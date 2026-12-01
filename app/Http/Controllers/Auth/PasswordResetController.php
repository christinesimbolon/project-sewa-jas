<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function request(): View
    {
        return view('auth.lupa-sandi');
    }

    public function email(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email', 'max:150'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $status = PasswordBroker::sendResetLink($request->only('email'));

        if ($status !== PasswordBroker::RESET_LINK_SENT) {
            $pesan = match ($status) {
                PasswordBroker::INVALID_USER => 'Email tersebut belum terdaftar.',
                PasswordBroker::RESET_THROTTLED => 'Tunggu sebentar sebelum meminta link reset lagi.',
                default => __($status),
            };

            throw ValidationException::withMessages([
                'email' => $pesan,
            ]);
        }

        return back()->with('sukses', 'Link reset kata sandi sudah dikirim ke email tersebut. Cek kotak masuk atau folder spam.');
    }

    public function reset(Request $request, string $token): View
    {
        return view('auth.reset-sandi', [
            'token' => $token,
            'email' => $request->string('email')->toString(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'string', 'email', 'max:150'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $status = PasswordBroker::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            $pesan = match ($status) {
                PasswordBroker::INVALID_TOKEN => 'Link reset tidak valid atau sudah kedaluwarsa. Silakan minta link baru.',
                PasswordBroker::INVALID_USER => 'Email tersebut belum terdaftar.',
                PasswordBroker::RESET_THROTTLED => 'Tunggu sebentar sebelum mencoba lagi.',
                default => __($status),
            };

            throw ValidationException::withMessages([
                'email' => $pesan,
            ]);
        }

        return redirect()->route('login')
            ->with('sukses', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru.');
    }
}
