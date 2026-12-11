@extends('layouts.admin')

@section('judul', 'Verifikasi Two-Factor Authentication')
@section('subjudul', 'Masukkan kode 6 digit dari aplikasi Authenticator kamu.')

@section('isi')
<div class="panel" style="max-width: 500px; margin: 0 auto;">
    <h2>Masukkan kode 2FA</h2>
    <p class="muted">Buka aplikasi Authenticator lalu ketik kode 6 digit yang sedang tampil.</p>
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
            <label for="kode-nonaktif" style="margin-top: 10px;">Kode 6 digit</label>
            <input id="kode-nonaktif" name="code" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" required>
            <button class="btn btn-outline btn-sm" type="submit" style="margin-top: 12px;">Nonaktifkan</button>
        </form>
    </details>
</div>
@endsection
