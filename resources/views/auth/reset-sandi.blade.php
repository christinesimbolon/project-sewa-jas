@extends('layouts.app')

@section('title', 'Buat Kata Sandi Baru — Sewajas.tanjungpinang')

@section('isi')
<section class="auth-section">
    <div class="container">
        <div class="auth-card">
            <div class="auth-visual">
                <span class="eyebrow eyebrow-light">Sewajas.tanjungpinang</span>
                <h2>Buat kata sandi baru.</h2>
                <p>Pilih kata sandi yang mudah kamu ingat tetapi sulit ditebak orang lain.</p>
                <ul class="auth-benefits">
                    <li>Minimal 8 karakter</li>
                    <li>Gunakan kombinasi huruf dan angka</li>
                    <li>Jangan bagikan kata sandi ke orang lain</li>
                </ul>
            </div>

            <div class="auth-form-panel">
                <h1>Kata sandi baru</h1>
                <p class="muted">Masukkan kata sandi baru untuk akun {{ $email }}.</p>

                <form method="POST" action="{{ route('password.update') }}" class="form">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <div class="field">
                        <label for="reset-email">Email</label>
                        <input id="reset-email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required>
                    </div>
                    <div class="field">
                        <label for="reset-password">Kata sandi baru</label>
                        <input id="reset-password" type="password" name="password" autocomplete="new-password" placeholder="Minimal 8 karakter" required autofocus>
                    </div>
                    <div class="field">
                        <label for="reset-password-confirmation">Ulangi kata sandi baru</label>
                        <input id="reset-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" placeholder="Ulangi kata sandi baru" required>
                    </div>
                    <button class="btn btn-primary btn-block" type="submit">Simpan Kata Sandi Baru</button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
