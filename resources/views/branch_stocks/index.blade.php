@extends('layouts.app')

@section('content')
<style>
    .stok-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        margin-bottom: 18px;
    }

    .stok-header h2 {
        margin: 0;
    }

    .stok-header p {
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
        grid-template-columns: 1.5fr 1fr 1fr 1fr 1fr auto auto;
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

    .btn-reset {
        background: #64748b;
        color: white;
        padding: 10px 14px;
        border-radius: 8px;
        text-decoration: none;
        font-weight: bold;
    }

    .table-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .badge {
        display: inline-block;
        padding: 5px 9px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: bold;
    }

    .badge-aman {
        background: #dcfce7;
        color: #166534;
    }

    .badge-waspada {
    background: #fef3c7;
    color: #92400e;
    }

    .badge-kritis {
        background: #fee2e2;
        color: #991b1b;
    }

    .badge-belum {
        background: #e2e8f0;
        color: #475569;
    }

    .badge-menipis {
        background: #fef3c7;
        color: #92400e;
    }

    .badge-habis {
        background: #fee2e2;
        color: #991b1b;
    }

    .badge-aset {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .stok-number {
        font-weight: bold;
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

    @media (max-width: 1200px) {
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
    <div class="stok-header">
        <div>
            <h2>Stok Cabang</h2>
            <p>
                Detail stok barang per cabang. Barang habis pakai dipantau berdasarkan
                Safety Stock dan Reorder Point periode terbaru,
                sedangkan barang tidak habis pakai ditandai sebagai aset.
            </p>
        </div>
    </div>

    <div class="filter-box">
        <form method="GET" action="/branch-stocks">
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
                    <label>Status</label>
                    <select name="status">
                        <option value="">Semua Status</option>

                        <option
                            value="aman"
                            {{ request('status') == 'aman' ? 'selected' : '' }}
                        >
                            Aman
                        </option>

                        <option
                            value="waspada"
                            {{ request('status') == 'waspada' ? 'selected' : '' }}
                        >
                            Waspada
                        </option>

                        <option
                            value="kritis"
                            {{ request('status') == 'kritis' ? 'selected' : '' }}
                        >
                            Kritis
                        </option>

                        <option
                            value="belum_dihitung"
                            {{ request('status') == 'belum_dihitung' ? 'selected' : '' }}
                        >
                            Belum Dihitung
                        </option>

                        <option
                            value="aset"
                            {{ request('status') == 'aset' ? 'selected' : '' }}
                        >
                            Aset
                        </option>
                    </select>
                </div>

                <button type="submit" class="button">Filter</button>

                <a href="/branch-stocks" class="btn-reset">Reset</a>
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
                    <th>Stok Aktual</th>
                    <th>Safety Stock</th>
                    <th>ROP</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                @forelse($stocks as $stock)

                    <tr>
                        <td>{{ $stocks->firstItem() + $loop->index }}</td>
                        <td>{{ $stock->nama_cabang }}</td>
                        <td>{{ $stock->sku }}</td>
                        <td><strong>{{ $stock->nama_barang }}</strong></td>
                        <td>{{ $stock->jenis }}</td>
                        <td>{{ $stock->kategori }}</td>
                        <td>{{ $stock->satuan ?? '-' }}</td>
                        <td class="stok-number">
                            {{ number_format($stock->stok) }}
                        </td>


                        <td>
                            @if($stock->safety_stock !== null)
                                {{ number_format($stock->safety_stock) }}
                                {{ $stock->satuan }}
                            @else
                                -
                            @endif
                        </td>


                        <td>
                            @if($stock->reorder_point !== null)
                                {{ number_format($stock->reorder_point) }}
                                {{ $stock->satuan }}
                            @else
                                -
                            @endif
                        </td>


                        <td>

                            @if($stock->status_stok === 'Aman')

                                <span class="badge badge-aman">
                                    Aman
                                </span>


                            @elseif($stock->status_stok === 'Waspada')

                                <span class="badge badge-waspada">
                                    Waspada
                                </span>


                            @elseif($stock->status_stok === 'Kritis')

                                <span class="badge badge-kritis">
                                    Kritis
                                </span>


                            @elseif($stock->status_stok === 'Aset')

                                <span class="badge badge-aset">
                                    Aset
                                </span>


                            @else

                                <span class="badge badge-belum">
                                    Belum Dihitung
                                </span>

                            @endif

                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11">Data stok cabang tidak ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="custom-pagination">
        <div class="pagination-info">
            Menampilkan
            <strong>{{ $stocks->firstItem() ?? 0 }}</strong>
            -
            <strong>{{ $stocks->lastItem() ?? 0 }}</strong>
            dari
            <strong>{{ $stocks->total() }}</strong>
            data stok
        </div>

        <div class="pagination-actions">
            @if($stocks->onFirstPage())
                <span class="page-btn disabled">‹ Sebelumnya</span>
            @else
                <a class="page-btn" href="{{ $stocks->previousPageUrl() }}">‹ Sebelumnya</a>
            @endif

            <span class="page-status">
                Halaman {{ $stocks->currentPage() }} dari {{ $stocks->lastPage() }}
            </span>

            @if($stocks->hasMorePages())
                <a class="page-btn" href="{{ $stocks->nextPageUrl() }}">Berikutnya ›</a>
            @else
                <span class="page-btn disabled">Berikutnya ›</span>
            @endif
        </div>
    </div>
</div>
@endsection