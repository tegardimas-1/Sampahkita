@extends('layouts.app')

@section('title', 'Verifikasi dua langkah')

@section('body')
<div class="gf-landing gf-auth">
    <main class="gf-auth-shell">
        <section class="gf-auth-card">
            <span class="gf-kicker">Keamanan admin</span>
            <h1>Masukkan kode verifikasi</h1>
            <p class="gf-auth-sub">Kode enam digit telah dikirim ke email akun admin.</p>
            <form method="POST" action="{{ route('two-factor.verify') }}" class="gf-form">
                @csrf
                <div class="gf-field">
                    <label for="code">Kode OTP</label>
                    <input class="plain-input" id="code" name="code" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" required autofocus>
                    @error('code')<small class="gf-error">{{ $message }}</small>@enderror
                </div>
                <button class="gf-btn gf-btn-orange gf-btn-lg gf-btn-full" type="submit">Verifikasi</button>
            </form>
        </section>
    </main>
</div>
@endsection
