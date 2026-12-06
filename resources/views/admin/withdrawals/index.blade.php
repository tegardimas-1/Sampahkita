@extends('layouts.app')
@section('title', 'Kelola penarikan')
@section('body')
<div class="app-shell dashboard-large">
    @include('admin.customers.partials.sidebar')
    <main class="dashboard-main">
        <header class="dashboard-top"><div><a class="breadcrumb" href="{{ route('dashboard') }}">Admin /</a> Kelola penarikan</div><div class="top-user">Panel admin <div class="user-avatar small-avatar admin-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div></div></header>
        <div class="dashboard-content">
            @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
            @if ($errors->has('payout'))<div class="alert alert-error">{{ $errors->first('payout') }}</div>@endif
            <div class="welcome-row"><div><span class="eyebrow">XENDIT PAYOUT</span><h1>Kelola penarikan</h1><p>Tinjau permintaan, lalu kirim ke Xendit setelah disetujui.</p></div><a class="button button-outline" href="{{ route('dashboard') }}">← Dashboard</a></div>
            <section class="stats-grid customer-stats"><article class="stat-card"><div class="stat-top"><span>Menunggu persetujuan</span><span class="stat-icon amber-icon">◷</span></div><strong>{{ number_format($pendingCount) }}</strong><small>Saldo sudah ditahan dari nasabah</small></article></section>
            <div class="approval-notice"><strong>Periksa status akhir di dashboard Xendit</strong><span>Payout dapat menunggu proses bank. Perbarui status di bawah hanya setelah mengonfirmasi status sebenarnya pada Xendit.</span></div>
            <section class="content-card">
                <div class="card-heading"><div><h2>Daftar permintaan penarikan</h2><p>Permintaan baru ditampilkan paling atas.</p></div><span class="count-pill">{{ $pendingCount }} menunggu</span></div>
                @if ($withdrawals->isEmpty())
                    <div class="empty-state"><div>↗</div><strong>Belum ada permintaan penarikan</strong><p>Permintaan nasabah akan tampil di halaman ini.</p></div>
                @else
                    <div class="table-wrap"><table><thead><tr><th>NASABAH</th><th>REKENING PENERIMA</th><th>NOMINAL + BIAYA</th><th>STATUS</th><th>REFERENSI XENDIT</th><th>AKSI</th></tr></thead><tbody>
                        @foreach ($withdrawals as $withdrawal)
                            <tr>
                                <td><strong>{{ $withdrawal->user->name }}</strong><small class="table-sub">{{ $withdrawal->user->email }}</small></td>
                                <td><strong>{{ $withdrawal->beneficiary_name }}</strong><small class="table-sub">{{ strtoupper($withdrawal->beneficiary_bank) }} · {{ $withdrawal->beneficiary_account }}</small></td>
                                <td><strong>Rp {{ number_format($withdrawal->amount, 0, ',', '.') }}</strong><small class="table-sub">Biaya: Rp {{ number_format($withdrawal->fee, 0, ',', '.') }}</small></td>
                                <td><span class="status-badge status-{{ $withdrawal->status }}">{{ ['pending' => 'Menunggu', 'processing' => 'Mengirim', 'queued' => 'Antrean Xendit', 'processed' => 'Diproses bank', 'completed' => 'Selesai', 'failed' => 'Gagal', 'rejected' => 'Ditolak'][$withdrawal->status] ?? $withdrawal->status }}</span>@if ($withdrawal->failure_reason)<small class="table-sub">{{ $withdrawal->failure_reason }}</small>@endif</td>
                                <td>{{ $withdrawal->payout_reference ?? '—' }}</td>
                                <td>
                                    @if (in_array($withdrawal->status, ['pending', 'processing'], true))
                                        <div class="action-group">
                                            <form method="POST" action="{{ route('admin.withdrawals.approve', $withdrawal) }}">@csrf @method('PATCH')<button class="button button-approve" type="submit">{{ $withdrawal->status === 'processing' ? 'Coba ulang aman' : 'Setujui & kirim' }}</button></form>
                                            @if ($withdrawal->status === 'pending')
                                                <form method="POST" action="{{ route('admin.withdrawals.reject', $withdrawal) }}" onsubmit="return confirm('Tolak permintaan dan kembalikan saldo nasabah?')">@csrf @method('PATCH')<button class="button button-reject" type="submit">Tolak</button></form>
                                            @endif
                                        </div>
                                    @elseif (in_array($withdrawal->status, ['queued', 'processed'], true))
                                        <div class="action-group reconcile-actions">
                                            @if ($withdrawal->status === 'queued')
                                                <form method="POST" action="{{ route('admin.withdrawals.reconcile', [$withdrawal, 'processed']) }}">@csrf @method('PATCH')<button class="button button-edit" type="submit">Tandai diproses</button></form>
                                            @endif
                                            <form method="POST" action="{{ route('admin.withdrawals.reconcile', [$withdrawal, 'completed']) }}" onsubmit="return confirm('Pastikan dana telah diterima nasabah di dashboard Xendit sebelum menandai selesai.')">@csrf @method('PATCH')<button class="button button-approve" type="submit">Tandai selesai</button></form>
                                            <form method="POST" action="{{ route('admin.withdrawals.reconcile', [$withdrawal, 'failed']) }}" onsubmit="return confirm('Pastikan payout benar-benar gagal di Xendit. Saldo nasabah akan dikembalikan.')">@csrf @method('PATCH')<button class="button button-reject" type="submit">Tandai gagal</button></form>
                                        </div>
                                    @else
                                        <span class="table-muted">Tidak ada aksi</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody></table></div>
                    <div class="pagination-wrap">{{ $withdrawals->links() }}</div>
                @endif
            </section>
        </div>
    </main>
</div>
@endsection
