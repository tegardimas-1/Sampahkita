<aside class="sidebar">
    <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark">↻</span><span>Sampah<span class="brand-light">Kita</span></span></a>
    <div class="sidebar-label">MENU ADMIN</div>
    <a class="side-link" href="{{ route('dashboard') }}"><span>▦</span> Ringkasan</a>
    <a class="side-link active" href="{{ route('admin.customers.index') }}"><span>♙</span> Kelola nasabah</a>
    <a class="side-link" href="{{ route('dashboard') }}#setoran"><span>⇄</span> Kelola setoran</a>
    <a class="side-link" href="{{ route('admin.deposit-reports.index') }}"><span>▤</span> Laporan setoran</a>
    <a class="side-link" href="{{ route('admin.withdrawals.index') }}"><span>↗</span> Kelola penarikan</a>
    <div class="sidebar-note"><span>♙</span><strong>Manajemen nasabah</strong><small>Perbarui data dan status akun nasabah.</small></div>
    <div class="sidebar-user"><div class="user-avatar admin-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div><div class="user-meta"><strong>{{ auth()->user()->name }}</strong><small>Admin</small></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-icon logout-button" type="submit"><span aria-hidden="true">⇥</span><span class="logout-label">Keluar</span></button></form></div>
</aside>
