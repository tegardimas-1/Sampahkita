@extends('layouts.app')
@section('title', 'Laporan setoran')
@section('body')
<div class="app-shell dashboard-large">
    @include('admin.customers.partials.sidebar')
    <main class="dashboard-main">
        <header class="dashboard-top"><div><a class="breadcrumb" href="{{ route('dashboard') }}">Admin /</a> Laporan setoran</div><div class="top-user">Panel admin</div></header>
        <div class="dashboard-content">
            <div class="welcome-row"><div><span class="eyebrow">LAPORAN OPERASIONAL</span><h1>Laporan setoran</h1><p>Rekap setoran yang telah disetujui berdasarkan periode, RT, dan jenis sampah.</p></div><a class="button button-outline" href="{{ route('dashboard') }}">← Dashboard</a></div>
            <section class="content-card report-filter-card">
                <form method="GET" action="{{ route('admin.deposit-reports.index') }}" class="report-filters">
                    <label>Dari tanggal<input class="plain-input" type="date" name="start_date" value="{{ $filters['start_date'] }}"></label>
                    <label>Sampai tanggal<input class="plain-input" type="date" name="end_date" value="{{ $filters['end_date'] }}"></label>
                    <label>RT<select name="rt"><option value="">Semua RT</option>@foreach ($rts as $rt)<option value="{{ $rt }}" @selected($filters['rt'] === $rt)>{{ $rt }}</option>@endforeach</select></label>
                    <label>Jenis sampah<select name="waste_category_id"><option value="">Semua jenis</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected($filters['waste_category_id'] === $category->id)>{{ $category->name }}</option>@endforeach</select></label>
                    <button class="button button-green" type="submit">Terapkan filter</button>
                    <a class="button button-outline" href="{{ route('admin.deposit-reports.export', request()->query()) }}">Unduh CSV</a>
                </form>
            </section>
            <section class="stats-grid reconciliation-stats" aria-label="Ringkasan rekonsiliasi">
                <article class="stat-card"><div class="stat-top"><span>Setoran terverifikasi</span><span class="stat-icon mint-icon">♻</span></div><strong>Rp {{ number_format($depositValue, 0, ',', '.') }}</strong><small>{{ number_format($depositWeight, 2, ',', '.') }} kg · mengikuti filter</small></article>
                <article class="stat-card"><div class="stat-top"><span>Penjualan pengepul</span><span class="stat-icon green-icon">↗</span></div><strong>Rp {{ number_format($salesValue, 0, ',', '.') }}</strong><small>Dalam periode · filter jenis sampah</small></article>
                <article class="stat-card"><div class="stat-top"><span>Penarikan selesai</span><span class="stat-icon amber-icon">⇥</span></div><strong>Rp {{ number_format($settledWithdrawals, 0, ',', '.') }}</strong><small>Penarikan berstatus selesai</small></article>
                <article class="stat-card"><div class="stat-top"><span>Saldo tersimpan</span><span class="stat-icon blue-icon">◈</span></div><strong>Rp {{ number_format($customerSavings, 0, ',', '.') }}</strong><small>Total saldo nasabah saat ini</small></article>
            </section>
            <section class="content-card reconciliation-card">
                <div class="card-heading"><div><h2>Pencocokan setoran dengan buku besar</h2><p>Nilai setoran final dibandingkan kredit setoran yang tercatat pada periode dan filter aktif.</p></div><span class="status-badge {{ abs($depositDifference) < 0.01 ? 'status-approved' : 'status-pending' }}">{{ abs($depositDifference) < 0.01 ? 'Cocok' : 'Perlu ditinjau' }}</span></div>
                <div class="reconciliation-values"><div><small>Nilai setoran final</small><strong>Rp {{ number_format($depositValue, 0, ',', '.') }}</strong></div><span aria-hidden="true">−</span><div><small>Kredit di buku besar</small><strong>Rp {{ number_format($ledgerDepositCredits, 0, ',', '.') }}</strong></div><span aria-hidden="true">=</span><div class="reconciliation-difference"><small>Selisih kredit − setoran</small><strong>Rp {{ number_format($depositDifference, 0, ',', '.') }}</strong></div></div>
            </section>
            <section class="content-card stock-reconciliation-card">
                <div class="card-heading"><div><h2>Stok siap dijual</h2><p>Akumulasi setoran yang sudah ditimbang dikurangi penjualan sepanjang waktu.</p></div></div>
                <div class="table-wrap"><table><thead><tr><th>JENIS SAMPAH</th><th>SETORAN DITIMBANG</th><th>TERJUAL</th><th>STOK TERSEDIA</th></tr></thead><tbody>
                    @foreach ($stock as $category)
                        @php($availableWeight = max(0, (float) ($category->approved_weight ?? 0) - (float) ($category->sold_weight ?? 0)))
                        <tr><td><strong>{{ $category->name }}</strong></td><td>{{ number_format((float) ($category->approved_weight ?? 0), 2, ',', '.') }} {{ $category->unit }}</td><td>{{ number_format((float) ($category->sold_weight ?? 0), 2, ',', '.') }} {{ $category->unit }}</td><td><strong>{{ number_format($availableWeight, 2, ',', '.') }} {{ $category->unit }}</strong></td></tr>
                    @endforeach
                </tbody></table></div>
            </section>
            <section class="content-card">
                <div class="card-heading"><div><h2>Ringkasan setoran</h2><p>{{ $filters['start_date'] }} — {{ $filters['end_date'] }}</p></div></div>
                @if ($rows->isEmpty())
                    <div class="empty-state"><div>▤</div><strong>Tidak ada setoran pada filter ini</strong><p>Coba ubah periode, RT, atau jenis sampah.</p></div>
                @else
                    <div class="table-wrap"><table><thead><tr><th>RT</th><th>JENIS SAMPAH</th><th>TOTAL BERAT</th><th>JUMLAH SETORAN</th><th>NILAI SETORAN</th></tr></thead><tbody>
                        @foreach ($rows as $row)
                            <tr><td>{{ $row->rt ?: 'Belum ditentukan' }}</td><td>{{ $row->category_name }}</td><td>{{ number_format((float) $row->total_weight, 2, ',', '.') }} {{ $row->unit }}</td><td>{{ number_format((int) $row->transaction_count) }}</td><td>Rp {{ number_format((float) $row->total_value, 0, ',', '.') }}</td></tr>
                        @endforeach
                    </tbody></table></div>
                @endif
            </section>
            <section class="content-card">
                <div class="card-heading"><div><h2>Penjualan pengepul</h2><p>Rekap penjualan pada {{ $filters['start_date'] }} — {{ $filters['end_date'] }}. Filter RT hanya berlaku untuk laporan setoran dan pencocokan buku besar.</p></div></div>
                @if ($sales->isEmpty())
                    <div class="empty-state"><div>↗</div><strong>Belum ada penjualan pada periode ini</strong><p>Penjualan yang dicatat admin akan muncul di bagian ini.</p></div>
                @else
                    <div class="table-wrap"><table><thead><tr><th>JENIS SAMPAH</th><th>BERAT TERJUAL</th><th>JUMLAH TRANSAKSI</th><th>NILAI PENJUALAN</th></tr></thead><tbody>
                        @foreach ($sales as $sale)
                            <tr><td><strong>{{ $sale->category_name }}</strong></td><td>{{ number_format((float) $sale->total_weight, 2, ',', '.') }} {{ $sale->unit }}</td><td>{{ number_format((int) $sale->sale_count) }}</td><td>Rp {{ number_format((float) $sale->total_value, 0, ',', '.') }}</td></tr>
                        @endforeach
                    </tbody></table></div>
                @endif
            </section>
        </div>
    </main>
</div>
@endsection
