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
        </div>
    </main>
</div>
@endsection
