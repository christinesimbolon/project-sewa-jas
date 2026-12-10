@extends('layouts.app')

@section('title', 'Lupa Kata Sandi — Sewajas.tanjungpinang')

@section('isi')
<section class="auth-section">
    <div class="container">
        <div class="auth-card">
            <div class="auth-visual">
                <span class="eyebrow eyebrow-light">Sewajas.tanjungpinang</span>
                <h2>Lupa kata sandi?</h2>
                <p>Masukkan email akunmu. MinJas akan mengirimkan link untuk membuat kata sandi baru.</p>
                <ul class="auth-benefits">
                    <li>Link berlaku selama 60 menit</li>
                    <li>Kata sandi baru minimal 8 karakter</li>
                    <li>Bisa dipakai untuk akun customer maupun admin</li>
                </ul>
            </div>

            <div class="auth-form-panel">
                <h1>Atur ulang kata sandi</h1>
                <p class="muted">Masukkan email yang terdaftar di akunmu.</p>

                <form method="POST" action="{{ route('password.email') }}" class="form">
                    @csrf
                    <div class="field">
                        <label for="reset-email">Email</label>
                        <input id="reset-email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" placeholder="nama@email.com" required autofocus>
                    </div>
                    <button class="btn btn-primary btn-block" type="submit">Kirim Link Reset</button>
                </form>

                @if(config('mail.default') === 'log')
                    <p class="field-help">Mode lokal: email tidak benar-benar dikirim. Link reset tercatat di <code>storage/logs/laravel.log</code>.</p>
                @endif

                <p class="auth-switch"><a href="{{ route('login') }}">&larr; Kembali ke halaman masuk</a></p>
            </div>
        </div>
    </div>
</section>
@endsection
