<aside class="sidebar sidebar-admin">
    @php
        $customerPendingCount = request()->routeIs('admin.customers.*')
            ? ($pendingCount ?? 0)
            : ($pendingUserCount ?? 0);
        $withdrawalPendingCount = request()->routeIs('admin.withdrawals.*')
            ? ($pendingCount ?? 0)
            : ($pendingWithdrawalCount ?? 0);
    @endphp
    <div class="sidebar-brand-block">
        <a class="brand" href="{{ route('dashboard') }}"><x-brand-mark /><span>Sampah<span class="brand-light">Kita</span></span></a>
        <div class="sidebar-context"><span class="sidebar-context-mark" aria-hidden="true">✳</span><span><strong>PUSAT OPERASIONAL</strong><small>Bank Sampah Darakan Barat</small></span></div>
    </div>
    <div class="sidebar-label">PENGELOLAAN</div>
    <nav class="side-nav" aria-label="Menu admin">
    <a class="side-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><span>▦</span> Ringkasan</a>
    <a class="side-link {{ request()->routeIs('admin.customers.*') ? 'active' : '' }}" href="{{ route('admin.customers.index') }}"><span>♙</span> Kelola nasabah @if ($customerPendingCount > 0)<span class="nav-count">{{ $customerPendingCount }}</span>@endif</a>
    <a class="side-link {{ request()->routeIs('admin.transactions.*') ? 'active' : '' }}" href="{{ route('dashboard') }}#setoran"><span>⇄</span> Kelola setoran</a>
    <a class="side-link {{ request()->routeIs('admin.deposit-reports.*') ? 'active' : '' }}" href="{{ route('admin.deposit-reports.index') }}"><span>▤</span> Laporan setoran</a>
    <a class="side-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}" href="{{ route('admin.categories.index') }}"><span>♻</span> Kategori sampah</a>
    <a class="side-link {{ request()->routeIs('admin.sales.*') ? 'active' : '' }}" href="{{ route('admin.sales.index') }}"><span>▣</span> Penjualan stok</a>
    <a class="side-link {{ request()->routeIs('admin.withdrawals.*') ? 'active' : '' }}" href="{{ route('admin.withdrawals.index') }}"><span>↗</span> Kelola penarikan @if ($withdrawalPendingCount > 0)<span class="nav-count">{{ $withdrawalPendingCount }}</span>@endif</a>
    <a class="side-link {{ request()->routeIs('admin.audit.*') ? 'active' : '' }}" href="{{ route('admin.audit.index') }}"><span>◷</span> Audit log</a>
    <a class="side-link {{ request()->routeIs('admin.backups.*') ? 'active' : '' }}" href="{{ route('admin.backups.index') }}"><span>▣</span> Cadangan data</a>
    <a class="side-link {{ request()->routeIs('account.security', 'account.sessions') ? 'active' : '' }}" href="{{ route('account.security') }}"><span>⌾</span> Keamanan akun</a>
    </nav>
    <div class="sidebar-note"><span>⌂</span><strong>Panel pengelola</strong><small>Periksa setoran dan permintaan nasabah.</small></div>
    <div class="sidebar-user"><div class="user-avatar admin-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div><div class="user-meta"><strong>{{ auth()->user()->name }}</strong><small>Admin</small></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-icon logout-button" type="submit"><span aria-hidden="true">⇥</span><span class="logout-label">Keluar</span></button></form></div>
</aside>
