@extends('layouts.app')

@section('title', 'Lupa kata sandi')

@section('body')
<div class="gf-landing gf-auth">
    <main class="gf-auth-shell">
        <a class="gf-brand" href="{{ route('home') }}">
            <x-brand-mark class="gf-brand-mark" />
            <span class="gf-brand-text">Sampah<b>Kita</b><small>Bank Sampah Darakan Barat</small></span>
        </a>
        <section class="gf-auth-card">
            <span class="gf-kicker">Pemulihan akun</span>
            <h1>Lupa kata sandi</h1>
            <p class="gf-auth-sub">Masukkan email terdaftar untuk menerima tautan reset.</p>
            @if (session('status'))<div class="gf-alert gf-alert-success">{{ session('status') }}</div>@endif
            <form method="POST" action="{{ route('password.email') }}" class="gf-form">
                @csrf
                <div class="gf-field">
                    <label for="email">Email</label>
                    <input class="plain-input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
                    @error('email')<small class="gf-error">{{ $message }}</small>@enderror
                </div>
                <button class="gf-btn gf-btn-orange gf-btn-lg gf-btn-full" type="submit">Kirim tautan reset</button>
            </form>
            <p class="gf-auth-switch"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
        </section>
    </main>
</div>
@endsection
