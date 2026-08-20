<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Smart Inventory System' }}</title>
    @vite('resources/js/app.js')
</head>
<body>
@php
    $role = auth()->user()->role ?? null;
    $userName = auth()->user()->name ?? 'Guest';
    $initials = collect(preg_split('/\s+/', trim($userName)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<div class="wm-shell">
    <aside class="wm-sidebar">
        <div class="wm-brand">
            <div class="wm-brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path d="M12 2.7 20 7v10l-8 4.3L4 17V7l8-4.3Z" stroke-width="1.8"/>
                    <path d="m4.7 7.4 7.3 4 7.3-4M12 11.4v8.7M8.1 5l7.8 4.2" stroke-width="1.8"/>
                </svg>
            </div>
            <div class="wm-brand-copy">
                <strong>WM Center</strong>
                <span>Smart Inventory System</span>
            </div>
        </div>

        @if($role === 'superadmin')
            <div class="wm-role-label">Head HRGA & Legal</div>
        @elseif($role === 'admin')
            <div class="wm-role-label">General Affairs</div>
        @elseif($role === 'user')
            <div class="wm-role-label">Branch Coordinator</div>
        @endif

        <nav class="wm-nav">
            @if($role === 'superadmin')
                <a href="{{ route('superadmin.dashboard') }}" class="{{ request()->routeIs('superadmin.dashboard') ? 'active' : '' }}">
                    <span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg></span><span class="wm-nav-label">Dashboard</span>
                </a>
                <a href="{{ route('superadmin.approvals.index') }}" class="{{ request()->routeIs('superadmin.approvals.*') ? 'active' : '' }}">
                    <span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M9 11.5 11 13.5 15.5 9"/><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 3V1.8M16 3V1.8"/></svg></span><span class="wm-nav-label">Persetujuan Permintaan</span>
                </a>
                <a href="/products" class="{{ request()->is('products*') ? 'active' : '' }}"><span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="m4.5 7.8 7.5 4.1 7.5-4.1M12 12v8.5"/></svg></span><span class="wm-nav-label">Data Barang</span></a>
                <a href="/branch-stocks" class="{{ request()->is('branch-stocks*') ? 'active' : '' }}"><span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 21h16M6 21V9l6-4 6 4v12M9 13h2v2H9zM13 13h2v2h-2zM9 17h2v2H9zM13 17h2v2h-2z"/></svg></span><span class="wm-nav-label">Stok Cabang</span></a>
                <a href="/stock-transactions" class="{{ request()->is('stock-transactions*') ? 'active' : '' }}"><span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 7h14M15 4l3 3-3 3M20 17H6M9 14l-3 3 3 3"/></svg></span><span class="wm-nav-label">Transaksi Stok</span></a>
                <a href="/procurements" class="{{ request()->is('procurements*') ? 'active' : '' }}"><span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M3 5h2l2 11h10l2-8H6.2M9 20h.01M17 20h.01"/></svg></span><span class="wm-nav-label">Pengadaan</span></a>
                <a href="/forecasting" class="{{ request()->is('forecasting*') ? 'active' : '' }}"><span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 19V5M4 19h16M7 15l4-4 3 2 5-6"/></svg></span><span class="wm-nav-label">Forecasting</span></a>
                <a href="{{ route('demand-classification.index') }}" class="{{ request()->is('demand-classification*') ? 'active' : '' }}"><span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M20 13 11 4H5v6l9 9 6-6Z"/><circle cx="8" cy="7" r="1"/></svg></span><span class="wm-nav-label">Klasifikasi Demand</span></a>
                <a href="/eoq" class="{{ request()->is('eoq*') ? 'active' : '' }}"><span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M7 7h10M8 11h2M14 11h2M8 15h2M14 15h2"/></svg></span><span class="wm-nav-label">EOQ & ROP</span></a>
                <a href="/reports/stock-recap" class="{{ request()->is('reports/stock-recap*') ? 'active' : '' }}"><span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M6 3h8l4 4v14H6z"/><path d="M14 3v5h5M9 13h6M9 17h6"/></svg></span><span class="wm-nav-label">Laporan</span></a>
            @elseif($role === 'admin')
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg></span><span class="wm-nav-label">Dashboard</span>
                </a>
                <a href="/products" class="{{ request()->is('products*') ? 'active' : '' }}"><span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="m4.5 7.8 7.5 4.1 7.5-4.1M12 12v8.5"/></svg></span><span class="wm-nav-label">Data Barang</span></a>
                <a href="/stock-transactions" class="{{ request()->is('stock-transactions*') ? 'active' : '' }}"><span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 7h14M15 4l3 3-3 3M20 17H6M9 14l-3 3 3 3"/></svg></span><span class="wm-nav-label">Transaksi Stok</span></a>
                <a href="/branch-stocks" class="{{ request()->is('branch-stocks*') ? 'active' : '' }}"><span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 21h16M6 21V9l6-4 6 4v12M9 13h2v2H9zM13 13h2v2h-2zM9 17h2v2H9zM13 17h2v2h-2z"/></svg></span><span class="wm-nav-label">Stok Cabang</span></a>
                <a href="/requests" class="{{ request()->is('requests*') ? 'active' : '' }}"><span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M6 3h12v18H6z"/><path d="M9 8h6M9 12h6M9 16h4"/></svg></span><span class="wm-nav-label">Permintaan</span></a>
                <a href="/procurements" class="{{ request()->is('procurements*') ? 'active' : '' }}"><span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M3 5h2l2 11h10l2-8H6.2M9 20h.01M17 20h.01"/></svg></span><span class="wm-nav-label">Pengadaan</span></a>
                <a href="/forecasting" class="{{ request()->is('forecasting*') ? 'active' : '' }}"><span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 19V5M4 19h16M7 15l4-4 3 2 5-6"/></svg></span><span class="wm-nav-label">Forecasting</span></a>
                <a href="{{ route('demand-classification.index') }}" class="{{ request()->is('demand-classification*') ? 'active' : '' }}"><span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M20 13 11 4H5v6l9 9 6-6Z"/><circle cx="8" cy="7" r="1"/></svg></span><span class="wm-nav-label">Klasifikasi Demand</span></a>
                <a href="/eoq" class="{{ request()->is('eoq*') ? 'active' : '' }}"><span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M7 7h10M8 11h2M14 11h2M8 15h2M14 15h2"/></svg></span><span class="wm-nav-label">EOQ & ROP</span></a>
                <a href="/reports/stock-recap" class="{{ request()->is('reports/stock-recap*') ? 'active' : '' }}"><span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M6 3h8l4 4v14H6z"/><path d="M14 3v5h5M9 13h6M9 17h6"/></svg></span><span class="wm-nav-label">Laporan</span></a>
                <a href="/users" class="{{ request()->is('users*') ? 'active' : '' }}"><span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.4 2.7-6 6-6s6 2.6 6 6M16 7h5M18.5 4.5v5"/></svg></span><span class="wm-nav-label">Pengguna</span></a>
                <a href="{{ route('import.index') }}" class="{{ request()->is('import-data*') ? 'active' : '' }}"><span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 3v12M8 11l4 4 4-4M5 21h14"/></svg></span><span class="wm-nav-label">Import Data</span></a>
            @elseif($role === 'user')
                <a href="{{ route('user.dashboard') }}" class="{{ request()->routeIs('user.dashboard') ? 'active' : '' }}"><span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg></span><span class="wm-nav-label">Dashboard</span></a>
                <a href="/user/products" class="{{ request()->is('user/products*') ? 'active' : '' }}"><span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="m4.5 7.8 7.5 4.1 7.5-4.1M12 12v8.5"/></svg></span><span class="wm-nav-label">Data Barang</span></a>
                <a href="/user/requests" class="{{ request()->is('user/requests') ? 'active' : '' }}"><span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M6 3h12v18H6z"/><path d="M9 8h6M9 12h6M9 16h4"/></svg></span><span class="wm-nav-label">Permintaan Barang</span></a>
                <a href="/user/request-status" class="{{ request()->is('user/request-status*') ? 'active' : '' }}"><span class="wm-nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="9"/><path d="m8.5 12 2.2 2.2 4.8-5"/></svg></span><span class="wm-nav-label">Status Permintaan</span></a>
            @endif
        </nav>

        <div class="wm-sidebar-footer">
            <div class="wm-version">
                <div class="wm-version-dot">W</div>
                <div><strong>WM Center</strong><br><span>v1.0.0</span></div>
            </div>
        </div>
    </aside>

    <main class="wm-main">
        <header class="wm-topbar">
            @if(in_array($role, ['admin', 'superadmin']))
                <div class="wm-topbar-chip">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M4 21h16M6 21V9l6-4 6 4v12"/></svg>
                    <span>Semua Cabang</span>
                    <span>⌄</span>
                </div>
            @endif

            <button type="button" class="wm-bell" aria-label="Notifikasi">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
            </button>

            <div class="wm-user-card">
                <div class="wm-avatar">{{ $initials ?: 'AD' }}</div>
                <div class="wm-user-copy">
                    <strong>{{ $userName }}</strong>
                    <span>{{ $role === 'superadmin' ? 'Head HRGA & Legal' : ($role === 'admin' ? 'Administrator' : 'Branch Coordinator') }}</span>
                </div>
            </div>

            <form action="{{ route('logout') }}" method="POST" style="margin:0;">
                @csrf
                <button type="submit" class="wm-logout">Logout</button>
            </form>
        </header>

        <section class="wm-content">
            @yield('content')
        </section>
    </main>
</div>
</body>
</html>
