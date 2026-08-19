<!DOCTYPE html>
<html>
<head>
    <title>{{ $title ?? 'Smart Inventory System' }}</title>
    @vite('resources/js/app.js')
    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            background: #f4f7fb;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 250px;
            background: linear-gradient(180deg, #003b8f, #00245c);
            color: white;
            padding: 20px;
        }

        .brand {
            margin-bottom: 30px;
        }

        .brand h2 {
            margin: 0;
            font-size: 20px;
        }

        .brand p {
            margin: 4px 0 0;
            font-size: 13px;
            color: #cbd5e1;
        }

        .nav a {
            display: block;
            color: #dbeafe;
            text-decoration: none;
            padding: 12px 14px;
            border-radius: 10px;
            margin-bottom: 8px;
            font-size: 15px;
        }

        .nav a:hover {
            background: rgba(255, 255, 255, 0.15);
        }

        .nav a.active {
            background: #1d7cff;
            color: white;
            font-weight: bold;
        }

        .main {
            flex: 1;
        }

        .topbar {
            height: 70px;
            background: white;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 28px;
        }

        .topbar h1 {
            margin: 0;
            font-size: 24px;
            color: #1f2937;
        }

        .content {
            padding: 28px;
        }

        .card {
            background: white;
            border-radius: 14px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th, td {
            border-bottom: 1px solid #e5e7eb;
            padding: 12px;
            text-align: left;
        }

        th {
            background: #f8fafc;
        }

        .button {
            display: inline-block;
            background: #1d7cff;
            color: white;
            padding: 10px 14px;
            border-radius: 8px;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }

        .button-secondary {
            background: #64748b;
        }

        .success {
            color: green;
            margin-bottom: 15px;
        }

        input {
            width: 100%;
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            margin-top: 6px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: white;
            border-radius: 14px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
        }

        .stat-card h3 {
            margin: 0 0 10px;
            color: #64748b;
            font-size: 15px;
        }

        .stat-card .number {
            font-size: 32px;
            font-weight: bold;
            color: #1f2937;
        }

        .warning {
            color: #dc2626;
            font-weight: bold;
        }

        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 999px;
            background: #fee2e2;
            color: #b91c1c;
            font-size: 13px;
            font-weight: bold;
        }

        <style>
            .pagination-wrapper {
                margin-top: 22px;
                padding: 14px 16px;
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 12px;
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 16px;
            }

            .pagination-summary {
                font-size: 14px;
                color: #475569;
            }

            .pagination-nav {
                display: flex;
                align-items: center;
                gap: 10px;
            }

            .pagination-btn {
                display: inline-block;
                padding: 8px 13px;
                border-radius: 8px;
                background: #2563eb;
                color: white;
                font-size: 14px;
                font-weight: 600;
                text-decoration: none;
            }

            .pagination-btn:hover {
                background: #1d4ed8;
            }

            .pagination-btn.disabled {
                background: #e2e8f0;
                color: #94a3b8;
                cursor: not-allowed;
            }

            .pagination-page {
                padding: 8px 12px;
                border-radius: 8px;
                background: white;
                border: 1px solid #e2e8f0;
                font-size: 14px;
                color: #334155;
                font-weight: 600;
            }
        </style>
    </style>
</head>
<body>
    <div class="layout">
        <aside class="sidebar">
            <div class="brand">
                <h2>Smart Inventory System</h2>
                <p>WM Center</p>
            </div>

            <nav class="nav">

            {{-- ===================================================== --}}
            {{-- SUPERADMIN / HEAD HRGA & LEGAL --}}
            {{-- ===================================================== --}}
            @if(auth()->check() && auth()->user()->role === 'superadmin')

                <div style="
                    font-size:11px;
                    font-weight:bold;
                    color:#93c5fd;
                    margin:0 14px 10px;
                    text-transform:uppercase;
                    letter-spacing:.8px;
                ">
                    Head HRGA & Legal
                </div>

                <a
                    href="{{ route('superadmin.dashboard') }}"
                    class="{{ request()->routeIs('superadmin.dashboard') ? 'active' : '' }}"
                >
                    Dashboard
                </a>

                <a
                    href="{{ route('superadmin.approvals.index') }}"
                    class="{{ request()->routeIs('superadmin.approvals.*') ? 'active' : '' }}"
                >
                    Persetujuan Permintaan
                </a>

                <a
                    href="/products"
                    class="{{ request()->is('products*') ? 'active' : '' }}"
                >
                    Data Barang
                </a>

                <a
                    href="/branch-stocks"
                    class="{{ request()->is('branch-stocks*') ? 'active' : '' }}"
                >
                    Stok Cabang
                </a>

                <a
                    href="/stock-transactions"
                    class="{{ request()->is('stock-transactions*') ? 'active' : '' }}"
                >
                    Transaksi Stok
                </a>

                <a
                    href="/procurements"
                    class="{{ request()->is('procurements*') ? 'active' : '' }}"
                >
                    Pengadaan
                </a>

                <a
                    href="/forecasting"
                    class="{{ request()->is('forecasting*') ? 'active' : '' }}"
                >
                    Forecasting
                </a>

                <a
                    href="{{ route('demand-classification.index') }}"
                    class="{{ request()->is('demand-classification*') ? 'active' : '' }}"
                >
                    Klasifikasi Demand
                </a>

                <a
                    href="/eoq"
                    class="{{ request()->is('eoq*') ? 'active' : '' }}"
                >
                    EOQ
                </a>

                <a
                    href="/reports/stock-recap"
                    class="{{ request()->is('reports/stock-recap*') ? 'active' : '' }}"
                >
                    Laporan
                </a>


            {{-- ===================================================== --}}
            {{-- ADMIN / GENERAL AFFAIRS --}}
            {{-- ===================================================== --}}
            @elseif(auth()->check() && auth()->user()->role === 'admin')

                <div style="
                    font-size:11px;
                    font-weight:bold;
                    color:#93c5fd;
                    margin:0 14px 10px;
                    text-transform:uppercase;
                    letter-spacing:.8px;
                ">
                    General Affairs
                </div>

                <a
                    href="{{ route('admin.dashboard') }}"
                    class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
                >
                    Dashboard
                </a>

                <a
                    href="/products"
                    class="{{ request()->is('products*') ? 'active' : '' }}"
                >
                    Data Barang
                </a>

                <a
                    href="/branch-stocks"
                    class="{{ request()->is('branch-stocks*') ? 'active' : '' }}"
                >
                    Stok Cabang
                </a>

                <a
                    href="/stock-transactions"
                    class="{{ request()->is('stock-transactions*') ? 'active' : '' }}"
                >
                    Transaksi Stok
                </a>

                <a
                    href="/requests"
                    class="{{ request()->is('requests*') ? 'active' : '' }}"
                >
                    Permintaan
                </a>

                <a
                    href="/procurements"
                    class="{{ request()->is('procurements*') ? 'active' : '' }}"
                >
                    Pengadaan
                </a>

                <a
                    href="/forecasting"
                    class="{{ request()->is('forecasting*') ? 'active' : '' }}"
                >
                    Forecasting
                </a>

                <a
                    href="{{ route('demand-classification.index') }}"
                    class="{{ request()->is('demand-classification*') ? 'active' : '' }}"
                >
                    Klasifikasi Demand
                </a>

                <a
                    href="/eoq"
                    class="{{ request()->is('eoq*') ? 'active' : '' }}"
                >
                    EOQ
                </a>

                <a
                    href="/reports/stock-recap"
                    class="{{ request()->is('reports/stock-recap*') ? 'active' : '' }}"
                >
                    Laporan
                </a>

                <a
                    href="/users"
                    class="{{ request()->is('users*') ? 'active' : '' }}"
                >
                    Pengguna
                </a>

                <a
                    href="{{ route('import.index') }}"
                    class="{{ request()->is('import-data*') ? 'active' : '' }}"
                >
                    Import Data
                </a>


            {{-- ===================================================== --}}
            {{-- USER / BRANCH COORDINATOR --}}
            {{-- ===================================================== --}}
            @elseif(auth()->check() && auth()->user()->role === 'user')

                <div style="
                    font-size:11px;
                    font-weight:bold;
                    color:#93c5fd;
                    margin:0 14px 10px;
                    text-transform:uppercase;
                    letter-spacing:.8px;
                ">
                    Branch Coordinator
                </div>

                <a
                    href="{{ route('user.dashboard') }}"
                    class="{{ request()->routeIs('user.dashboard') ? 'active' : '' }}"
                >
                    Dashboard
                </a>

                <a
                    href="/user/products"
                    class="{{ request()->is('user/products*') ? 'active' : '' }}"
                >
                    Data Barang
                </a>

                <a
                    href="/user/requests"
                    class="{{ request()->is('user/requests') ? 'active' : '' }}"
                >
                    Permintaan Barang
                </a>

                <a
                    href="/user/request-status"
                    class="{{ request()->is('user/request-status*') ? 'active' : '' }}"
                >
                    Status Permintaan
                </a>

            @endif

        </nav>
        </aside>

        <main class="main">
            <header class="topbar">
                <h1>{{ $pageTitle ?? 'Dashboard' }}</h1>
                <div style="display: flex; align-items: center; gap: 12px;">
                    <span>{{ auth()->user()->name ?? 'Guest' }}</span>

                    <form action="{{ route('logout') }}" method="POST" style="margin: 0;">
                        @csrf
                        <button type="submit" style="background:#ef4444; color:white; border:none; padding:8px 12px; border-radius:8px; cursor:pointer;">
                            Logout
                        </button>
                    </form>
                </div>
            </header>

            <section class="content">
                @yield('content')
            </section>
        </main>
    </div>
</body>
</html>