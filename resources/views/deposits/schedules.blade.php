@extends('layouts.app')

@section('title', 'Jadwal setoran')

@section('body')
<div class="app-shell dashboard-large">
    @include('partials.customer-sidebar')
    <main class="dashboard-main">
        <div class="dashboard-content" style="max-width:900px">
            @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
            <section class="content-card" style="padding:20px;margin-bottom:18px">
                <h1>Jadwal setoran</h1>
                <form method="POST" action="{{ route('deposit-schedules.store') }}" class="form-stack">
                    @csrf
                    <label>Tanggal setoran<input type="date" name="scheduled_date" min="{{ now()->toDateString() }}" required></label>
                    <label>Waktu setoran<input type="time" name="scheduled_time" required></label>
                    <label>Catatan<textarea name="notes" rows="3"></textarea></label>
                    <button class="button button-green" type="submit">Tambah jadwal</button>
                </form>
            </section>
            <section class="content-card">
                <div class="table-wrap"><table>
                    <thead><tr><th>TANGGAL</th><th>WAKTU</th><th>CATATAN</th><th>STATUS</th><th>AKSI</th></tr></thead>
                    <tbody>
                    @forelse ($schedules as $schedule)
                        <tr>
                            <td>{{ $schedule->scheduled_date->format('d M Y') }}</td>
                            <td>{{ $schedule->scheduled_time }}</td>
                            <td>{{ $schedule->notes ?: '—' }}</td>
                            <td>{{ $schedule->status }}</td>
                            <td>
                                @if ($schedule->status === 'scheduled')
                                    <form method="POST" action="{{ route('deposit-schedules.cancel', $schedule) }}">
                                        @csrf @method('PATCH')
                                        <button class="button button-reject" type="submit">Batalkan</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Belum ada jadwal setoran.</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
                @include('partials.pagination', ['paginator' => $schedules])
            </section>
        </div>
    </main>
</div>
@endsection
