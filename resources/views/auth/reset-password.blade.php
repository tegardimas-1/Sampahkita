@extends('layouts.app')

@section('title', 'Atur ulang kata sandi')

@section('body')
<div class="gf-landing gf-auth">
    <main class="gf-auth-shell">
        <a class="gf-brand" href="{{ route('home') }}">
            <x-brand-mark class="gf-brand-mark" />
            <span class="gf-brand-text">Sampah<b>Kita</b><small>Bank Sampah Darakan Barat</small></span>
        </a>
        <section class="gf-auth-card">
            <span class="gf-kicker">Pemulihan akun</span>
            <h1>Atur ulang kata sandi</h1>
            <form method="POST" action="{{ route('password.update') }}" class="gf-form">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div class="gf-field">
                    <label for="email">Email</label>
                    <input class="plain-input" id="email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email">
                    @error('email')<small class="gf-error">{{ $message }}</small>@enderror
                </div>
                <div class="gf-field">
                    <label for="password">Kata sandi baru</label>
                    <input class="plain-input" id="password" type="password" name="password" required autocomplete="new-password">
                    @error('password')<small class="gf-error">{{ $message }}</small>@enderror
                </div>
                <div class="gf-field">
                    <label for="password_confirmation">Konfirmasi kata sandi</label>
                    <input class="plain-input" id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
                </div>
                <button class="gf-btn gf-btn-orange gf-btn-lg gf-btn-full" type="submit">Perbarui kata sandi</button>
            </form>
        </section>
    </main>
</div>
@endsection
