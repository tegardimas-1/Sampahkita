@extends('layouts.app')
@section('title', 'Tarik saldo')
@section('body')
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark">↻</span><span>Sampah<span class="brand-light">Kita</span></span></a>
        <div class="sidebar-label">MENU NASABAH</div>
        <a class="side-link" href="{{ route('dashboard') }}"><span>▦</span> Ringkasan</a>
        <a class="side-link" href="{{ route('transactions.create') }}"><span>＋</span> Setor sampah</a>
        <a class="side-link" href="{{ route('balance.entries.index') }}"><span>◈</span> Riwayat saldo</a>
        <a class="side-link active" href="{{ route('withdrawals.index') }}"><span>↗</span> Tarik saldo</a>
        <div class="sidebar-note"><span>◈</span><strong>Penarikan aman</strong><small>Saldo ditahan selama admin meninjau permintaan.</small></div>
        <div class="sidebar-user"><div class="user-avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</div><div class="user-meta"><strong>{{ $user->name }}</strong><small>Nasabah</small></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-icon logout-button" type="submit"><span aria-hidden="true">⇥</span><span class="logout-label">Keluar</span></button></form></div>
    </aside>
    <main class="dashboard-main">
        <header class="dashboard-top"><div><a class="breadcrumb" href="{{ route('dashboard') }}">Dashboard /</a> Tarik saldo</div><div class="top-user">Akun nasabah <div class="user-avatar small-avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</div></div></header>
        <div class="dashboard-content form-page">
            @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
            <div class="welcome-row"><div><span class="eyebrow">PENARIKAN SALDO</span><h1>Tarik saldo tabungan</h1><p>Saldo tersedia: <strong>Rp {{ number_format((float) $user->balance, 0, ',', '.') }}</strong></p></div><a class="button button-outline" href="{{ route('dashboard') }}">← Dashboard</a></div>
            @if ($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif
            <div class="submission-layout">
                <section class="content-card submission-card">
                    <form method="POST" action="{{ route('withdrawals.store') }}" class="form-stack">
                        @csrf
                        <label>Nama pemilik rekening
                            <input class="plain-input" type="text" name="beneficiary_name" value="{{ old('beneficiary_name', $user->name) }}" maxlength="255" required autocomplete="name">
                        </label>
                        @error('beneficiary_name')<small class="field-error">{{ $message }}</small>@enderror
                        <label>Bank tujuan
                            <select class="plain-input" name="beneficiary_bank" required>
                                <option value="" disabled @selected(old('beneficiary_bank') === null)>Pilih bank</option>
                                <option value="bca" @selected(old('beneficiary_bank') === 'bca')>BCA</option>
                                <option value="bni" @selected(old('beneficiary_bank') === 'bni')>BNI</option>
                                <option value="mandiri" @selected(old('beneficiary_bank') === 'mandiri')>Mandiri</option>
                            </select>
                        </label>
                        <small class="form-help">Pilih bank untuk rekening penerima.</small>
                        @error('beneficiary_bank')<small class="field-error">{{ $message }}</small>@enderror
                        <label>Nomor rekening
                            <input class="plain-input" type="text" name="beneficiary_account" value="{{ old('beneficiary_account') }}" inputmode="numeric" pattern="[0-9]{6,40}" maxlength="40" required>
                        </label>
                        @error('beneficiary_account')<small class="field-error">{{ $message }}</small>@enderror
                        <label>Email penerima <span class="label-optional">(opsional)</span>
                            <input class="plain-input" type="email" name="beneficiary_email" value="{{ old('beneficiary_email', $user->email) }}" maxlength="255">
                        </label>
                        @error('beneficiary_email')<small class="field-error">{{ $message }}</small>@enderror
                        <label>Nominal diterima
                            <div class="input-suffix"><span>Rp</span><input type="number" name="amount" value="{{ old('amount') }}" min="{{ $minimum }}" max="1000000000" step="1" placeholder="Minimal {{ number_format($minimum, 0, ',', '.') }}" required></div>
                        </label>
                        @error('amount')<small class="field-error">{{ $message }}</small>@enderror
                        <div class="estimate-box"><span>Biaya transfer (dipotong dari saldo)</span><strong>{{ $fee === null ? 'Belum dikonfigurasi' : 'Rp '.number_format($fee, 0, ',', '.') }}</strong><small>Saldo yang ditahan = nominal penarikan + biaya transfer.</small></div>
                        <div class="approval-notice"><strong>Perlu persetujuan admin</strong><span>Saldo akan ditahan saat permintaan dikirim. Jika ditolak atau payout gagal, saldo termasuk biaya akan dikembalikan.</span></div>
                        <button class="button button-green button-full" type="submit" @disabled($fee === null)>Kirim permintaan penarikan <span>→</span></button>
                        <a class="cancel-link" href="{{ route('dashboard') }}">Batal, kembali ke dashboard</a>
                    </form>
                </section>
                <aside class="submission-aside"><div class="aside-illustration">↗</div><h3>Proses penarikan</h3><ul><li>Masukkan rekening bank dan nominal yang ingin diterima.</li><li>Permintaan ditinjau admin sebelum dikirim ke Xendit.</li><li>Transfer mengikuti proses dan waktu bank penerima.</li><li>Pastikan data rekening sudah benar.</li></ul></aside>
            </div>
            <section class="content-card withdrawal-history">
                <div class="card-heading"><div><h2>Riwayat penarikan</h2><p>Status terbaru setiap permintaan.</p></div></div>
                @if ($withdrawals->isEmpty())
                    <div class="empty-state"><div>↗</div><strong>Belum ada riwayat penarikan</strong><p>Permintaan penarikan akan tercatat di sini.</p></div>
                @else
                    <div class="table-wrap"><table><thead><tr><th>TANGGAL</th><th>TUJUAN</th><th>NOMINAL</th><th>BIAYA</th><th>STATUS</th></tr></thead><tbody>
                        @foreach ($withdrawals as $withdrawal)
                            <tr><td>{{ $withdrawal->created_at->format('d M Y H:i') }}</td><td>{{ strtoupper($withdrawal->beneficiary_bank) }} · {{ $withdrawal->beneficiary_account }}<small class="table-sub">{{ $withdrawal->beneficiary_name }}</small></td><td>Rp {{ number_format($withdrawal->amount, 0, ',', '.') }}</td><td>Rp {{ number_format($withdrawal->fee, 0, ',', '.') }}</td><td><span class="status-badge status-{{ $withdrawal->status }}">{{ ['pending' => 'Menunggu admin', 'processing' => 'Mengirim', 'queued' => 'Antrean Xendit', 'processed' => 'Diproses bank', 'completed' => 'Selesai', 'failed' => 'Gagal · saldo kembali', 'rejected' => 'Ditolak · saldo kembali'][$withdrawal->status] ?? $withdrawal->status }}</span></td></tr>
                        @endforeach
                    </tbody></table></div>
                    <div class="pagination-wrap">{{ $withdrawals->links() }}</div>
                @endif
            </section>
        </div>
    </main>
</div>
@endsection
