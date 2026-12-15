@extends('layouts.app')

@section('title', 'Masuk')

@section('body')

<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
    <defs>
        <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
        <symbol id="i-back" viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></symbol>
        <symbol id="i-check" viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></symbol>
        <symbol id="i-recycle" viewBox="0 0 24 24"><path d="M20 12a8 8 0 0 0-14-5.3M4 4v4h4M4 12a8 8 0 0 0 14 5.3M20 20v-4h-4"/></symbol>
        <symbol id="i-leaf" viewBox="0 0 24 24"><path d="M5 19c0-8 5-14 15-14 0 10-6 15-14 15M5 19c2-4 5-7 9-9"/></symbol>
        <symbol id="i-mail" viewBox="0 0 24 24"><path d="M4 6h16v12H4zM4 7l8 6 8-6"/></symbol>
        <symbol id="i-lock" viewBox="0 0 24 24"><path d="M6 11h12v9H6zM8 11V8a4 4 0 0 1 8 0v3M12 15v2"/></symbol>
        <symbol id="i-bottle" viewBox="0 0 24 24"><path d="M10 3h4v3l2 3v11a1 1 0 0 1-1 1H9a1 1 0 0 1-1-1V9l2-3V3zM8 13h8"/></symbol>
        <symbol id="i-paper" viewBox="0 0 24 24"><path d="M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h6"/></symbol>
        <symbol id="i-can" viewBox="0 0 24 24"><path d="M7 5c0-1.1 2.2-2 5-2s5 .9 5 2-2.2 2-5 2-5-.9-5-2zM7 5v14c0 1.1 2.2 2 5 2s5-.9 5-2V5M7 12c0 1.1 2.2 2 5 2s5-.9 5-2"/></symbol>
    </defs>
</svg>

<div class="gf-landing gf-auth">
    <span class="gf-auth-leaf gf-auth-leaf-1"><svg class="gf-ico"><use href="#i-leaf"/></svg></span>
    <span class="gf-auth-leaf gf-auth-leaf-2"><svg class="gf-ico"><use href="#i-recycle"/></svg></span>

    <main class="gf-auth-shell">
        <a class="gf-brand" href="{{ route('home') }}">
            <x-brand-mark class="gf-brand-mark" />
            <span class="gf-brand-text">Sampah<b>Kita</b><small>Bank Sampah Darakan Barat</small></span>
        </a>

        <figure class="gf-auth-scene">
            <img src="{{ asset('images/WhatsApp Image 2026-12-14 at 08.23.17.jpeg') }}" alt="Warga memilah botol plastik dan kardus di lokasi bank sampah" width="1204" height="1600" fetchpriority="high" decoding="async">
            <figcaption>
                <span>Bank Sampah Darakan Barat</span>
                <strong>Pilah dari rumah, tabung untuk masa depan.</strong>
            </figcaption>
        </figure>

        <section class="gf-auth-card">
            <div class="gf-auth-chips" aria-hidden="true">
                <span class="t-mint"><svg class="gf-ico"><use href="#i-bottle"/></svg></span>
                <span class="t-sun"><svg class="gf-ico"><use href="#i-paper"/></svg></span>
                <span class="t-peach"><svg class="gf-ico"><use href="#i-can"/></svg></span>
            </div>

            <span class="gf-kicker">Selamat datang kembali</span>
            <h1>Masuk ke akunmu</h1>
            <p class="gf-auth-sub">Lanjutkan langkah baikmu untuk lingkungan.</p>

            @if (session('status'))
                <div class="gf-alert gf-alert-success">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="gf-form">
                @csrf

                @if (config('services.captcha.turnstile_site_key'))
                    <div class="cf-turnstile" data-sitekey="{{ config('services.captcha.turnstile_site_key') }}"></div>
                    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
                @endif

                <div class="gf-field">
                    <label for="email">Email</label>
                    <div class="gf-input @error('email') has-error @enderror">
                        <svg class="gf-ico"><use href="#i-mail"/></svg>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus autocomplete="email">
                    </div>
                    @error('email')<small class="gf-error">{{ $message }}</small>@enderror
                </div>

                <div class="gf-field">
                    <label for="password">Kata sandi</label>
                    <div class="gf-input @error('password') has-error @enderror">
                        <svg class="gf-ico"><use href="#i-lock"/></svg>
                        <input id="password" type="password" name="password" placeholder="Masukkan kata sandi" required autocomplete="current-password">
                    </div>
                    @error('password')<small class="gf-error">{{ $message }}</small>@enderror
                </div>

                <label class="gf-check-row">
                    <input type="checkbox" name="remember" value="1">
                    <span class="gf-checkbox"><svg class="gf-ico"><use href="#i-check"/></svg></span>
                    Ingat saya
                </label>
                <p class="gf-auth-switch"><a href="{{ route('password.request') }}">Lupa kata sandi?</a></p>

                <button class="gf-btn gf-btn-orange gf-btn-lg gf-btn-full" type="submit">Masuk <svg class="gf-ico"><use href="#i-arrow"/></svg></button>
            </form>

            <p class="gf-auth-switch">Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a></p>
        </section>

        <a class="gf-auth-back" href="{{ route('home') }}"><svg class="gf-ico"><use href="#i-back"/></svg> Kembali ke beranda</a>
    </main>
</div>
@endsection
