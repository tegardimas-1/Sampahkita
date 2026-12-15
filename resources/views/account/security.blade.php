@extends('layouts.app')

@section('title', 'Keamanan akun')

@section('body')
<div class="app-shell dashboard-large">
    @if ($user->isAdmin())
        @include('admin.customers.partials.sidebar')
    @else
        @include('partials.customer-sidebar')
    @endif
    <main class="dashboard-main">
        <div class="dashboard-content" style="max-width:760px">
            <a class="button button-outline" href="{{ route('dashboard') }}" style="margin-bottom:18px">
                Kembali ke dashboard
            </a>
            @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif

            <section class="content-card" style="padding:20px;margin-bottom:18px">
                <h1>Keamanan akun</h1>
                <form method="POST" action="{{ route('account.password.update') }}" class="form-stack">
                    @csrf @method('PATCH')
                    <label>Kata sandi saat ini<input type="password" name="current_password" required></label>
                    @error('current_password')<small class="field-error">{{ $message }}</small>@enderror
                    <label>Kata sandi baru<input type="password" name="password" minlength="8" required></label>
                    <label>Konfirmasi kata sandi baru<input type="password" name="password_confirmation" required></label>
                    @error('password')<small class="field-error">{{ $message }}</small>@enderror
                    <button class="button button-green" type="submit">Perbarui kata sandi</button>
                </form>
            </section>

            @unless ($user->isAdmin())
                <section class="content-card" style="padding:20px;margin-bottom:18px">
                    <h2>PIN penarikan</h2>
                    <p>PIN 6 digit melindungi pengajuan penarikan saldo nasabah.</p>
                    <form method="POST" action="{{ route('account.pin.update') }}" class="form-stack">
                        @csrf @method('PATCH')
                        <label>PIN baru 6 digit<input type="password" name="withdrawal_pin" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></label>
                        <label>Konfirmasi PIN baru<input type="password" name="withdrawal_pin_confirmation" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></label>
                        @error('withdrawal_pin')<small class="field-error">{{ $message }}</small>@enderror
                        <button class="button button-outline" type="submit">Simpan PIN</button>
                    </form>
                </section>
            @endunless

            @if ($user->isAdmin())
                <section class="content-card" style="padding:20px">
                    <h2>Verifikasi dua langkah admin</h2>
                    <p>{{ $user->two_factor_enabled ? 'Aktif: setiap login admin akan meminta OTP email.' : 'Nonaktif: login admin hanya menggunakan kata sandi.' }}</p>
                    <form method="POST" action="{{ route('account.two-factor.toggle') }}">
                        @csrf @method('PATCH')
                        <button class="button {{ $user->two_factor_enabled ? 'button-reject' : 'button-green' }}" type="submit">
                            {{ $user->two_factor_enabled ? 'Nonaktifkan 2FA' : 'Aktifkan 2FA' }}
                        </button>
                    </form>
                </section>
            @endif
            <section class="content-card" style="padding:20px;margin-top:18px">
                <h2>Kelola sesi perangkat</h2>
                <p>Lihat dan hentikan perangkat lain yang login ke akun Anda.</p>
                <a class="button button-outline" href="{{ route('account.sessions') }}">Lihat sesi perangkat</a>
            </section>
        </div>
    </main>
</div>
@endsection
