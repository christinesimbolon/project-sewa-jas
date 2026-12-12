@extends('layouts.admin')

@section('judul', 'Verifikasi PIN Admin')
@section('subjudul', 'Masukkan PIN rahasia pemilik untuk membuka dashboard.')

@section('isi')
<div class="panel" style="max-width: 460px; margin: 0 auto;">
    <h2>Masukkan PIN Admin</h2>
    <p class="muted">PIN ini hanya diketahui pemilik Sewa Jas Tanjungpinang.</p>
    <form method="POST" action="{{ route('admin.pin.verify') }}">
        @csrf
        <label for="pin">PIN</label>
        <input id="pin" name="pin" type="password" inputmode="numeric" autocomplete="off" maxlength="10" required autofocus>
        <button class="btn btn-primary" type="submit" style="margin-top: 12px;">Masuk Dashboard</button>
    </form>
</div>
@endsection
