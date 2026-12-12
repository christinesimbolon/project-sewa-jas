@extends('layouts.admin')

@section('judul', 'Aktifkan Two-Factor Authentication')
@section('subjudul', 'Amankan akun admin dengan kode OTP yang dikirim ke email.')

@section('isi')
<div class="panel" style="max-width: 560px; margin: 0 auto;">
    <h2>Kode OTP Email</h2>
    <p class="muted">Kode 6 digit akan dikirim ke <strong>{{ auth()->user()->email }}</strong> dan berlaku 5 menit.</p>
    <form method="POST" action="{{ route('admin.2fa.kirim-otp') }}" style="margin-bottom: 14px;">
        @csrf
        <button class="btn btn-outline btn-sm" type="submit">Kirim kode ke email</button>
    </form>

    <form method="POST" action="{{ route('admin.2fa.enable') }}">
        @csrf
        <label for="kode">Kode 6 digit dari email</label>
        <input id="kode" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required autofocus>
        <button class="btn btn-primary" type="submit" style="margin-top: 12px;">Aktifkan 2FA</button>
    </form>
</div>
@endsection
