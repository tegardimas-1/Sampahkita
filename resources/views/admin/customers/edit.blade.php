@extends('layouts.app')
@section('title', 'Ubah data nasabah')
@section('body')
<div class="app-shell dashboard-large">
    @include('admin.customers.partials.sidebar')
    <main class="dashboard-main">
        <header class="dashboard-top"><div><a class="breadcrumb" href="{{ route('admin.customers.index') }}">Kelola nasabah /</a> Ubah data</div><div class="top-user">Panel admin <div class="user-avatar small-avatar admin-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div></div></header>
        <div class="dashboard-content form-page">
            <div class="welcome-row"><div><span class="eyebrow">MANAJEMEN AKUN</span><h1>Ubah data nasabah</h1><p>Perbarui informasi atau status akun {{ $customer->name }}.</p></div></div>
            <section class="content-card account-form-card">
                <form method="POST" action="{{ route('admin.customers.update-details', $customer) }}" class="form-stack">
                    @csrf
                    @method('PUT')
                    @include('admin.customers.partials.form', ['customer' => $customer])
                    <button class="button button-green button-full" type="submit">Simpan perubahan <span>→</span></button>
                    <a class="cancel-link" href="{{ route('admin.customers.index') }}">Batal, kembali ke daftar</a>
                </form>
            </section>
        </div>
    </main>
</div>
@endsection
