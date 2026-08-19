@extends('layouts.app')

@section('content')
<style>
    .product-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        margin-bottom: 18px;
    }

    .product-header h2 {
        margin: 0;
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
        grid-template-columns: 2fr 1fr 1fr auto auto;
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
        display: inline-block;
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

    .badge-consumable {
        background: #dcfce7;
        color: #166534;
    }

    .badge-asset {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .money {
        white-space: nowrap;
    }

    .stock-total {
        font-weight: bold;
        color: #0f172a;
    }

    .action-buttons {
        display: flex;
        gap: 6px;
        align-items: center;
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

    @media (max-width: 1000px) {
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
    <div class="product-header">
        <div>
            <h2>Data Barang</h2>
            <p style="margin: 6px 0 0; color: #64748b;">
                Master data barang. Stok ditampilkan sebagai total stok seluruh cabang.
            </p>
        </div>

        <a href="/products/create" class="button">Tambah Barang</a>
    </div>

    @if(session('success'))
        <p class="success">{{ session('success') }}</p>
    @endif

    <div class="filter-box">
        <form method="GET" action="/products">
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
                        @foreach(($categories ?? collect()) as $category)
                            <option value="{{ $category }}" {{ request('kategori') == $category ? 'selected' : '' }}>
                                {{ $category }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="button">Filter</button>

                <a href="/products" class="btn-reset">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Barang</th>
                    <th>SKU</th>
                    <th>Jenis</th>
                    <th>Kategori</th>
                    <th>Satuan</th>
                    <th>Harga</th>
                    <th>Biaya Penyimpanan</th>
                    <th>Total Stok Cabang</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($products as $product)
                    <tr>
                        <td>
                            {{ method_exists($products, 'firstItem') ? $products->firstItem() + $loop->index : $loop->iteration }}
                        </td>

                        <td>
                            <strong>{{ $product->nama_barang }}</strong>
                        </td>

                        <td>{{ $product->sku }}</td>

                        <td>
                            @if($product->jenis === 'Barang Tidak Habis Pakai')
                                <span class="badge badge-asset">{{ $product->jenis }}</span>
                            @else
                                <span class="badge badge-consumable">{{ $product->jenis }}</span>
                            @endif
                        </td>

                        <td>{{ $product->kategori }}</td>

                        <td>{{ $product->satuan ?? '-' }}</td>

                        <td class="money">
                            Rp {{ number_format($product->harga ?? 0, 0, ',', '.') }}
                        </td>

                        <td class="money">
                            Rp {{ number_format($product->biaya_penyimpanan ?? 0, 0, ',', '.') }}
                        </td>

                        <td class="stock-total">
                            {{ number_format($product->total_stok ?? 0) }}
                        </td>

                        <td>
                            <div class="action-buttons">
                                <a href="/products/{{ $product->id }}/edit" class="button">Edit</a>

                                <form action="/products/{{ $product->id }}" method="POST" style="display:inline;">
                                    @csrf
                                    @method('DELETE')

                                    <button
                                        type="submit"
                                        class="button"
                                        style="background:#ef4444;"
                                        onclick="return confirm('Yakin mau hapus barang ini?')"
                                    >
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10">Belum ada data barang</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if(method_exists($products, 'currentPage'))
        <div class="custom-pagination">
            <div class="pagination-info">
                Menampilkan
                <strong>{{ $products->firstItem() ?? 0 }}</strong>
                -
                <strong>{{ $products->lastItem() ?? 0 }}</strong>
                dari
                <strong>{{ $products->total() }}</strong>
                data barang
            </div>

            <div class="pagination-actions">
                @if($products->onFirstPage())
                    <span class="page-btn disabled">‹ Sebelumnya</span>
                @else
                    <a class="page-btn" href="{{ $products->previousPageUrl() }}">‹ Sebelumnya</a>
                @endif

                <span class="page-status">
                    Halaman {{ $products->currentPage() }} dari {{ $products->lastPage() }}
                </span>

                @if($products->hasMorePages())
                    <a class="page-btn" href="{{ $products->nextPageUrl() }}">Berikutnya ›</a>
                @else
                    <span class="page-btn disabled">Berikutnya ›</span>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection