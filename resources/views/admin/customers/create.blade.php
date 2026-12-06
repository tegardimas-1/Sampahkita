@extends('layouts.app')
@section('title', 'Tambah nasabah')
@section('body')
<div class="app-shell dashboard-large">
    @include('admin.customers.partials.sidebar')
    <main class="dashboard-main">
        <header class="dashboard-top"><div><a class="breadcrumb" href="{{ route('admin.customers.index') }}">Kelola nasabah /</a> Tambah nasabah</div><div class="top-user">Panel admin <div class="user-avatar small-avatar admin-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div></div></header>
        <div class="dashboard-content form-page">
            <div class="welcome-row"><div><span class="eyebrow">MANAJEMEN AKUN</span><h1>Tambah nasabah</h1><p>Buat akun nasabah baru dan tentukan status persetujuannya.</p></div></div>
            <section class="content-card account-form-card">
                <form method="POST" action="{{ route('admin.customers.store') }}" class="form-stack">
                    @csrf
                    @include('admin.customers.partials.form', ['customer' => null])
                    <button class="button button-green button-full" type="submit">Simpan nasabah <span>→</span></button>
                    <a class="cancel-link" href="{{ route('admin.customers.index') }}">Batal, kembali ke daftar</a>
                </form>
            </section>
        </div>
    </main>
</div>
@endsection
