@extends('layouts.admin')

@section('judul', 'Aktifkan Two-Factor Authentication')
@section('subjudul', 'Amankan akun admin dengan aplikasi Authenticator.')

@section('isi')
<div class="panel" style="max-width: 560px; margin: 0 auto;">
    <h2>Scan QR dengan Authenticator</h2>
    <p class="muted">Buka Google Authenticator / Authy → Tambah akun → Scan QR. Kalau tidak bisa scan, pilih “Masukkan kunci secara manual”.</p>
    <div style="text-align: center; margin: 18px 0;">
        <img src="{{ $qr }}" alt="QR 2FA" width="220" height="220" style="border: 1px solid var(--border); border-radius: 10px; padding: 8px; background: #fff;">
    </div>
    <p><strong>Kunci manual:</strong> <code style="word-break: break-all;">{{ $secret }}</code></p>
    <form method="POST" action="{{ route('admin.2fa.enable') }}">
        @csrf
        <label for="kode">Kode 6 digit dari aplikasi</label>
        <input id="kode" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required autofocus>
        <button class="btn btn-primary" type="submit" style="margin-top: 12px;">Aktifkan 2FA</button>
    </form>
</div>
@endsection
