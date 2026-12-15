@extends('layouts.app')

@section('title', 'Daftar nasabah')

@section('body')

<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
    <defs>
        <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
        <symbol id="i-back" viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></symbol>
        <symbol id="i-recycle" viewBox="0 0 24 24"><path d="M20 12a8 8 0 0 0-14-5.3M4 4v4h4M4 12a8 8 0 0 0 14 5.3M20 20v-4h-4"/></symbol>
        <symbol id="i-leaf" viewBox="0 0 24 24"><path d="M5 19c0-8 5-14 15-14 0 10-6 15-14 15M5 19c2-4 5-7 9-9"/></symbol>
        <symbol id="i-mail" viewBox="0 0 24 24"><path d="M4 6h16v12H4zM4 7l8 6 8-6"/></symbol>
        <symbol id="i-lock" viewBox="0 0 24 24"><path d="M6 11h12v9H6zM8 11V8a4 4 0 0 1 8 0v3M12 15v2"/></symbol>
        <symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-6 8-6s8 2 8 6"/></symbol>
        <symbol id="i-phone" viewBox="0 0 24 24"><path d="M7 3h10v18H7zM11 18h2"/></symbol>
        <symbol id="i-home" viewBox="0 0 24 24"><path d="M4 11l8-7 8 7M6 10v10h12V10M10 20v-5h4v5"/></symbol>
        <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 4.5-3.2 7.6-8 9-4.8-1.4-8-4.5-8-9V6zM8.5 12l2.5 2.5 4.5-5"/></symbol>
        <symbol id="i-bottle" viewBox="0 0 24 24"><path d="M10 3h4v3l2 3v11a1 1 0 0 1-1 1H9a1 1 0 0 1-1-1V9l2-3V3zM8 13h8"/></symbol>
        <symbol id="i-paper" viewBox="0 0 24 24"><path d="M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h6"/></symbol>
        <symbol id="i-can" viewBox="0 0 24 24"><path d="M7 5c0-1.1 2.2-2 5-2s5 .9 5 2-2.2 2-5 2-5-.9-5-2zM7 5v14c0 1.1 2.2 2 5 2s5-.9 5-2V5M7 12c0 1.1 2.2 2 5 2s5-.9 5-2"/></symbol>
    </defs>
</svg>

<div class="gf-landing gf-auth">
    <span class="gf-auth-leaf gf-auth-leaf-1"><svg class="gf-ico"><use href="#i-leaf"/></svg></span>
    <span class="gf-auth-leaf gf-auth-leaf-2"><svg class="gf-ico"><use href="#i-recycle"/></svg></span>

    <main class="gf-auth-shell is-wide">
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

            <span class="gf-kicker">Gabung komunitas</span>
            <h1>Buat akun nasabah</h1>
            <p class="gf-auth-sub">Mulai pilah sampah dan kumpulkan tabungan.</p>

            <div class="gf-notice">
                <span class="gf-notice-ico"><svg class="gf-ico"><use href="#i-shield"/></svg></span>
                <div>
                    <strong>Perlu persetujuan admin</strong>
                    <span>Setelah mendaftar, akun akan ditinjau admin. Anda dapat login setelah akun disetujui.</span>
                </div>
            </div>

            <form method="POST" action="{{ route('register.store') }}" class="gf-form">
                @csrf

                @if (config('services.captcha.turnstile_site_key'))
                    <div class="cf-turnstile" data-sitekey="{{ config('services.captcha.turnstile_site_key') }}"></div>
                    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
                @endif

                <div class="gf-field">
                    <label for="name">Nama lengkap</label>
                    <div class="gf-input @error('name') has-error @enderror">
                        <svg class="gf-ico"><use href="#i-user"/></svg>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="Nama sesuai identitas" required autocomplete="name">
                    </div>
                    @error('name')<small class="gf-error">{{ $message }}</small>@enderror
                </div>

                <div class="gf-field">
                    <label for="email">Email</label>
                    <div class="gf-input @error('email') has-error @enderror">
                        <svg class="gf-ico"><use href="#i-mail"/></svg>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autocomplete="email">
                    </div>
                    @error('email')<small class="gf-error">{{ $message }}</small>@enderror
                </div>

                <div class="gf-form-row">
                    <div class="gf-field">
                        <label for="phone">Nomor telepon <span class="gf-optional">(opsional)</span></label>
                        <div class="gf-input @error('phone') has-error @enderror">
                            <svg class="gf-ico"><use href="#i-phone"/></svg>
                            <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx" autocomplete="tel">
                        </div>
                        @error('phone')<small class="gf-error">{{ $message }}</small>@enderror
                    </div>

                    <div class="gf-field">
                        <label for="rt">RT tempat tinggal</label>
                        <div class="gf-input gf-select @error('rt') has-error @enderror">
                            <svg class="gf-ico"><use href="#i-home"/></svg>
                            <select id="rt" name="rt" required>
                                <option value="">Pilih RT</option>
                                @foreach ($rts as $rt)
                                    <option value="{{ $rt }}" @selected(old('rt') === $rt)>{{ $rt }}</option>
                                @endforeach
                            </select>
                        </div>
                        @error('rt')<small class="gf-error">{{ $message }}</small>@enderror
                    </div>
                </div>

                <div class="gf-form-row">
                    <div class="gf-field">
                        <label for="password">Kata sandi</label>
                        <div class="gf-input @error('password') has-error @enderror">
                            <svg class="gf-ico"><use href="#i-lock"/></svg>
                            <input id="password" type="password" name="password" placeholder="Minimal 8 karakter" required autocomplete="new-password">
                        </div>
                        @error('password')<small class="gf-error">{{ $message }}</small>@enderror
                    </div>

                    <div class="gf-field">
                        <label for="password_confirmation">Konfirmasi kata sandi</label>
                        <div class="gf-input">
                            <svg class="gf-ico"><use href="#i-lock"/></svg>
                            <input id="password_confirmation" type="password" name="password_confirmation" placeholder="Ulangi kata sandi" required autocomplete="new-password">
                        </div>
                    </div>
                </div>

                <button class="gf-btn gf-btn-orange gf-btn-lg gf-btn-full" type="submit">Buat akun <svg class="gf-ico"><use href="#i-arrow"/></svg></button>
            </form>

            <p class="gf-auth-switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
        </section>

        <a class="gf-auth-back" href="{{ route('home') }}"><svg class="gf-ico"><use href="#i-back"/></svg> Kembali ke beranda</a>
    </main>
</div>
@endsection
