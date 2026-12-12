@extends('layouts.admin')

@section('judul', 'Verifikasi Two-Factor Authentication')
@section('subjudul', 'Masukkan kode 6 digit untuk melanjutkan.')

@section('isi')
<div class="panel" style="max-width: 500px; margin: 0 auto;">
    <h2>Masukkan kode 2FA</h2>

    @if($metodeEmail)
        <p class="muted">Kode OTP dikirim ke <strong>{{ auth()->user()->email }}</strong> dan berlaku 5 menit.</p>
        <form method="POST" action="{{ route('admin.2fa.kirim-otp') }}" style="margin-bottom: 14px;">
            @csrf
            <button class="btn btn-outline btn-sm" type="submit">Kirim ulang kode</button>
        </form>
    @else
        <p class="muted">Buka aplikasi Authenticator lalu ketik kode 6 digit yang sedang tampil.</p>
    @endif

    <form method="POST" action="{{ route('admin.2fa.verify') }}">
        @csrf
        <label for="kode">Kode 6 digit</label>
        <input id="kode" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required autofocus>
        <button class="btn btn-primary" type="submit" style="margin-top: 12px;">Verifikasi</button>
    </form>

    <hr style="margin: 22px 0;">
    <details>
        <summary class="text-link">Nonaktifkan 2FA</summary>
        <form method="POST" action="{{ route('admin.2fa.disable') }}" style="margin-top: 12px;">
            @csrf
            <label for="password">Password akun</label>
            <input id="password" name="password" type="password" required>
            @if($metodeEmail)
                <button class="btn btn-outline btn-sm" type="button" formaction="{{ route('admin.2fa.kirim-otp') }}" style="margin-top: 8px;">Kirim kode ke email</button>
            @endif
            <label for="kode-nonaktif" style="margin-top: 10px;">Kode 6 digit</label>
            <input id="kode-nonaktif" name="code" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" required>
            <button class="btn btn-outline btn-sm" type="submit" style="margin-top: 12px;">Nonaktifkan</button>
        </form>
    </details>
</div>
@endsection
