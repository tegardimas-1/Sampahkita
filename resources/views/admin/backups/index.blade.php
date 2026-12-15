@extends('layouts.app')
@section('title', 'Cadangan data')
@section('body')
<div class="app-shell dashboard-large">
    @include('admin.customers.partials.sidebar')
    <main class="dashboard-main">
        <header class="dashboard-top"><div><span class="breadcrumb">Admin /</span> Cadangan data</div><div class="top-user"><span class="live-dot"></span> Pusat operasional</div></header>
        <div class="dashboard-content backup-content">
            <div class="welcome-row">
                <div><span class="eyebrow">KEAMANAN DATA</span><h1>Cadangan database</h1><p>Unduh salinan database saat ini untuk disimpan dengan aman.</p></div>
                <a class="button button-outline" href="{{ route('dashboard') }}">← Dashboard</a>
            </div>

            <section class="backup-panel content-card">
                <div class="backup-icon" aria-hidden="true">▣</div>
                <div class="backup-copy">
                    <span class="eyebrow">EKSPOR MANUAL</span>
                    <h2>Unduh file cadangan</h2>
                    <p>File SQL mencakup akun, setoran, saldo, penarikan, penjualan, kategori, notifikasi, serta catatan aktivitas. Sesi, cache, antrean pekerjaan, dan token reset kata sandi tidak disertakan.</p>
                    <a class="button button-green" href="{{ route('admin.backups.download') }}">Unduh cadangan .sql <span aria-hidden="true">↓</span></a>
                </div>
            </section>

            <aside class="backup-notice" role="note">
                <strong>Simpan file dengan aman</strong>
                <p>Cadangan memuat data pribadi nasabah dan hash kata sandi. Simpan di media yang terlindungi. Untuk pemulihan, gunakan database MySQL kosong dan minta bantuan pengelola teknis.</p>
            </aside>
        </div>
    </main>
</div>
@endsection
