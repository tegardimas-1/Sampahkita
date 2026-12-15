@extends('layouts.app')
@section('title', 'Riwayat saldo')
@section('body')
<div class="app-shell dashboard-large">
    @if ($isAdminView)
        @include('admin.customers.partials.sidebar')
    @else
        @include('partials.customer-sidebar')
    @endif
    <main class="dashboard-main">
        <header class="dashboard-top"><div><a class="breadcrumb" href="{{ route('dashboard') }}">{{ $isAdminView ? 'Admin' : 'Dashboard' }} /</a> Riwayat saldo</div><div class="top-user">{{ $customer->name }}</div></header>
        <div class="dashboard-content">
            <div class="welcome-row"><div><span class="eyebrow">BUKU BESAR SALDO</span><h1>Riwayat saldo</h1><p>{{ $isAdminView ? 'Catatan saldo nasabah '.$customer->name : 'Catatan seluruh saldo masuk dan keluar akun Anda.' }}</p></div><a class="button button-outline" href="{{ $isAdminView ? route('admin.customers.index') : route('dashboard') }}">← Kembali</a></div>
            <section class="content-card">
                <div class="card-heading"><div><h2>Perubahan saldo</h2><p>Saldo akhir pada setiap catatan membantu penelusuran transaksi.</p></div></div>
                @if ($entries->isEmpty())
                    <div class="empty-state"><div>◈</div><strong>Belum ada riwayat saldo</strong><p>Perubahan saldo selanjutnya akan tercatat di sini.</p></div>
                @else
                    <div class="table-wrap"><table><thead><tr><th>TANGGAL</th><th>JENIS</th><th>KETERANGAN</th><th>PERUBAHAN</th><th>SALDO SETELAHNYA</th><th>PEMROSES</th><th>DETAIL</th></tr></thead><tbody>
                        @foreach ($entries as $entry)
                            <tr>
                                <td>{{ $entry->created_at->format('d M Y H:i') }}</td>
                                <td><span class="status-badge status-{{ $entry->entry_type }}">{{ ['deposit' => 'Setoran', 'withdrawal' => 'Penahanan penarikan', 'refund' => 'Pengembalian'][$entry->entry_type] ?? $entry->entry_type }}</span></td>
                                <td>{{ $entry->description }}</td>
                                <td><strong>{{ $entry->entry_type === 'deposit' || $entry->entry_type === 'refund' ? '+' : '−' }} Rp {{ number_format((float) $entry->amount, 0, ',', '.') }}</strong></td>
                                <td>Rp {{ number_format((float) $entry->balance_after, 0, ',', '.') }}</td>
                                <td>{{ $entry->actor?->name ?? 'Sistem' }}</td>
                                <td>@if ($entry->reference_type === 'WasteTransaction' && $entry->reference_id)<a class="text-link" href="{{ route('transactions.receipt', $entry->reference_id) }}">Bukti setoran →</a>@else — @endif</td>
                            </tr>
                        @endforeach
                    </tbody></table></div>
                    @include('partials.pagination', ['paginator' => $entries])
                @endif
            </section>
            <p class="form-help">Riwayat ini mulai mencatat perubahan saldo sejak fitur buku besar diaktifkan.</p>
        </div>
    </main>
</div>
@endsection
