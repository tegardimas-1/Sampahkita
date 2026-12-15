@extends('layouts.app')
@section('title', 'Dashboard nasabah')
@section('body')
<div class="app-shell customer-dashboard dashboard-large">
    @include('partials.customer-sidebar')
    <main class="dashboard-main">
        <header class="dashboard-top"><div><span class="breadcrumb">Dashboard /</span> Ringkasan</div><div class="top-user"><span class="live-dot"></span> Akun nasabah <div class="user-avatar small-avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</div></div></header>
        <div class="dashboard-content">
            @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
            <div class="welcome-row"><div><span class="eyebrow">RINGKASAN AKUN</span><h1>Halo, {{ explode(' ', $user->name)[0] }} <span>✳</span></h1><p>Siap membuat dampak baik hari ini?</p></div><div class="action-group"><a class="button button-outline" href="{{ route('withdrawals.index') }}">↗ Tarik saldo</a><a class="button button-green" href="{{ route('transactions.create') }}">＋ Ajukan setoran</a></div></div>
            @if ($recentNotifications->isNotEmpty())
                <section class="customer-notifications" aria-labelledby="customer-notifications-title">
                    <div class="customer-notifications-heading"><div><span class="eyebrow">PEMBARUAN AKUN</span><h2 id="customer-notifications-title">Notifikasi terbaru</h2></div><span class="notification-count">{{ $unreadNotificationCount }} belum dibaca</span></div>
                    <div class="customer-notification-list">
                        @foreach ($recentNotifications as $notification)
                            <article class="customer-notification">
                                <span class="notification-mark" aria-hidden="true">{{ ($notification->data['status'] ?? '') === 'approved' ? '✓' : '•' }}</span>
                                <div class="customer-notification-copy"><strong>{{ $notification->data['title'] ?? 'Pembaruan setoran' }}</strong><p>{{ $notification->data['message'] ?? 'Ada pembaruan pada akunmu.' }}</p><small>{{ $notification->created_at->diffForHumans() }}</small></div>
                                <div class="customer-notification-actions">
                                    @if (! empty($notification->data['transaction_id']))<a class="text-link" href="{{ route('transactions.receipt', $notification->data['transaction_id']) }}">Lihat detail</a>@endif
                                    <form method="POST" action="{{ route('notifications.read', $notification->id) }}">@csrf @method('PATCH')<button class="notification-read" type="submit">Tandai dibaca</button></form>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif
            <section class="stats-grid">
                <article class="stat-card balance-card"><div class="stat-top"><span>Saldo tabungan</span><span class="stat-icon mint-icon">◈</span></div><strong>Rp {{ number_format((float) $user->balance, 0, ',', '.') }}</strong><small>Nilai dari setoran terverifikasi</small></article>
                <article class="stat-card customer-weight-card"><div class="stat-top"><span>Total sampah tersetor</span><span class="stat-icon green-icon">♻</span></div><strong>{{ number_format((float) $totalWeight, 1, ',', '.') }} <em>kg</em></strong><small>Akumulasi setoran disetujui</small></article>
                <article class="stat-card customer-pending-card"><div class="stat-top"><span>Proses setoran</span><span class="stat-icon amber-icon">◷</span></div><strong>{{ $pendingCount }} <em>ditinjau</em></strong><small>{{ $awaitingDropoffCount }} disetujui · menunggu dibawa ke lokasi</small></article>
            </section>
            <section class="content-card customer-withdrawal-history withdrawal-history" id="riwayat-penarikan">
                <div class="card-heading"><div><h2>Riwayat penarikan</h2><p>Penarikan diproses setelah ditinjau admin.</p></div><a class="text-link" href="{{ route('withdrawals.index') }}">Ajukan penarikan <span>→</span></a></div>
                @if ($withdrawals->isEmpty())
                    <div class="empty-state"><div>↗</div><strong>Belum ada riwayat penarikan</strong><p>Saldo dapat ditarik ke rekening bank setelah memenuhi minimum.</p></div>
                @else
                    <div class="table-wrap"><table><thead><tr><th>TANGGAL</th><th>TUJUAN</th><th>NOMINAL</th><th>BIAYA</th><th>STATUS</th></tr></thead><tbody>
                        @foreach ($withdrawals as $withdrawal)
                            <tr><td>{{ $withdrawal->created_at->format('d M Y') }}</td><td>{{ strtoupper($withdrawal->beneficiary_bank) }} · {{ $withdrawal->beneficiary_account }}</td><td>Rp {{ number_format($withdrawal->amount, 0, ',', '.') }}</td><td>Rp {{ number_format($withdrawal->fee, 0, ',', '.') }}</td><td><span class="status-badge status-{{ $withdrawal->status }}">{{ ['pending' => 'Menunggu admin', 'processing' => 'Mengirim', 'queued' => 'Antrean Xendit', 'processed' => 'Diproses bank', 'completed' => 'Selesai', 'failed' => 'Gagal · saldo kembali', 'rejected' => 'Ditolak · saldo kembali'][$withdrawal->status] ?? $withdrawal->status }}</span></td></tr>
                        @endforeach
                    </tbody></table></div>
                    @include('partials.pagination', ['paginator' => $withdrawals])
                @endif
            </section>
            <section class="content-card customer-deposit-history" id="riwayat-setoran">
                <div class="card-heading"><div><h2>Riwayat setoran</h2><p>Pantau status pengajuan sampahmu.</p></div><a class="text-link" href="{{ route('transactions.create') }}">Setor sampah <span>→</span></a></div>
                <form class="customer-deposit-filters" method="GET" action="{{ route('dashboard') }}#riwayat-setoran" aria-label="Filter riwayat setoran">
                    <label>Status
                        <select name="deposit_status">
                            <option value="all" @selected($depositFilters['status'] === 'all')>Semua status</option>
                            <option value="pending" @selected($depositFilters['status'] === 'pending')>Menunggu ditinjau</option>
                            <option value="awaiting_dropoff" @selected($depositFilters['status'] === 'awaiting_dropoff')>Menunggu dibawa ke lokasi</option>
                            <option value="approved" @selected($depositFilters['status'] === 'approved')>Selesai ditimbang</option>
                            <option value="rejected" @selected($depositFilters['status'] === 'rejected')>Ditolak</option>
                        </select>
                    </label>
                    <label>Jenis sampah
                        <select name="deposit_category"><option value="">Semua jenis</option>@foreach ($depositCategories as $category)<option value="{{ $category->id }}" @selected((string) $depositFilters['category'] === (string) $category->id)>{{ $category->name }}</option>@endforeach</select>
                    </label>
                    <label>Dari tanggal<input type="date" name="deposit_start_date" value="{{ $depositFilters['start_date'] }}"></label>
                    <label>Sampai tanggal<input type="date" name="deposit_end_date" value="{{ $depositFilters['end_date'] }}"></label>
                    <div class="customer-deposit-filter-actions"><button class="button button-green" type="submit">Terapkan</button><a class="button button-outline" href="{{ route('dashboard') }}#riwayat-setoran">Reset</a></div>
                    <p class="customer-deposit-filter-count">{{ number_format($depositGroups->total()) }} kelompok setoran</p>
                </form>
                @if ($depositGroups->isEmpty())
                    <div class="empty-state"><div>♧</div><strong>{{ $depositFilters['status'] !== 'all' || $depositFilters['category'] !== '' || $depositFilters['start_date'] !== '' || $depositFilters['end_date'] !== '' ? 'Tidak ada setoran yang cocok' : 'Belum ada riwayat setoran' }}</strong><p>{{ $depositFilters['status'] !== 'all' || $depositFilters['category'] !== '' || $depositFilters['start_date'] !== '' || $depositFilters['end_date'] !== '' ? 'Ubah filter status, jenis sampah, atau rentang tanggal.' : 'Mulai dari setoran pertamamu hari ini.' }}</p>@if ($depositFilters['status'] === 'all' && $depositFilters['category'] === '' && $depositFilters['start_date'] === '' && $depositFilters['end_date'] === '')<a class="button button-outline" href="{{ route('transactions.create') }}">Buat pengajuan</a>@endif</div>
                @else
                    <div class="table-wrap"><table><thead><tr><th>JENIS SAMPAH</th><th>TANGGAL</th><th>TOTAL BERAT</th><th>TOTAL NILAI</th><th>STATUS / ALASAN</th><th>FOTO</th><th>BUKTI</th></tr></thead><tbody>
                        @foreach ($depositGroups as $depositItems)
                            @php($representative = $depositItems->first())
                            <tr>
                                <td><div class="deposit-summary-list">@foreach ($depositItems as $item)
                                    @php($estimatedWeight = (float) ($item->estimated_weight_kg ?? $item->weight_kg))
                                    @php($actualWeight = (float) $item->weight_kg)
                                    @php($weightDifference = round($actualWeight - $estimatedWeight, 2))
                                    @php($valueDifference = $weightDifference * (float) $item->price_per_kg)
                                    <span><span class="table-icon">♻</span><strong>{{ $item->category->name }}</strong><small class="table-sub">{{ $item->weighed_at ? 'Berat aktual' : 'Perkiraan' }} · {{ number_format((float) ($item->weighed_at ? $actualWeight : $estimatedWeight), 2, ',', '.') }} kg</small>
                                        @if ($item->weighed_at)<small class="table-sub weight-difference {{ $weightDifference < 0 ? 'is-lower' : ($weightDifference > 0 ? 'is-higher' : 'is-match') }}">Perkiraan {{ number_format($estimatedWeight, 2, ',', '.') }} kg · selisih {{ $weightDifference > 0 ? '+' : '' }}{{ number_format($weightDifference, 2, ',', '.') }} kg</small><small class="table-sub">Perubahan nilai {{ $valueDifference > 0 ? '+' : ($valueDifference < 0 ? '−' : '') }}Rp {{ number_format(abs($valueDifference), 0, ',', '.') }}</small>@endif
                                        <small class="table-sub">Rp {{ number_format((float) $item->price_per_kg, 0, ',', '.') }}/kg</small>
                                    </span>
                                @endforeach</div></td>
                                <td>{{ $representative->created_at->format('d M Y') }}</td>
                                @php($groupFullyWeighed = $depositItems->every(fn ($item) => $item->weighed_at !== null))
                                @php($groupWeight = $depositItems->sum(fn ($item) => (float) ($item->weighed_at ? $item->weight_kg : ($item->estimated_weight_kg ?? $item->weight_kg))))
                                @php($estimatedGroupWeight = $depositItems->sum(fn ($item) => (float) ($item->estimated_weight_kg ?? $item->weight_kg)))
                                @php($groupWeightDifference = round($groupWeight - $estimatedGroupWeight, 2))
                                @php($groupTotalValue = $depositItems->sum(fn ($item) => $item->total_value))
                                @php($estimatedGroupValue = $depositItems->sum(fn ($item) => (float) ($item->estimated_weight_kg ?? $item->weight_kg) * (float) $item->price_per_kg))
                                @php($groupValueDifference = round($groupTotalValue - $estimatedGroupValue, 2))
                                <td>{{ number_format($groupWeight, 2, ',', '.') }} kg<small class="table-sub">{{ $groupFullyWeighed ? 'Berat final' : 'Estimasi saat ini' }}</small>
                                    @if ($groupFullyWeighed)<small class="table-sub weight-difference {{ $groupWeightDifference < 0 ? 'is-lower' : ($groupWeightDifference > 0 ? 'is-higher' : 'is-match') }}">Dari {{ number_format($estimatedGroupWeight, 2, ',', '.') }} kg · selisih {{ $groupWeightDifference > 0 ? '+' : '' }}{{ number_format($groupWeightDifference, 2, ',', '.') }} kg</small>@endif
                                </td>
                                <td>Rp {{ number_format($groupTotalValue, 0, ',', '.') }}<small class="table-sub">{{ $groupFullyWeighed ? 'Nilai final' : 'Estimasi saat ini' }}</small>
                                    @if ($groupFullyWeighed)<small class="table-sub">Perubahan {{ $groupValueDifference > 0 ? '+' : ($groupValueDifference < 0 ? '−' : '') }}Rp {{ number_format(abs($groupValueDifference), 0, ',', '.') }}</small>@endif
                                </td>
                                <td><div class="deposit-summary-list">@foreach ($depositItems as $item)<span><small><span class="status-badge status-{{ $item->status }}">{{ ['pending' => 'Menunggu tinjauan', 'awaiting_dropoff' => 'Disetujui · bawa ke lokasi', 'approved' => 'Ditimbang · saldo masuk', 'rejected' => 'Ditolak'][$item->status] }}</span></small>@if ($item->weighed_at)<small class="table-sub">Ditimbang petugas {{ $item->weighed_at->format('d M Y H:i') }}</small>@endif @if ($item->rejection_reason)<small class="table-sub rejection-reason-text">Alasan: {{ $item->rejection_reason }}</small>@endif</span>@endforeach</div></td>
                                <td><div class="deposit-summary-list">@forelse ($depositItems->filter(fn ($item) => $item->photo_path) as $item)<span><strong>{{ $item->category->name }}</strong><small><a class="button button-edit" href="{{ route('transactions.photo', $item) }}" target="_blank" rel="noopener">Lihat foto</a></small></span>@empty<span class="table-muted">—</span>@endforelse</div></td>
                                <td><a class="button button-edit" href="{{ route('transactions.receipt', $representative) }}">Lihat bukti</a></td>
                            </tr>
                        @endforeach
                    </tbody></table></div>
                    @include('partials.pagination', ['paginator' => $depositGroups])
                @endif
            </section>
            <p class="dashboard-footnote">♻ Sampah terpilah hari ini, lingkungan lebih baik esok hari.</p>
        </div>
    </main>
</div>
@endsection
