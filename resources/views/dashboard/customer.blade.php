@extends('layouts.app')
@section('title', 'Dashboard nasabah')
@section('body')
<div class="app-shell customer-dashboard dashboard-large">
    <aside class="sidebar">
        <a class="brand" href="{{ route('dashboard') }}"><x-brand-mark /><span>Sampah<span class="brand-light">Kita</span></span></a>
        <div class="sidebar-label">MENU UTAMA</div>
        <a class="side-link active" href="{{ route('dashboard') }}"><span>▦</span> Ringkasan</a>
        <a class="side-link" href="{{ route('transactions.create') }}"><span>＋</span> Setor sampah</a>
        <a class="side-link" href="{{ route('balance.entries.index') }}"><span>◈</span> Riwayat saldo</a>
        <a class="side-link" href="{{ route('withdrawals.index') }}"><span>↗</span> Tarik saldo</a>
        <div class="sidebar-note"><span>♻</span><strong>Setiap langkahmu berarti.</strong><small>Terima kasih sudah ikut menjaga bumi.</small></div>
        <div class="sidebar-user"><div class="user-avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</div><div class="user-meta"><strong>{{ $user->name }}</strong><small>Nasabah</small></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-icon logout-button" type="submit"><span aria-hidden="true">⇥</span><span class="logout-label">Keluar</span></button></form></div>
    </aside>
    <main class="dashboard-main">
        <header class="dashboard-top"><div><span class="breadcrumb">Dashboard /</span> Ringkasan</div><div class="top-user"><span class="live-dot"></span> Akun nasabah <div class="user-avatar small-avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</div></div></header>
        <div class="dashboard-content">
            @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
            <div class="welcome-row"><div><span class="eyebrow">RINGKASAN AKUN</span><h1>Halo, {{ explode(' ', $user->name)[0] }} <span>✳</span></h1><p>Siap membuat dampak baik hari ini?</p></div><div class="action-group"><a class="button button-outline" href="{{ route('withdrawals.index') }}">↗ Tarik saldo</a><a class="button button-green" href="{{ route('transactions.create') }}">＋ Ajukan setoran</a></div></div>
            <section class="stats-grid">
                <article class="stat-card balance-card"><div class="stat-top"><span>Saldo tabungan</span><span class="stat-icon mint-icon">◈</span></div><strong>Rp {{ number_format((float) $user->balance, 0, ',', '.') }}</strong><small>Nilai dari setoran terverifikasi</small></article>
                <article class="stat-card"><div class="stat-top"><span>Total sampah tersetor</span><span class="stat-icon green-icon">♻</span></div><strong>{{ number_format((float) $totalWeight, 1, ',', '.') }} <em>kg</em></strong><small>Akumulasi setoran disetujui</small></article>
                <article class="stat-card"><div class="stat-top"><span>Menunggu verifikasi</span><span class="stat-icon amber-icon">◷</span></div><strong>{{ $pendingCount }} <em>pengajuan</em></strong><small>Admin akan segera meninjau</small></article>
            </section>
            <section class="content-card withdrawal-history">
                <div class="card-heading"><div><h2>Riwayat penarikan</h2><p>Penarikan diproses setelah ditinjau admin.</p></div><a class="text-link" href="{{ route('withdrawals.index') }}">Ajukan penarikan <span>→</span></a></div>
                @if ($withdrawals->isEmpty())
                    <div class="empty-state"><div>↗</div><strong>Belum ada riwayat penarikan</strong><p>Saldo dapat ditarik ke rekening bank setelah memenuhi minimum.</p></div>
                @else
                    <div class="table-wrap"><table><thead><tr><th>TANGGAL</th><th>TUJUAN</th><th>NOMINAL</th><th>BIAYA</th><th>STATUS</th></tr></thead><tbody>
                        @foreach ($withdrawals as $withdrawal)
                            <tr><td>{{ $withdrawal->created_at->format('d M Y') }}</td><td>{{ strtoupper($withdrawal->beneficiary_bank) }} · {{ $withdrawal->beneficiary_account }}</td><td>Rp {{ number_format($withdrawal->amount, 0, ',', '.') }}</td><td>Rp {{ number_format($withdrawal->fee, 0, ',', '.') }}</td><td><span class="status-badge status-{{ $withdrawal->status }}">{{ ['pending' => 'Menunggu admin', 'processing' => 'Mengirim', 'queued' => 'Antrean Xendit', 'processed' => 'Diproses bank', 'completed' => 'Selesai', 'failed' => 'Gagal · saldo kembali', 'rejected' => 'Ditolak · saldo kembali'][$withdrawal->status] ?? $withdrawal->status }}</span></td></tr>
                        @endforeach
                    </tbody></table></div>
                @endif
            </section>
            <section class="content-card">
                <div class="card-heading"><div><h2>Riwayat setoran</h2><p>Pantau status pengajuan sampahmu.</p></div><a class="text-link" href="{{ route('transactions.create') }}">Setor sampah <span>→</span></a></div>
                @if ($depositGroups->isEmpty())
                    <div class="empty-state"><div>♧</div><strong>Belum ada riwayat setoran</strong><p>Mulai dari setoran pertamamu hari ini.</p><a class="button button-outline" href="{{ route('transactions.create') }}">Buat pengajuan</a></div>
                @else
                    <div class="table-wrap"><table><thead><tr><th>JENIS SAMPAH</th><th>TANGGAL</th><th>TOTAL BERAT</th><th>TOTAL NILAI</th><th>STATUS / ALASAN</th><th>FOTO</th><th>BUKTI</th></tr></thead><tbody>
                        @foreach ($depositGroups as $depositItems)
                            @php($representative = $depositItems->first())
                            <tr>
                                <td><div class="deposit-summary-list">@foreach ($depositItems as $item)<span><span class="table-icon">♻</span><strong>{{ $item->category->name }}</strong><small class="table-sub">{{ number_format((float) $item->weight_kg, 1, ',', '.') }} kg</small></span>@endforeach</div></td>
                                <td>{{ $representative->created_at->format('d M Y') }}</td>
                                <td>{{ number_format($depositItems->sum(fn ($item) => (float) $item->weight_kg), 1, ',', '.') }} kg</td>
                                <td>Rp {{ number_format($depositItems->sum(fn ($item) => $item->total_value), 0, ',', '.') }}</td>
                                <td><div class="deposit-summary-list">@foreach ($depositItems as $item)<span><small><span class="status-badge status-{{ $item->status }}">{{ ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$item->status] }}</span></small>@if ($item->rejection_reason)<small class="table-sub rejection-reason-text">Alasan: {{ $item->rejection_reason }}</small>@endif</span>@endforeach</div></td>
                                <td><div class="deposit-summary-list">@forelse ($depositItems->filter(fn ($item) => $item->photo_path) as $item)<span><strong>{{ $item->category->name }}</strong><small><a class="button button-edit" href="{{ route('transactions.photo', $item) }}" target="_blank" rel="noopener">Lihat foto</a></small></span>@empty<span class="table-muted">—</span>@endforelse</div></td>
                                <td><a class="button button-edit" href="{{ route('transactions.receipt', $representative) }}">Lihat bukti</a></td>
                            </tr>
                        @endforeach
                    </tbody></table></div>
                @endif
            </section>
            <p class="dashboard-footnote">♻ Sampah terpilah hari ini, lingkungan lebih baik esok hari.</p>
        </div>
    </main>
</div>
@endsection
