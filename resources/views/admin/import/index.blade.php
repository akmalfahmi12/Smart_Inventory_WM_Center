<!DOCTYPE html>
<html>
<head>
    <title>Import Data</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            padding: 30px;
        }

        .card {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            max-width: 700px;
        }

        .button {
            background: #0f766e;
            color: white;
            border: none;
            padding: 10px 16px;
            border-radius: 8px;
            cursor: pointer;
        }

        .success {
            color: green;
            font-weight: bold;
        }

        a {
            color: #0f766e;
            text-decoration: none;
        }
    </style>
</head>
<body>

<div class="card">
    <h2>Import Data</h2>

    <p>
        <a href="{{ route('admin.dashboard') }}">← Kembali ke Dashboard</a>
    </p>

    @if(session('success'))
        <p class="success">{{ session('success') }}</p>
    @endif

    @if($errors->any())
        <ul style="color: red;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form action="{{ route('import.master') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div style="margin-bottom: 16px;">
            <label><strong>File Excel Master Data</strong></label>
            <br><br>
            <input type="file" name="file" accept=".xlsx,.xls,.csv" required>
        </div>

        <button type="submit" class="button">
            Import Master Data
        </button>
    </form>

    <div style="margin-top: 24px;">
        <p><strong>Sheet yang akan diimport:</strong></p>
        <ul>
            <li><code>branches_import</code> → data cabang</li>
            <li><code>products_import</code> → data barang</li>
        </ul>
    </div>

    <hr style="margin: 24px 0;">

        <h3>Import Stok Awal</h3>

        <form action="{{ route('import.stok-awal') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div style="margin-bottom: 16px;">
                <label><strong>File Excel Stok Awal</strong></label>
                <br><br>
                <input type="file" name="file" accept=".xlsx,.xls,.csv" required>
            </div>

            <button type="submit" class="button">
                Import Stok Awal
            </button>
        </form>

        <div style="margin-top: 16px;">
            <p><strong>Sheet yang akan diimport:</strong></p>
            <ul>
                <li><code>stok_awal_dummy</code> → masuk ke stok cabang</li>
            </ul>
        </div>

        <hr style="margin: 24px 0;">

            <h3>Import Pembelian / Stok Masuk</h3>

            <form action="{{ route('import.pembelian') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div style="margin-bottom: 16px;">
                    <label><strong>File Excel Pembelian</strong></label>
                    <br><br>
                    <input type="file" name="file" accept=".xlsx,.xls,.csv" required>
                </div>

                <button type="submit" class="button">
                    Import Pembelian
                </button>
            </form>

            <div style="margin-top: 16px;">
                <p><strong>Sheet yang akan diimport:</strong></p>
                <ul>
                    <li><code>pembelian</code> → masuk sebagai <code>stok_masuk</code></li>
                </ul>
            </div>


        <hr style="margin: 24px 0;">

        <h3>Import Penggunaan / Stok Keluar</h3>

        <form action="{{ route('import.penggunaan') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div style="margin-bottom: 16px;">
                <label><strong>File Excel Penggunaan</strong></label>
                <br><br>
                <input type="file" name="file" accept=".xlsx,.xls,.csv" required>
            </div>

            <button type="submit" class="button">
                Import Penggunaan
            </button>
        </form>

        <div style="margin-top: 16px;">
            <p><strong>Sheet yang akan diimport:</strong></p>
            <ul>
                <li><code>penggunaan</code> → masuk sebagai <code>keluar</code></li>
            </ul>
        </div>
</div>

</body>
</html>