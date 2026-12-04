@extends('layouts.app')
@section('title', 'Riwayat saldo')
@section('body')
<div class="app-shell">
    @if ($isAdminView)
        @include('admin.customers.partials.sidebar')
    @else
        <aside class="sidebar">
            <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark">↻</span><span>Sampah<span class="brand-light">Kita</span></span></a>
            <div class="sidebar-label">MENU NASABAH</div>
            <a class="side-link" href="{{ route('dashboard') }}"><span>▦</span> Ringkasan</a>
            <a class="side-link" href="{{ route('transactions.create') }}"><span>＋</span> Setor sampah</a>
            <a class="side-link active" href="{{ route('balance.entries.index') }}"><span>◈</span> Riwayat saldo</a>
            <a class="side-link" href="{{ route('withdrawals.index') }}"><span>↗</span> Tarik saldo</a>
            <div class="sidebar-user"><div class="user-avatar">{{ strtoupper(substr($customer->name, 0, 1)) }}</div><div class="user-meta"><strong>{{ $customer->name }}</strong><small>Nasabah</small></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-icon logout-button" type="submit"><span aria-hidden="true">⇥</span><span class="logout-label">Keluar</span></button></form></div>
        </aside>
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
                    <div class="table-wrap"><table><thead><tr><th>TANGGAL</th><th>JENIS</th><th>KETERANGAN</th><th>PERUBAHAN</th><th>SALDO SETELAHNYA</th><th>PEMROSES</th></tr></thead><tbody>
                        @foreach ($entries as $entry)
                            <tr>
                                <td>{{ $entry->created_at->format('d M Y H:i') }}</td>
                                <td><span class="status-badge status-{{ $entry->entry_type }}">{{ ['deposit' => 'Setoran', 'withdrawal' => 'Penahanan penarikan', 'refund' => 'Pengembalian'][$entry->entry_type] ?? $entry->entry_type }}</span></td>
                                <td>{{ $entry->description }}</td>
                                <td><strong>{{ $entry->entry_type === 'deposit' || $entry->entry_type === 'refund' ? '+' : '−' }} Rp {{ number_format((float) $entry->amount, 0, ',', '.') }}</strong></td>
                                <td>Rp {{ number_format((float) $entry->balance_after, 0, ',', '.') }}</td>
                                <td>{{ $entry->actor?->name ?? 'Sistem' }}</td>
                            </tr>
                        @endforeach
                    </tbody></table></div>
                    <div class="pagination-wrap">{{ $entries->links() }}</div>
                @endif
            </section>
            <p class="form-help">Riwayat ini mulai mencatat perubahan saldo sejak fitur buku besar diaktifkan.</p>
        </div>
    </main>
</div>
@endsection
