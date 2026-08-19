@extends('layouts.app')

@section('content')
    <div class="card">
        <h2>Transaksi Stok</h2>

        <form method="GET" action="/stock-transactions" style="margin-bottom: 20px;">
            <div style="display: grid; grid-template-columns: repeat(6, 1fr); gap: 12px; align-items: end;">
                <div>
                    <label>Tanggal Mulai</label>
                    <input 
                        type="date" 
                        name="tanggal_mulai" 
                        value="{{ request('tanggal_mulai') }}"
                        style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 8px;"
                    >
                </div>

                <div>
                    <label>Tanggal Selesai</label>
                    <input 
                        type="date" 
                        name="tanggal_selesai" 
                        value="{{ request('tanggal_selesai') }}"
                        style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 8px;"
                    >
                </div>

                <div>
                    <label>Cabang</label>
                    <select 
                        name="branch_id"
                        style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 8px;"
                    >
                        <option value="">Semua Cabang</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ request('branch_id') == $branch->id ? 'selected' : '' }}>
                                {{ $branch->nama_cabang }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label>Tipe</label>
                    <select 
                        name="tipe"
                        style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 8px;"
                    >
                        <option value="">Semua Tipe</option>
                        <option value="masuk" {{ request('tipe') == 'masuk' ? 'selected' : '' }}>Masuk</option>
                        <option value="keluar" {{ request('tipe') == 'keluar' ? 'selected' : '' }}>Keluar</option>
                    </select>
                </div>

                <div>
                    <label>Cari Barang / SKU</label>
                    <input 
                        type="text" 
                        name="search" 
                        value="{{ request('search') }}"
                        placeholder="Cari..."
                        style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 8px;"
                    >
                </div>

                <div style="display: flex; gap: 8px;">
                    <button type="submit" class="button">
                        Filter
                    </button>

                    <a href="/stock-transactions" 
                    style="background: #64748b; color: white; padding: 9px 12px; border-radius: 8px; text-decoration: none;">
                        Reset
                    </a>
                </div>
            </div>
        </form>

        <p style="margin-bottom: 12px; color: #64748b;">
            Menampilkan {{ $transactions->firstItem() ?? 0 }} sampai {{ $transactions->lastItem() ?? 0 }}
            dari {{ $transactions->total() }} transaksi.
        </p>

        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>Cabang</th>
                    <th>SKU</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Tipe</th>
                    <th>Jumlah</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $transaction)
                    <tr>
                        <td>{{ $transactions->firstItem() + $loop->index }}</td>
                        <td>{{ \Carbon\Carbon::parse($transaction->tanggal)->format('d-m-Y') }}</td>
                        <td>{{ $transaction->nama_cabang ?? '-' }}</td>
                        <td>{{ $transaction->sku }}</td>
                        <td>{{ $transaction->nama_barang }}</td>
                        <td>{{ $transaction->kategori }}</td>
                        <td>
                            @if($transaction->tipe == 'masuk')
                                <span style="color: green; font-weight: bold;">Masuk</span>
                            @else
                                <span style="color: red; font-weight: bold;">Keluar</span>
                            @endif
                        </td>
                        <td>{{ $transaction->jumlah }}</td>
                        <td>{{ $transaction->keterangan }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">Data transaksi tidak ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="pagination-wrapper">
    <div class="pagination-summary">
        Menampilkan 
        <strong>{{ $transactions->firstItem() ?? 0 }}</strong>
        -
        <strong>{{ $transactions->lastItem() ?? 0 }}</strong>
        dari
        <strong>{{ $transactions->total() }}</strong>
        transaksi
    </div>

        <div class="pagination-nav">
            @if ($transactions->onFirstPage())
                <span class="pagination-btn disabled">‹ Sebelumnya</span>
            @else
                <a class="pagination-btn" href="{{ $transactions->previousPageUrl() }}">‹ Sebelumnya</a>
            @endif

            <span class="pagination-page">
                Halaman {{ $transactions->currentPage() }} dari {{ $transactions->lastPage() }}
            </span>

            @if ($transactions->hasMorePages())
                <a class="pagination-btn" href="{{ $transactions->nextPageUrl() }}">Berikutnya ›</a>
            @else
                <span class="pagination-btn disabled">Berikutnya ›</span>
            @endif
        </div>
    </div>
    </div>
    </div>
@endsection