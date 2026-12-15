@extends('layouts.app')

@section('title', 'Dashboard admin')

@section('body')
<div class="app-shell admin-dashboard dashboard-large">
    @include('admin.customers.partials.sidebar')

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
                <article class="stat-card admin-stat-members">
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

                <article class="stat-card admin-stat-pending">
                    <div class="stat-top">
                        <span>Setoran perlu diproses</span>
                        <span class="stat-icon amber-icon">◷</span>
                    </div>
                    <strong>{{ number_format($pendingCount) }}</strong>
                    <small>{{ number_format($pendingReviewCount) }} tinjauan · {{ number_format($awaitingDropoffCount) }} menunggu penimbangan</small>
                </article>

                <article class="stat-card admin-stat-weight">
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

                <article class="stat-card admin-stat-balance">
                    <div class="stat-top">
                        <span>Total saldo nasabah</span>
                        <span class="stat-icon blue-icon">◈</span>
                    </div>
                    <strong>Rp {{ number_format((float) $totalSavings, 0, ',', '.') }}</strong>
                    <small>Saldo seluruh nasabah</small>
                </article>
            </section>

            <section class="admin-queue-overview" aria-labelledby="admin-queue-title">
                <div class="admin-queue-heading">
                    <div><span class="eyebrow">ANTREAN HARI INI</span><h2 id="admin-queue-title">Pekerjaan setoran</h2><p>Pilih tahap untuk langsung membuka antrean yang perlu ditangani.</p></div>
                    <a class="button button-green" href="{{ route('dashboard', ['status' => 'active']) }}#setoran">Buka antrean <span aria-hidden="true">→</span></a>
                </div>
                <div class="admin-queue-stages">
                    <a class="admin-queue-stage stage-review" href="{{ route('dashboard', ['status' => 'pending']) }}#setoran"><span class="queue-stage-number">{{ number_format($pendingReviewCount) }}</span><span><strong>Perlu ditinjau</strong><small>Menunggu keputusan admin</small></span><span class="queue-stage-arrow" aria-hidden="true">↗</span></a>
                    <a class="admin-queue-stage stage-weigh" href="{{ route('dashboard', ['status' => 'awaiting_dropoff']) }}#setoran"><span class="queue-stage-number">{{ number_format($awaitingDropoffCount) }}</span><span><strong>Siap ditimbang</strong><small>Nasabah membawa sampah ke lokasi</small></span><span class="queue-stage-arrow" aria-hidden="true">↗</span></a>
                </div>
            </section>

            <div class="admin-insights-grid">
            <section class="content-card dashboard-chart-card">
                <div class="card-heading">
                    <div>
                        <h2>Grafik berat setoran per bulan</h2>
                        <p>Total berat setoran yang disetujui selama enam bulan terakhir.</p>
                    </div>
                    <span class="chart-unit">Kilogram</span>
                </div>

                @php($maxMonthlyWeight = max(0, ...$monthlyDepositChart->pluck('weight')->all()))

                <div class="monthly-chart" role="list" aria-label="Berat setoran disetujui selama enam bulan terakhir">
                    @foreach ($monthlyDepositChart as $month)
                        @php($barHeight = $maxMonthlyWeight > 0 ? ($month['weight'] / $maxMonthlyWeight) * 100 : 0)

                        <div
                            @class(['monthly-chart-column', 'is-zero' => (float) $month['weight'] <= 0])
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

            <section class="content-card withdrawal-history admin-waste-breakdown" id="riwayat-penarikan">
                <div class="card-heading">
                    <div>
                        <h2>Total berat per jenis sampah</h2>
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
                    @php($maxWasteWeight = max(0, (float) $wasteTotals->max('approved_weight')))
                    <div class="waste-total-list">
                        @foreach ($wasteTotals as $wasteTotal)
                            @php($approvedWeight = (float) ($wasteTotal->approved_weight ?? 0))
                            @php($weightPercent = $maxWasteWeight > 0 ? ($approvedWeight / $maxWasteWeight) * 100 : 0)
                            <article class="waste-total-row">
                                <span class="waste-total-name">{{ $wasteTotal->name }}</span>
                                <div class="waste-total-track" aria-hidden="true">
                                    <span style="width: {{ $weightPercent }}%"></span>
                                </div>
                                <strong>{{ number_format($approvedWeight, 2, ',', '.') }} <em>{{ $wasteTotal->unit }}</em></strong>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
            </div>

            <section class="content-card withdrawal-history admin-rt-balances">
                <div class="card-heading">
                    <div>
                        <h2>Total saldo per RT</h2>
                        <p>Saldo nasabah berdasarkan RT tempat tinggal.</p>
                    </div>
                </div>

                <div class="rt-balance-list">
                    @foreach ($rts as $rt)
                        @php($rtSummary = $rtSavings->get($rt))

                        <article class="rt-balance-row">
                            <div>
                                <strong>{{ $rt }}</strong>
                                <small>{{ number_format((int) ($rtSummary?->member_count ?? 0)) }} nasabah</small>
                            </div>
                            <strong>Rp {{ number_format((float) ($rtSummary?->total_balance ?? 0), 0, ',', '.') }}</strong>
                        </article>
                    @endforeach

                    @php($unassignedSummary = $rtSavings->get('Belum ditentukan'))

                    @if ($unassignedSummary)
                        <article class="rt-balance-row is-unassigned">
                            <div>
                                <strong>RT belum ditentukan</strong>
                                <small>{{ number_format((int) $unassignedSummary->member_count) }} nasabah</small>
                            </div>
                            <div class="rt-balance-unassigned-value">
                                <strong>Rp {{ number_format((float) $unassignedSummary->total_balance, 0, ',', '.') }}</strong>
                                <a class="text-link" href="{{ route('admin.customers.index') }}">Lengkapi data →</a>
                            </div>
                        </article>
                    @endif
                </div>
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
                    @include('partials.pagination', ['paginator' => $withdrawals])
                @endif
            </section>

            <section class="content-card" id="setoran">
                <div class="card-heading">
                    <div>
                        <h2>{{ $filters['status'] === 'active' ? 'Antrean setoran' : 'Setoran' }}</h2>
                        <p>{{ $filters['status'] === 'active' ? 'Utamakan tinjauan pengajuan dan penimbangan yang belum selesai.' : 'Hasil sesuai filter yang dipilih.' }}</p>
                    </div>
                    <span class="count-pill">{{ $transactions->total() }} hasil · {{ $pendingCount }} perlu diproses</span>
                </div>

                <form class="transaction-filters" method="GET" action="{{ route('dashboard') }}" aria-label="Filter antrean setoran">
                    <label>Status
                        <select name="status">
                            <option value="active" @selected($filters['status'] === 'active')>Perlu diproses</option>
                            <option value="all" @selected($filters['status'] === 'all')>Semua status</option>
                            <option value="pending" @selected($filters['status'] === 'pending')>Perlu ditinjau</option>
                            <option value="awaiting_dropoff" @selected($filters['status'] === 'awaiting_dropoff')>Menunggu penimbangan</option>
                            <option value="approved" @selected($filters['status'] === 'approved')>Selesai ditimbang</option>
                            <option value="rejected" @selected($filters['status'] === 'rejected')>Ditolak</option>
                        </select>
                    </label>
                    <label>RT
                        <select name="rt"><option value="">Semua RT</option>@foreach ($rts as $rt)<option value="{{ $rt }}" @selected($filters['rt'] === $rt)>{{ $rt }}</option>@endforeach</select>
                    </label>
                    <label>Tanggal mulai<input type="date" name="start_date" value="{{ $filters['start_date'] }}"></label>
                    <label>Tanggal akhir<input type="date" name="end_date" value="{{ $filters['end_date'] }}"></label>
                    <label>Jenis sampah
                        <select name="waste_category_id"><option value="">Semua jenis</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) $filters['waste_category_id'] === (string) $category->id)>{{ $category->name }}</option>@endforeach</select>
                    </label>
                    <div class="transaction-filter-actions"><button class="button button-green" type="submit">Terapkan filter</button><a class="button button-outline" href="{{ route('dashboard') }}#setoran">Reset</a></div>
                </form>

                @if ($transactions->isEmpty())
                    <div class="empty-state">
                        <div>♧</div>
                        <strong>{{ $filters['status'] === 'active' ? 'Antrean setoran sudah kosong' : 'Tidak ada setoran yang cocok' }}</strong>
                        <p>{{ $filters['status'] === 'active' ? 'Semua pengajuan sudah ditinjau dan penimbangan sudah dicatat.' : 'Coba ubah status, RT, rentang tanggal, atau kategori.' }}</p>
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
                                    <th>NILAI SETORAN</th>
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
                                        <td>
                                            @if ($transaction->weighed_at)
                                                <strong>{{ number_format((float) $transaction->weight_kg, 2, ',', '.') }} kg</strong>
                                                <small class="table-sub">Ditimbang {{ $transaction->weighed_at->format('d M Y H:i') }}</small>
                                            @else
                                                {{ number_format((float) ($transaction->estimated_weight_kg ?? $transaction->weight_kg), 2, ',', '.') }} kg
                                                <small class="table-sub">Perkiraan nasabah</small>
                                            @endif
                                        </td>
                                        <td>Rp {{ number_format($transaction->total_value, 0, ',', '.') }}<small class="table-sub">{{ $transaction->weighed_at ? 'Nilai final' : 'Perkiraan' }}</small></td>

                                        <td>
                                            @if ($transaction->status === 'pending')
                                                <div class="action-group">
                                                    <form
                                                        method="POST"
                                                        action="{{ route('admin.transactions.update', [$transaction, 'awaiting_dropoff']) }}"
                                                    >
                                                        @csrf
                                                        @method('PATCH')
                                                        <button class="button button-approve" type="submit">Setujui pengajuan</button>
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
                                            @elseif ($transaction->status === 'awaiting_dropoff')
                                                <form method="POST" action="{{ route('admin.transactions.update', [$transaction, 'approved']) }}" class="weighing-form">
                                                    @csrf
                                                    @method('PATCH')
                                                    <label for="actual_weight_kg_{{ $transaction->id }}">Berat aktual saat ditimbang (kg)</label>
                                                    <input
                                                        class="plain-input"
                                                        id="actual_weight_kg_{{ $transaction->id }}"
                                                        name="actual_weight_kg"
                                                        type="number"
                                                        min="0.01"
                                                        max="10000"
                                                        step="0.01"
                                                        value="{{ old('actual_weight_kg') }}"
                                                        required
                                                    >
                                                    @error('actual_weight_kg')<small class="field-error">{{ $message }}</small>@enderror
                                                    <small class="table-sub">Perkiraan {{ number_format((float) ($transaction->estimated_weight_kg ?? $transaction->weight_kg), 2, ',', '.') }} kg · Rp {{ number_format((float) $transaction->price_per_kg, 0, ',', '.') }}/kg</small>
                                                    <button class="button button-approve" type="submit">Simpan timbang &amp; kredit saldo</button>
                                                </form>
                                            @else
                                                <span class="status-badge status-{{ $transaction->status }}">
                                                    {{ [
                                                        'pending' => 'Menunggu',
                                                        'awaiting_dropoff' => 'Menunggu dibawa ke lokasi',
                                                        'approved' => 'Ditimbang · saldo masuk',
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
                    @include('partials.pagination', ['paginator' => $transactions])
                @endif
            </section>
        </div>
    </main>
</div>
@endsection
