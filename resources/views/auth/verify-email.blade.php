@extends('layouts.app')

@section('title', 'Verifikasi email')

@section('body')
<div class="gf-landing gf-auth">
    <main class="gf-auth-shell">
        <section class="gf-auth-card">
            <span class="gf-kicker">Verifikasi akun</span>
            <h1>Periksa email Anda</h1>
            <p class="gf-auth-sub">Buka tautan verifikasi yang dikirim ke email terdaftar.</p>
            @if (session('status'))<div class="gf-alert gf-alert-success">{{ session('status') }}</div>@endif
            <form method="POST" action="{{ route('verification.send') }}" class="gf-form">
                @csrf
                <button class="gf-btn gf-btn-orange gf-btn-lg gf-btn-full" type="submit">Kirim ulang tautan</button>
            </form>
        </section>
    </main>
</div>
@endsection
