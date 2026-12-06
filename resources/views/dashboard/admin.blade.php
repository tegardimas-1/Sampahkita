@extends('layouts.app')

@section('title', 'Dashboard admin')

@section('body')
<div class="app-shell admin-dashboard dashboard-large">
    <aside class="sidebar">
        <a class="brand" href="{{ route('dashboard') }}">
            <x-brand-mark />
            <span>Sampah<span class="brand-light">Kita</span></span>
        </a>

        <div class="sidebar-label">MENU ADMIN</div>

        <a class="side-link active" href="{{ route('dashboard') }}">
            <span>▦</span> Ringkasan
        </a>

        <a class="side-link" href="{{ route('admin.customers.index') }}">
            <span>♙</span> Kelola nasabah
            @if ($pendingUserCount > 0)
                <span class="nav-count">{{ $pendingUserCount }}</span>
            @endif
        </a>

        <a class="side-link" href="#setoran">
            <span>⇄</span> Kelola setoran
        </a>

        <a class="side-link" href="{{ route('admin.deposit-reports.index') }}">
            <span>▤</span> Laporan setoran
        </a>

        <a class="side-link" href="{{ route('admin.withdrawals.index') }}">
            <span>↗</span> Kelola penarikan
            @if ($pendingWithdrawalCount > 0)
                <span class="nav-count">{{ $pendingWithdrawalCount }}</span>
            @endif
        </a>

        <div class="sidebar-note">
            <span>⌂</span>
            <strong>Panel pengelola</strong>
            <small>Periksa setoran dan permintaan nasabah.</small>
        </div>

        <div class="sidebar-user">
            <div class="user-avatar admin-avatar">
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            </div>

            <div class="user-meta">
                <strong>{{ auth()->user()->name }}</strong>
                <small>Admin</small>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="logout-icon logout-button" type="submit">
                    <span aria-hidden="true">⇥</span>
                    <span class="logout-label">Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <main class="dashboard-main">
        <header class="dashboard-top">
            <div>
                <span class="breadcrumb">Admin /</span> Ringkasan
            </div>

            <div class="top-user">
                <span class="live-dot"></span>
                Panel admin
                <div class="user-avatar small-avatar admin-avatar">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
            </div>
        </header>

        <div class="dashboard-content">
            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            <div class="welcome-row">
                <div>
                    <span class="eyebrow">PANEL PENGELOLA</span>
                    <h1>Ringkasan aktivitas</h1>
                    <p>Pantau setoran, saldo, dan permintaan nasabah dari sini.</p>
                </div>

                <a class="button button-green" href="#setoran">
                    Tinjau setoran <span>→</span>
                </a>
            </div>

            @if ($pendingUserCount > 0)
                <a class="approval-banner" href="{{ route('admin.customers.index') }}">
                    <span class="approval-banner-icon">♙</span>
                    <span>
                        <strong>{{ $pendingUserCount }} pendaftaran nasabah menunggu persetujuan</strong>
                        <small>Periksa pendaftaran sebelum mengaktifkan akun nasabah.</small>
                    </span>
                    <span class="approval-banner-link">Kelola →</span>
                </a>
            @endif

            @if ($pendingWithdrawalCount > 0)
                <a class="approval-banner" href="{{ route('admin.withdrawals.index') }}">
                    <span class="approval-banner-icon">↗</span>
                    <span>
                        <strong>{{ $pendingWithdrawalCount }} penarikan menunggu persetujuan</strong>
                        <small>Periksa detail penarikan sebelum menyetujuinya.</small>
                    </span>
                    <span class="approval-banner-link">Kelola →</span>
                </a>
            @endif

            <section class="stats-grid">
                <article class="stat-card">
                    <div class="stat-top">
                        <span>Total nasabah</span>
                        <span class="stat-icon mint-icon">♙</span>
                    </div>
                    <strong>{{ number_format($memberCount) }}</strong>
                    <small>
                        {{ $pendingUserCount }} menunggu persetujuan ·
                        <a class="text-link" href="{{ route('admin.customers.index') }}">Kelola nasabah →</a>
                    </small>
                </article>

                <article class="stat-card">
                    <div class="stat-top">
                        <span>Setoran menunggu</span>
                        <span class="stat-icon amber-icon">◷</span>
                    </div>
                    <strong>{{ number_format($pendingCount) }}</strong>
                    <small>Perlu diperiksa</small>
                </article>

                <article class="stat-card">
                    <div class="stat-top">
                        <span>Sampah terkumpul</span>
                        <span class="stat-icon green-icon">♻</span>
                    </div>
                    <strong>
                        {{ number_format((float) $totalWeight, 1, ',', '.') }}
                        <em>kg</em>
                    </strong>
                    <small>Total setoran yang sudah disetujui</small>
                </article>

                <article class="stat-card">
                    <div class="stat-top">
                        <span>Total saldo nasabah</span>
                        <span class="stat-icon blue-icon">◈</span>
                    </div>
                    <strong>Rp {{ number_format((float) $totalSavings, 0, ',', '.') }}</strong>
                    <small>Saldo seluruh nasabah</small>
                </article>
            </section>

            <section class="content-card dashboard-chart-card">
                <div class="card-heading">
                    <div>
                        <h2>Berat setoran per bulan</h2>
                        <p>Total berat setoran yang disetujui selama enam bulan terakhir.</p>
                    </div>
                    <span class="chart-unit">Kilogram</span>
                </div>

                @php($maxMonthlyWeight = max(0, ...$monthlyDepositChart->pluck('weight')->all()))

                <div class="monthly-chart" role="list" aria-label="Berat setoran disetujui selama enam bulan terakhir">
                    @foreach ($monthlyDepositChart as $month)
                        @php($barHeight = $maxMonthlyWeight > 0 ? ($month['weight'] / $maxMonthlyWeight) * 100 : 0)

                        <div
                            class="monthly-chart-column"
                            role="listitem"
                            title="{{ $month['label'] }}: {{ number_format($month['weight'], 2, ',', '.') }} kg"
                        >
                            <span class="monthly-chart-value">
                                {{ number_format($month['weight'], 2, ',', '.') }}
                            </span>

                            <div class="monthly-chart-track">
                                <span class="monthly-chart-bar" style="height: {{ $barHeight }}%"></span>
                            </div>

                            <span class="monthly-chart-label">{{ $month['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="content-card withdrawal-history">
                <div class="card-heading">
                    <div>
                        <h2>Berat per jenis sampah</h2>
                        <p>Dihitung dari setoran yang sudah disetujui.</p>
                    </div>
                </div>

                @if ($wasteTotals->isEmpty())
                    <div class="empty-state">
                        <div>♻</div>
                        <strong>Belum ada data setoran</strong>
                        <p>Ringkasan berat akan muncul setelah setoran disetujui.</p>
                    </div>
                @else
                    <section class="stats-grid customer-stats dashboard-summary-grid waste-category-grid">
                        @foreach ($wasteTotals as $wasteTotal)
                            <article class="stat-card">
                                <div class="stat-top">
                                    <span>{{ $wasteTotal->name }}</span>
                                    <span class="stat-icon green-icon">♻</span>
                                </div>

                                <strong>
                                    {{ number_format((float) ($wasteTotal->approved_weight ?? 0), 2, ',', '.') }}
                                    <em>{{ $wasteTotal->unit }}</em>
                                </strong>

                                <small>Total setoran yang disetujui</small>
                            </article>
                        @endforeach
                    </section>
                @endif
            </section>

            <section class="content-card withdrawal-history">
                <div class="card-heading">
                    <div>
                        <h2>Saldo per RT</h2>
                        <p>Saldo nasabah berdasarkan RT tempat tinggal.</p>
                    </div>
                </div>

                <section class="stats-grid customer-stats dashboard-summary-grid rt-balance-grid">
                    @foreach ($rts as $rt)
                        @php($rtSummary = $rtSavings->get($rt))

                        <article class="stat-card">
                            <div class="stat-top">
                                <span>{{ $rt }}</span>
                                <span class="stat-icon blue-icon">◈</span>
                            </div>

                            <strong>
                                Rp {{ number_format((float) ($rtSummary?->total_balance ?? 0), 0, ',', '.') }}
                            </strong>

                            <small>
                                {{ number_format((int) ($rtSummary?->member_count ?? 0)) }} nasabah
                            </small>
                        </article>
                    @endforeach

                    @php($unassignedSummary = $rtSavings->get('Belum ditentukan'))

                    @if ($unassignedSummary)
                        <article class="stat-card">
                            <div class="stat-top">
                                <span>RT belum ditentukan</span>
                                <span class="stat-icon amber-icon">◷</span>
                            </div>

                            <strong>
                                Rp {{ number_format((float) $unassignedSummary->total_balance, 0, ',', '.') }}
                            </strong>

                            <small>
                                {{ number_format((int) $unassignedSummary->member_count) }} nasabah ·
                                <a class="text-link" href="{{ route('admin.customers.index') }}">Lengkapi data →</a>
                            </small>
                        </article>
                    @endif
                </section>
            </section>

            <section class="content-card withdrawal-history">
                <div class="card-heading">
                    <div>
                        <h2>Permintaan penarikan terbaru</h2>
                        <p>Berikut permintaan terbaru dari nasabah.</p>
                    </div>

                    <a class="text-link" href="{{ route('admin.withdrawals.index') }}">
                        Kelola penarikan <span>→</span>
                    </a>
                </div>

                @if ($withdrawals->isEmpty())
                    <div class="empty-state">
                        <div>↗</div>
                        <strong>Belum ada permintaan penarikan</strong>
                        <p>Permintaan penarikan akan muncul di sini.</p>
                    </div>
                @else
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>NASABAH</th>
                                    <th>TUJUAN</th>
                                    <th>NOMINAL</th>
                                    <th>STATUS</th>
                                    <th>AKSI</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($withdrawals as $withdrawal)
                                    <tr>
                                        <td>
                                            <strong>{{ $withdrawal->user->name }}</strong>
                                            <small class="table-sub">{{ $withdrawal->user->email }}</small>
                                        </td>

                                        <td>
                                            {{ strtoupper($withdrawal->beneficiary_bank) }}
                                            · {{ $withdrawal->beneficiary_account }}
                                        </td>

                                        <td>
                                            Rp {{ number_format($withdrawal->amount, 0, ',', '.') }}
                                            <small class="table-sub">
                                                Biaya Rp {{ number_format($withdrawal->fee, 0, ',', '.') }}
                                            </small>
                                        </td>

                                        <td>
                                            <span class="status-badge status-{{ $withdrawal->status }}">
                                                {{ [
                                                    'pending' => 'Menunggu',
                                                    'processing' => 'Mengirim',
                                                    'queued' => 'Antrean Xendit',
                                                    'processed' => 'Diproses',
                                                    'completed' => 'Selesai',
                                                    'failed' => 'Gagal',
                                                    'rejected' => 'Ditolak',
                                                ][$withdrawal->status] ?? $withdrawal->status }}
                                            </span>
                                        </td>

                                        <td>
                                            <a class="button button-edit" href="{{ route('admin.withdrawals.index') }}">
                                                Detail
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="content-card" id="setoran">
                <div class="card-heading">
                    <div>
                        <h2>Semua setoran</h2>
                        <p>Periksa setoran yang masuk dari nasabah.</p>
                    </div>
                    <span class="count-pill">{{ $pendingCount }} menunggu</span>
                </div>

                @if ($transactions->isEmpty())
                    <div class="empty-state">
                        <div>♧</div>
                        <strong>Belum ada setoran</strong>
                        <p>Setoran dari nasabah akan muncul di sini.</p>
                    </div>
                @else
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>NASABAH</th>
                                    <th>JENIS SAMPAH</th>
                                    <th>FOTO</th>
                                    <th>TANGGAL</th>
                                    <th>BERAT</th>
                                    <th>NILAI</th>
                                    <th>STATUS / AKSI</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($transactions as $transaction)
                                    <tr>
                                        <td>
                                            <strong>{{ $transaction->user->name }}</strong>
                                            <small class="table-sub">{{ $transaction->user->email }}</small>
                                        </td>

                                        <td>{{ $transaction->category->name }}</td>

                                        <td>
                                            @if ($transaction->photo_path)
                                                <a
                                                    class="button button-edit"
                                                    href="{{ route('transactions.photo', $transaction) }}"
                                                    target="_blank"
                                                    rel="noopener"
                                                >
                                                    Lihat foto
                                                </a>
                                            @else
                                                <span class="table-muted">Tidak ada</span>
                                            @endif
                                        </td>

                                        <td>{{ $transaction->created_at->format('d M Y') }}</td>
                                        <td>{{ number_format((float) $transaction->weight_kg, 1, ',', '.') }} kg</td>
                                        <td>Rp {{ number_format($transaction->total_value, 0, ',', '.') }}</td>

                                        <td>
                                            @if ($transaction->status === 'pending')
                                                <div class="action-group">
                                                    <form
                                                        method="POST"
                                                        action="{{ route('admin.transactions.update', [$transaction, 'approved']) }}"
                                                    >
                                                        @csrf
                                                        @method('PATCH')
                                                        <button class="button button-approve" type="submit">Setujui</button>
                                                    </form>

                                                    <form
                                                        method="POST"
                                                        action="{{ route('admin.transactions.update', [$transaction, 'rejected']) }}"
                                                        class="rejection-form"
                                                    >
                                                        @csrf
                                                        @method('PATCH')

                                                        <label for="rejection_reason_{{ $transaction->id }}">
                                                            Alasan penolakan
                                                        </label>

                                                        <textarea
                                                            id="rejection_reason_{{ $transaction->id }}"
                                                            name="rejection_reason_{{ $transaction->id }}"
                                                            rows="2"
                                                            maxlength="1000"
                                                            required
                                                        >{{ old('rejection_reason_'.$transaction->id) }}</textarea>

                                                        @error('rejection_reason_'.$transaction->id)
                                                            <small class="field-error">{{ $message }}</small>
                                                        @enderror

                                                        <button class="button button-reject" type="submit">
                                                            Tolak setoran
                                                        </button>
                                                    </form>
                                                </div>
                                            @else
                                                <span class="status-badge status-{{ $transaction->status }}">
                                                    {{ [
                                                        'pending' => 'Menunggu',
                                                        'approved' => 'Disetujui',
                                                        'rejected' => 'Ditolak',
                                                    ][$transaction->status] }}
                                                </span>
                                            @endif

                                            <a class="button button-edit" href="{{ route('transactions.receipt', $transaction) }}">
                                                Bukti
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    </main>
</div>
@endsection