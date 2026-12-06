@extends('layouts.app')
@section('title', 'Penjualan ke pengepul')
@section('body')
<div class="app-shell dashboard-large">
    @include('admin.customers.partials.sidebar')
    <main class="dashboard-main">
        <header class="dashboard-top"><div><a class="breadcrumb" href="{{ route('dashboard') }}">Admin /</a> Penjualan ke pengepul</div><div class="top-user">Panel admin</div></header>
        <div class="dashboard-content">
            @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
            <div class="welcome-row"><div><span class="eyebrow">STOK DAN PENJUALAN</span><h1>Penjualan ke pengepul</h1><p>Catat sampah yang keluar dan pantau stok tersedia per jenis.</p></div><a class="button button-outline" href="{{ route('dashboard') }}">← Dashboard</a></div>
            @if ($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif
            <section class="content-card">
                <div class="card-heading"><div><h2>Stok tersedia</h2><p>Setoran disetujui dikurangi berat penjualan yang tercatat.</p></div></div>
                <section class="stats-grid customer-stats dashboard-summary-grid">
                    @foreach ($categories as $category)
                        <article class="stat-card">
                            <div class="stat-top"><span>{{ $category->name }}</span><span class="stat-icon green-icon">♻</span></div>
                            <strong>{{ number_format(max(0, (float) ($category->approved_weight ?? 0) - (float) ($category->sold_weight ?? 0)), 2, ',', '.') }} <em>{{ $category->unit }}</em></strong>
                            <small>Terkumpul {{ number_format((float) ($category->approved_weight ?? 0), 2, ',', '.') }} · Terjual {{ number_format((float) ($category->sold_weight ?? 0), 2, ',', '.') }}</small>
                        </article>
                    @endforeach
                </section>
            </section>
            <section class="content-card">
                <div class="card-heading"><div><h2>Catat penjualan baru</h2><p>Berat penjualan tidak boleh melebihi stok tersedia.</p></div></div>
                <form method="POST" action="{{ route('admin.sales.store') }}" class="form-stack sales-form">
                    @csrf
                    <label>Jenis sampah<select name="waste_category_id" required><option value="">Pilih jenis</option>@foreach ($categories as $category)@php($available = max(0, (float) ($category->approved_weight ?? 0) - (float) ($category->sold_weight ?? 0)))<option value="{{ $category->id }}" @selected(old('waste_category_id') == $category->id)>{{ $category->name }} · tersedia {{ number_format($available, 2, ',', '.') }} {{ $category->unit }}</option>@endforeach</select></label>
                    <label>Nama pengepul<input class="plain-input" type="text" name="buyer_name" value="{{ old('buyer_name') }}" maxlength="255" required></label>
                    <div class="sales-form-row">
                        <label>Berat terjual (kg)<input class="plain-input" type="number" name="weight_kg" value="{{ old('weight_kg') }}" min="0.01" step="0.01" required></label>
                        <label>Harga jual per kg (Rp)<input class="plain-input" type="number" name="price_per_kg" value="{{ old('price_per_kg') }}" min="0.01" step="0.01" required></label>
                        <label>Tanggal penjualan<input class="plain-input" type="date" name="sale_date" value="{{ old('sale_date', now()->toDateString()) }}" required></label>
                    </div>
                    <label>Catatan <span class="label-optional">(opsional)</span><textarea name="notes" maxlength="1000" rows="2">{{ old('notes') }}</textarea></label>
                    <button class="button button-green" type="submit">Simpan penjualan</button>
                </form>
            </section>
            <section class="content-card">
                <div class="card-heading"><div><h2>Riwayat penjualan</h2><p>Catatan transaksi dengan pengepul.</p></div></div>
                @if ($sales->isEmpty())
                    <div class="empty-state"><div>↗</div><strong>Belum ada penjualan tercatat</strong><p>Data penjualan yang disimpan akan muncul di sini.</p></div>
                @else
                    <div class="table-wrap"><table><thead><tr><th>TANGGAL</th><th>PENGEPUL</th><th>JENIS</th><th>BERAT</th><th>HARGA/KG</th><th>TOTAL</th><th>DICATAT OLEH</th></tr></thead><tbody>
                        @foreach ($sales as $sale)
                            <tr><td>{{ $sale->sale_date->format('d M Y') }}</td><td>{{ $sale->buyer_name }}</td><td>{{ $sale->category->name }}</td><td>{{ number_format((float) $sale->weight_kg, 2, ',', '.') }} kg</td><td>Rp {{ number_format((float) $sale->price_per_kg, 0, ',', '.') }}</td><td>Rp {{ number_format($sale->total_value, 0, ',', '.') }}</td><td>{{ $sale->recorder?->name ?? '—' }}</td></tr>
                        @endforeach
                    </tbody></table></div>
                    <div class="pagination-wrap">{{ $sales->links() }}</div>
                @endif
            </section>
        </div>
    </main>
</div>
@endsection
