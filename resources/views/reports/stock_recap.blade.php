@extends('layouts.app')

@section('content')
<style>
    .report-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        margin-bottom: 18px;
    }

    .report-header h2 {
        margin: 0;
    }

    .report-header p {
        margin: 6px 0 0;
        color: #64748b;
    }

    .filter-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px;
        margin-bottom: 18px;
    }

    .filter-grid {
        display: grid;
        grid-template-columns: 1.4fr 1fr 1fr 1fr 1fr 1fr auto auto;
        gap: 10px;
        align-items: end;
    }

    .filter-group label {
        display: block;
        font-size: 13px;
        font-weight: bold;
        color: #334155;
        margin-bottom: 6px;
    }

    .filter-group input,
    .filter-group select {
        width: 100%;
        padding: 10px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
    }

    .btn-reset,
    .btn-export {
        color: white;
        padding: 10px 14px;
        border-radius: 8px;
        text-decoration: none;
        font-weight: bold;
        display: inline-block;
    }

    .btn-reset {
        background: #64748b;
    }

    .btn-export {
        background: #16a34a;
    }

    .table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .stok-awal {
        font-weight: bold;
        color: #334155;
    }

    .stok-masuk {
        font-weight: bold;
        color: #16a34a;
    }

    .stok-keluar {
        font-weight: bold;
        color: #dc2626;
    }

    .stok-akhir {
        font-weight: bold;
        color: #2563eb;
    }

    .custom-pagination {
        margin-top: 18px;
        padding: 14px 16px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
    }

    .pagination-info {
        font-size: 14px;
        color: #475569;
    }

    .pagination-actions {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .page-btn {
        padding: 8px 12px;
        border-radius: 8px;
        background: #2563eb;
        color: white;
        text-decoration: none;
        font-weight: bold;
        font-size: 14px;
    }

    .page-btn.disabled {
        background: #e2e8f0;
        color: #94a3b8;
        cursor: not-allowed;
    }

    .page-status {
        padding: 8px 12px;
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        color: #334155;
        font-weight: bold;
        font-size: 14px;
    }

    @media (max-width: 1300px) {
        .filter-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 700px) {
        .filter-grid {
            grid-template-columns: 1fr;
        }

        .custom-pagination {
            flex-direction: column;
            align-items: flex-start;
        }
    }
</style>

<div class="card">
    <div class="report-header">
        <div>
            <h2>Laporan Rekap Stok</h2>
            <p>
                Rekap pergerakan stok berdasarkan periode:
                stok awal, stok masuk, stok keluar, dan stok akhir.
            </p>
        </div>

        <a href="{{ route('reports.stock-recap.export', request()->query()) }}" class="btn-export">
            Download Excel
        </a>
    </div>

    <div class="filter-box">
        <form method="GET" action="{{ route('reports.stock-recap.index') }}">
            <div class="filter-grid">
                <div class="filter-group">
                    <label>Cari Barang / SKU</label>
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari nama barang atau SKU..."
                    >
                </div>

                <div class="filter-group">
                    <label>Cabang</label>
                    <select name="branch_id">
                        <option value="">Semua Cabang</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ request('branch_id') == $branch->id ? 'selected' : '' }}>
                                {{ $branch->nama_cabang }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-group">
                    <label>Jenis</label>
                    <select name="jenis">
                        <option value="">Semua Jenis</option>
                        <option value="Barang Habis Pakai" {{ request('jenis') == 'Barang Habis Pakai' ? 'selected' : '' }}>
                            Barang Habis Pakai
                        </option>
                        <option value="Barang Tidak Habis Pakai" {{ request('jenis') == 'Barang Tidak Habis Pakai' ? 'selected' : '' }}>
                            Barang Tidak Habis Pakai
                        </option>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Kategori</label>
                    <select name="kategori">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category }}" {{ request('kategori') == $category ? 'selected' : '' }}>
                                {{ $category }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-group">
                    <label>Tanggal Mulai</label>
                    <input type="date" name="tanggal_mulai" value="{{ $tanggalMulai }}">
                </div>

                <div class="filter-group">
                    <label>Tanggal Selesai</label>
                    <input type="date" name="tanggal_selesai" value="{{ $tanggalSelesai }}">
                </div>

                <button type="submit" class="button">Filter</button>

                <a href="{{ route('reports.stock-recap.index') }}" class="btn-reset">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Cabang</th>
                    <th>SKU</th>
                    <th>Nama Barang</th>
                    <th>Jenis</th>
                    <th>Kategori</th>
                    <th>Satuan</th>
                    <th>Stok Awal</th>
                    <th>Stok Masuk</th>
                    <th>Stok Keluar</th>
                    <th>Stok Akhir</th>
                </tr>
            </thead>

            <tbody>
                @forelse($reports as $report)
                    <tr>
                        <td>{{ $reports->firstItem() + $loop->index }}</td>
                        <td>{{ $report->nama_cabang }}</td>
                        <td>{{ $report->sku }}</td>
                        <td><strong>{{ $report->nama_barang }}</strong></td>
                        <td>{{ $report->jenis }}</td>
                        <td>{{ $report->kategori }}</td>
                        <td>{{ $report->satuan ?? '-' }}</td>
                        <td class="stok-awal">{{ number_format($report->stok_awal) }}</td>
                        <td class="stok-masuk">{{ number_format($report->stok_masuk) }}</td>
                        <td class="stok-keluar">{{ number_format($report->stok_keluar) }}</td>
                        <td class="stok-akhir">{{ number_format($report->stok_akhir) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11">Data laporan tidak ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="custom-pagination">
        <div class="pagination-info">
            Menampilkan
            <strong>{{ $reports->firstItem() ?? 0 }}</strong>
            -
            <strong>{{ $reports->lastItem() ?? 0 }}</strong>
            dari
            <strong>{{ $reports->total() }}</strong>
            data laporan
        </div>

        <div class="pagination-actions">
            @if($reports->onFirstPage())
                <span class="page-btn disabled">‹ Sebelumnya</span>
            @else
                <a class="page-btn" href="{{ $reports->previousPageUrl() }}">‹ Sebelumnya</a>
            @endif

            <span class="page-status">
                Halaman {{ $reports->currentPage() }} dari {{ $reports->lastPage() }}
            </span>

            @if($reports->hasMorePages())
                <a class="page-btn" href="{{ $reports->nextPageUrl() }}">Berikutnya ›</a>
            @else
                <span class="page-btn disabled">Berikutnya ›</span>
            @endif
        </div>
    </div>
</div>
@endsection