@extends('layouts.app')
@section('title', 'Bukti setoran')
@section('body')
<main class="receipt-page">
    <div class="receipt-actions no-print">
        <a class="button button-outline" href="{{ route('dashboard') }}">← Kembali</a>
        <button class="button button-green" type="button" onclick="window.print()">Cetak bukti</button>
    </div>
    <article class="receipt-card">
        <header class="receipt-header">
            <x-brand-mark />
            <div><h1>SampahKita</h1><p>Bank Sampah Kampung Darakan Barat</p></div>
            <span class="receipt-status status-badge status-{{ $transaction->status }}">{{ ['pending' => 'Menunggu tinjauan', 'awaiting_dropoff' => 'Disetujui · menunggu setor ke lokasi', 'approved' => 'Ditimbang · saldo masuk', 'rejected' => 'Ditolak'][$transaction->status] ?? $transaction->status }}</span>
        </header>
        <div class="receipt-title"><span class="eyebrow">BUKTI TRANSAKSI</span><h2>Bukti setoran sampah</h2><p>No. setoran {{ $transaction->deposit_group_id ?: '#'.$transaction->id }}</p></div>
        <dl class="receipt-details">
            <div><dt>Nama nasabah</dt><dd>{{ $transaction->user->name }}</dd></div>
            <div><dt>RT</dt><dd>{{ $transaction->user->rt ?: 'Belum ditentukan' }}</dd></div>
            <div><dt>Tanggal pengajuan</dt><dd>{{ $transaction->created_at->format('d M Y H:i') }}</dd></div>
            @foreach ($depositItems as $item)
                @php($estimatedWeight = (float) ($item->estimated_weight_kg ?? $item->weight_kg))
                @php($actualWeight = (float) $item->weight_kg)
                @php($weightDifference = round($actualWeight - $estimatedWeight, 2))
                @php($valueDifference = $weightDifference * (float) $item->price_per_kg)
                <div><dt>{{ $item->category->name }} · {{ $item->weighed_at ? 'Berat aktual' : 'Perkiraan nasabah' }} · {{ number_format((float) ($item->weighed_at ? $actualWeight : $estimatedWeight), 2, ',', '.') }} kg</dt><dd>{{ number_format((float) $item->price_per_kg, 0, ',', '.') }}/kg · Rp {{ number_format($item->total_value, 0, ',', '.') }}</dd></div>
                @if ($item->weighed_at)
                    <div class="receipt-weight-difference"><dt>Perkiraan → aktual</dt><dd>{{ number_format($estimatedWeight, 2, ',', '.') }} kg → {{ number_format($actualWeight, 2, ',', '.') }} kg · selisih {{ $weightDifference > 0 ? '+' : '' }}{{ number_format($weightDifference, 2, ',', '.') }} kg</dd></div>
                    <div class="receipt-weight-difference"><dt>Perubahan nilai dari perkiraan</dt><dd>{{ $valueDifference > 0 ? '+' : ($valueDifference < 0 ? '−' : '') }}Rp {{ number_format(abs($valueDifference), 0, ',', '.') }}</dd></div>
                @endif
                @if ($item->weighed_at)
                    <div><dt>Ditimbang petugas</dt><dd>{{ $item->weighed_at->format('d M Y H:i') }}</dd></div>
                @endif
                @if ($item->photo_path)
                    <div><dt>Foto {{ $item->category->name }}</dt><dd><a href="{{ route('transactions.photo', $item) }}" target="_blank" rel="noopener">Lihat foto sampah</a></dd></div>
                @endif
            @endforeach
            @if ($depositItems->count() > 1)
                <div><dt>Total berat</dt><dd>{{ number_format($totalWeight, 2, ',', '.') }} kg</dd></div>
            @endif
            <div class="receipt-total"><dt>Nilai setoran</dt><dd>Rp {{ number_format($totalValue, 0, ',', '.') }}</dd></div>
        </dl>
        @if ($transaction->notes)
            <div class="receipt-notes"><strong>Catatan</strong><p>{{ $transaction->notes }}</p></div>
        @endif
        @if ($transaction->rejection_reason)
            <div class="receipt-notes rejection-reason-notice"><strong>Alasan penolakan</strong><p>{{ $transaction->rejection_reason }}</p></div>
        @endif
        <footer class="receipt-footer">Nilai final dan penambahan saldo berlaku setelah sampah dibawa ke lokasi, ditimbang petugas, dan dicatat pada sistem.</footer>
    </article>
</main>
@endsection
