<!DOCTYPE html>
<html>
<head>
    <title>{{ $title ?? 'User - Smart Inventory System' }}</title>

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
            background: linear-gradient(180deg, #0f766e, #064e3b);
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
            color: #ccfbf1;
        }

        .nav a {
            display: block;
            color: #d1fae5;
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
            background: #10b981;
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
            background: #10b981;
            color: white;
            padding: 10px 14px;
            border-radius: 8px;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="layout">
        <aside class="sidebar">
            <div class="brand">
                <h2>Smart Inventory System</h2>
                <p>User Area</p>
            </div>

            <nav class="nav">
                <a href="/user/dashboard" class="{{ request()->is('user/dashboard') ? 'active' : '' }}">Dashboard User</a>
                <a href="/user/products" class="{{ request()->is('user/products') ? 'active' : '' }}">Lihat Barang</a>
                <a href="/user/requests" class="{{ request()->is('user/requests') ? 'active' : '' }}">Ajukan Permintaan</a>
                <a href="/user/request-status" class="{{ request()->is('user/request-status') ? 'active' : '' }}">Status Permintaan</a>
            </nav>
        </aside>

        <main class="main">
            <header class="topbar">
                <h1>{{ $pageTitle ?? 'Dashboard User' }}</h1>

                <div style="display: flex; align-items: center; gap: 12px;">
                    <span>{{ auth()->user()->name }}</span>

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