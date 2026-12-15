@extends('layouts.app')

@section('title', 'Sesi perangkat')

@section('body')
<div class="app-shell dashboard-large">
    @if (auth()->user()->isAdmin())
        @include('admin.customers.partials.sidebar')
    @else
        @include('partials.customer-sidebar')
    @endif
    <main class="dashboard-main">
        <div class="dashboard-content" style="max-width:900px">
            @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
            @error('session')<div class="alert alert-error">{{ $message }}</div>@enderror
            <section class="content-card">
                <div class="card-heading"><div><h1>Sesi perangkat</h1><p>Perangkat yang sedang login ke akun Anda.</p></div></div>
                <div class="table-wrap"><table>
                    <thead><tr><th>PERANGKAT / IP</th><th>AKTIVITAS</th><th>AKSI</th></tr></thead>
                    <tbody>
                    @foreach ($sessions as $session)
                        <tr>
                            <td>
                                <strong>{{ $session->ip_address ?: 'IP tidak tersedia' }}</strong>
                                <small class="table-sub">{{ \Illuminate\Support\Str::limit($session->user_agent ?: 'Perangkat tidak diketahui', 80) }}</small>
                            </td>
                            <td>{{ \Carbon\Carbon::createFromTimestamp($session->last_activity)->diffForHumans() }}</td>
                            <td>
                                @if ($session->id === $currentSessionId)
                                    <span class="status-badge status-approved">Sesi ini</span>
                                @else
                                    <form method="POST" action="{{ route('account.sessions.destroy', $session->id) }}">
                                        @csrf @method('DELETE')
                                        <button class="button button-reject" type="submit">Hentikan</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
            </section>
        </div>
    </main>
</div>
@endsection
