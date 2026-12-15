<aside class="sidebar sidebar-customer">
    <div class="sidebar-brand-block">
        <a class="brand" href="{{ route('dashboard') }}"><x-brand-mark /><span>Sampah<span class="brand-light">Kita</span></span></a>
        <div class="sidebar-context"><span class="sidebar-context-mark" aria-hidden="true">♻</span><span><strong>RUANG NASABAH</strong><small>Tabung dari pilahanmu</small></span></div>
    </div>
    <div class="sidebar-label">AKTIVITAS AKUN</div>
    <nav class="side-nav" aria-label="Menu nasabah">
    <a class="side-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><span>▦</span> Ringkasan</a>
    <a class="side-link {{ request()->routeIs('transactions.*') ? 'active' : '' }}" href="{{ route('transactions.create') }}"><span>＋</span> Setor sampah</a>
    <a class="side-link {{ request()->routeIs('balance.entries.*') ? 'active' : '' }}" href="{{ route('balance.entries.index') }}"><span>◈</span> Riwayat saldo</a>
    <a class="side-link {{ request()->routeIs('withdrawals.*') ? 'active' : '' }}" href="{{ route('withdrawals.index') }}"><span>↗</span> Tarik saldo</a>
    <a class="side-link {{ request()->routeIs('deposit-schedules.*') ? 'active' : '' }}" href="{{ route('deposit-schedules.index') }}"><span>◷</span> Jadwal setoran</a>
    <a class="side-link {{ request()->routeIs('account.security', 'account.sessions') ? 'active' : '' }}" href="{{ route('account.security') }}"><span>⌾</span> Keamanan akun</a>
    </nav>
    <div class="sidebar-note"><span>♻</span><strong>Setiap langkahmu berarti.</strong><small>Terima kasih sudah ikut menjaga bumi.</small></div>
    <div class="sidebar-user"><div class="user-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div><div class="user-meta"><strong>{{ auth()->user()->name }}</strong><small>Nasabah</small></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-icon logout-button" type="submit"><span aria-hidden="true">⇥</span><span class="logout-label">Keluar</span></button></form></div>
</aside>
