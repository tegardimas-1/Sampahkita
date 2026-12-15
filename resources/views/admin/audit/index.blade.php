@extends('layouts.app')

@section('title', 'Audit log')

@section('body')
<div class="app-shell dashboard-large">
    @include('admin.customers.partials.sidebar')
    <main class="dashboard-main">
        <div class="dashboard-content">
            <section class="content-card">
                <div class="card-heading"><div><h1>Audit log</h1><p>Riwayat tindakan penting pada aplikasi.</p></div></div>
                <div class="table-wrap"><table>
                    <thead><tr><th>WAKTU</th><th>AKTOR</th><th>AKSI</th><th>ENTITAS</th><th>ID</th><th>IP</th></tr></thead>
                    <tbody>
                    @foreach ($logs as $log)
                        <tr>
                            <td>{{ $log->created_at->format('d M Y H:i:s') }}</td>
                            <td>{{ $log->actor?->name ?: 'Sistem' }}</td>
                            <td>{{ $log->action }}</td>
                            <td>{{ $log->entity_type }}</td>
                            <td>{{ $log->entity_id ?: '—' }}</td>
                            <td>{{ $log->ip_address ?: '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
                @include('partials.pagination', ['paginator' => $logs])
            </section>
        </div>
    </main>
</div>
@endsection
