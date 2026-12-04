@extends('layouts.app')
@section('title', 'Kelola nasabah')
@section('body')
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark">↻</span><span>Sampah<span class="brand-light">Kita</span></span></a>
        <div class="sidebar-label">MENU ADMIN</div>
        <a class="side-link" href="{{ route('dashboard') }}"><span>▦</span> Ringkasan</a>
        <a class="side-link active" href="{{ route('admin.customers.index') }}"><span>♙</span> Kelola nasabah @if ($pendingCount > 0)<span class="nav-count">{{ $pendingCount }}</span>@endif</a>
        <a class="side-link" href="{{ route('dashboard') }}#setoran"><span>⇄</span> Kelola setoran</a>
        <div class="sidebar-note"><span>♙</span><strong>Verifikasi nasabah</strong><small>Nasabah baru dapat login setelah akun disetujui admin.</small></div>
        <div class="sidebar-user"><div class="user-avatar admin-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div><div class="user-meta"><strong>{{ auth()->user()->name }}</strong><small>Admin</small></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-icon logout-button" type="submit"><span aria-hidden="true">⇥</span><span class="logout-label">Keluar</span></button></form></div>
    </aside>
    <main class="dashboard-main">
        <header class="dashboard-top"><div><a class="breadcrumb" href="{{ route('dashboard') }}">Admin /</a> Kelola nasabah</div><div class="top-user"><span class="live-dot"></span> Panel admin <div class="user-avatar small-avatar admin-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div></div></header>
        <div class="dashboard-content">
            @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
            <div class="welcome-row"><div><span class="eyebrow">MANAJEMEN AKUN</span><h1>Kelola nasabah</h1><p>Tinjau pendaftaran dan atur akses akun nasabah.</p></div><div class="action-group"><a class="button button-green" href="{{ route('admin.customers.create') }}">＋ Tambah nasabah</a><a class="button button-outline" href="{{ route('dashboard') }}">← Dashboard</a></div></div>
            @if ($errors->has('delete'))<div class="alert alert-error">{{ $errors->first('delete') }}</div>@endif
            <section class="stats-grid customer-stats">
                <article class="stat-card"><div class="stat-top"><span>Menunggu persetujuan</span><span class="stat-icon amber-icon">◷</span></div><strong>{{ number_format($pendingCount) }}</strong><small>Nasabah belum dapat login</small></article>
                <article class="stat-card"><div class="stat-top"><span>Total pendaftar</span><span class="stat-icon mint-icon">♙</span></div><strong>{{ number_format($customers->total()) }}</strong><small>Semua status pendaftaran</small></article>
            </section>
            <section class="content-card">
                <div class="card-heading"><div><h2>Daftar akun nasabah</h2><p>Pendaftar yang menunggu persetujuan ditampilkan lebih dahulu.</p></div><span class="count-pill">{{ $pendingCount }} menunggu</span></div>
                @if ($customers->isEmpty())
                    <div class="empty-state"><div>♙</div><strong>Belum ada akun nasabah</strong><p>Akun yang mendaftar akan muncul di halaman ini.</p></div>
                @else
                    <div class="table-wrap"><table><thead><tr><th>NAMA NASABAH</th><th>RT</th><th>EMAIL</th><th>NOMOR TELEPON</th><th>TANGGAL DAFTAR</th><th>STATUS</th><th>AKSI</th></tr></thead><tbody>
                        @foreach ($customers as $customer)
                            <tr>
                                <td><strong>{{ $customer->name }}</strong></td>
                                <td>{{ $customer->rt ?: 'Belum ditentukan' }}</td>
                                <td>{{ $customer->email }}</td>
                                <td>{{ $customer->phone ?: '—' }}</td>
                                <td>{{ $customer->created_at->format('d M Y') }}</td>
                                <td><span class="status-badge status-{{ $customer->account_status }}">{{ ['pending' => 'Menunggu', 'approved' => 'Aktif', 'rejected' => 'Ditolak'][$customer->account_status] ?? 'Tidak diketahui' }}</span></td>
                                <td>
                                    @if ($customer->account_status === \App\Models\User::ACCOUNT_PENDING)
                                        <div class="action-group">
                                            <form method="POST" action="{{ route('admin.customers.update', [$customer, 'approved']) }}">@csrf @method('PATCH')<button class="button button-approve" type="submit">Setujui</button></form>
                                            <form method="POST" action="{{ route('admin.customers.update', [$customer, 'rejected']) }}">@csrf @method('PATCH')<button class="button button-reject" type="submit">Tolak</button></form>
                                        </div>
                                    @endif
                                    <div class="action-group account-actions">
                                        <a class="button button-edit" href="{{ route('admin.customers.edit', $customer) }}">Ubah</a>
                                        <a class="button button-edit" href="{{ route('admin.balance-entries.customer', $customer) }}">Saldo</a>
                                        @if ($customer->waste_transactions_count === 0 && $customer->balance_withdrawals_count === 0)
                                            <form method="POST" action="{{ route('admin.customers.destroy', $customer) }}" onsubmit="return confirm('Hapus akun nasabah ini? Tindakan ini tidak dapat dibatalkan.')">@csrf @method('DELETE')<button class="button button-reject" type="submit">Hapus</button></form>
                                        @else
                                            <span class="table-muted" title="Akun dengan riwayat transaksi tidak dapat dihapus">Ada riwayat</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody></table></div>
                    <div class="pagination-wrap">{{ $customers->links() }}</div>
                @endif
            </section>
        </div>
    </main>
</div>
@endsection
