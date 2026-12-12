@extends('layouts.admin')

@section('judul', 'Aktifkan Two-Factor Authentication')
@section('subjudul', 'Amankan akun admin dengan Authenticator atau kode OTP email.')

@section('isi')
<div class="panel" style="max-width: 560px; margin: 0 auto;">
    <h2>Pilih metode verifikasi</h2>
    <div class="chips-filter chips-admin" style="margin-bottom: 18px;">
        <a href="{{ route('admin.2fa.setup', ['metode' => 'authenticator']) }}" class="{{ $metode !== 'email' ? 'active' : '' }}">Aplikasi Authenticator</a>
        <a href="{{ route('admin.2fa.setup', ['metode' => 'email']) }}" class="{{ $metode === 'email' ? 'active' : '' }}">Kode OTP Email</a>
    </div>

    @if($metode === 'email')
        <h3>Kode OTP Email</h3>
        <p class="muted">Kode 6 digit akan dikirim ke <strong>{{ auth()->user()->email }}</strong> dan berlaku 5 menit.</p>
        <form method="POST" action="{{ route('admin.2fa.kirim-otp') }}" style="margin-bottom: 14px;">
            @csrf
            <button class="btn btn-outline btn-sm" type="submit">Kirim kode ke email</button>
        </form>
    @else
        <h3>Scan QR dengan Authenticator</h3>
        <p class="muted">Buka Google Authenticator / Authy → Tambah akun → Scan QR. Kalau tidak bisa scan, pilih “Masukkan kunci secara manual”.</p>
        <div style="text-align: center; margin: 18px 0;">
            <img src="{{ $qr }}" alt="QR 2FA" width="220" height="220" style="border: 1px solid var(--border); border-radius: 10px; padding: 8px; background: #fff;">
        </div>
        <p><strong>Kunci manual:</strong> <code style="word-break: break-all;">{{ $secret }}</code></p>
    @endif

    <form method="POST" action="{{ route('admin.2fa.enable') }}">
        @csrf
        <input type="hidden" name="metode" value="{{ $metode }}">
        <label for="kode">Kode 6 digit</label>
        <input id="kode" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required autofocus>
        <button class="btn btn-primary" type="submit" style="margin-top: 12px;">Aktifkan 2FA</button>
    </form>
</div>
@endsection
