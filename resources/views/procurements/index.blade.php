@extends('layouts.app')

@section('content')
<style>
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        margin-bottom: 18px;
    }

    .page-header h2 {
        margin: 0;
    }

    .page-header p {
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

    .badge-diproses {
        background: #fef3c7;
        color: #92400e;
    }

    .badge-dikirim {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .badge-selesai {
        background: #dcfce7;
        color: #166534;
    }

    .badge-dibatalkan {
        background: #fee2e2;
        color: #991b1b;
    }

    .status-form {
        display: flex;
        gap: 6px;
        align-items: center;
    }

    .status-form select {
        padding: 8px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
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
    <div class="page-header">
        <div>
            <h2>Pengadaan</h2>
            <p>
                Data pengadaan otomatis dari permintaan user yang sudah disetujui admin.
            </p>
        </div>
    </div>

    @if(session('success'))
        <p class="success">{{ session('success') }}</p>
    @endif

    @if(session('error'))
    <p style="color:red;">
        {{ session('error') }}
    </p>
    @endif

    {{-- ========================================================= --}}
    {{-- PERMINTAAN YANG SIAP DIPROSES MENJADI PENGADAAN --}}
    {{-- ========================================================= --}}

    <div style="
        background:#f8fafc;
        border:1px solid #e2e8f0;
        border-radius:14px;
        padding:18px;
        margin-bottom:22px;
    ">

        <div style="margin-bottom:14px;">
            <h3 style="margin:0 0 5px;">
                Siap Diproses
                ({{ $readyRequests->count() }})
            </h3>

            <p style="margin:0; color:#64748b;">
                Permintaan yang sudah disetujui dan belum dibuat menjadi pengadaan.
            </p>
        </div>


        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Cabang</th>
                        <th>Sumber</th>
                        <th>Pengaju</th>
                        <th>Barang</th>
                        <th>Jumlah</th>
                        <th>Aksi</th>
                    </tr>
                </thead>


                <tbody>

                    @forelse($readyRequests as $readyRequest)

                        <tr>

                            <td>
                                {{ $loop->iteration }}
                            </td>


                            <td>
                                {{ $readyRequest->tanggal_pengajuan }}
                            </td>


                            <td>
                                {{ $readyRequest->branch->nama_cabang ?? '-' }}
                            </td>


                            <td>

                                @if($readyRequest->source === 'system')

                                    <span style="
                                        display:inline-block;
                                        padding:5px 9px;
                                        border-radius:999px;
                                        background:#dbeafe;
                                        color:#1d4ed8;
                                        font-size:12px;
                                        font-weight:bold;
                                    ">
                                        Sistem
                                    </span>

                                @else

                                    <span style="
                                        display:inline-block;
                                        padding:5px 9px;
                                        border-radius:999px;
                                        background:#f1f5f9;
                                        color:#475569;
                                        font-size:12px;
                                        font-weight:bold;
                                    ">
                                        Cabang
                                    </span>

                                @endif

                            </td>


                            <td>

                                @if($readyRequest->source === 'system')

                                    -

                                @else

                                    {{ $readyRequest->user->name ?? '-' }}

                                @endif

                            </td>


                            <td>

                                <strong>
                                    {{ $readyRequest->product->nama_barang ?? '-' }}
                                </strong>

                                @if($readyRequest->product)

                                    <br>

                                    <small style="color:#64748b;">
                                        {{ $readyRequest->product->sku }}
                                    </small>

                                @endif

                            </td>


                            <td>

                                {{ number_format(
                                    $readyRequest->jumlah,
                                    0,
                                    ',',
                                    '.'
                                ) }}

                                {{ $readyRequest->product->satuan ?? '' }}

                            </td>


                            <td>

                                <form
                                    action="{{ route('procurements.process', $readyRequest->id) }}"
                                    method="POST"
                                    style="display:inline;"
                                >
                                    @csrf

                                    <button
                                        type="submit"
                                        class="button"
                                        onclick="return confirm('Proses permintaan ini menjadi pengadaan?')"
                                    >
                                        Proses Pengadaan
                                    </button>
                                </form>

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="8" style="
                                text-align:center;
                                padding:20px;
                                color:#64748b;
                            ">
                                Belum ada permintaan yang siap diproses.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

    <div class="filter-box">
        <form method="GET" action="/procurements">
            <div class="filter-grid">
                <div class="filter-group">
                    <label>Cari Barang / SKU / User</label>
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari barang, SKU, atau user..."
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
                    <label>Status</label>
                    <select name="status">
                        <option value="">Semua Status</option>
                        <option value="diproses" {{ request('status') == 'diproses' ? 'selected' : '' }}>Diproses</option>
                        <option value="dikirim" {{ request('status') == 'dikirim' ? 'selected' : '' }}>Dikirim</option>
                        <option value="selesai" {{ request('status') == 'selesai' ? 'selected' : '' }}>Selesai</option>
                        <option value="dibatalkan" {{ request('status') == 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                    </select>
                </div>

                <button type="submit" class="button">Filter</button>

                <a href="/procurements" class="btn-reset">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>Cabang</th>
                    <th>User</th>
                    <th>Barang</th>
                    <th>Jumlah</th>
                    <th>Sumber</th>
                    <th>Status</th>
                    <th>Tanggal Dikirim</th>
                    <th>Tanggal Diterima</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($procurements as $procurement)
                    <tr>
                        <td>{{ $procurements->firstItem() + $loop->index }}</td>
                        <td>{{ $procurement->tanggal_pengadaan ?? $procurement->created_at->format('Y-m-d') }}</td>
                        <td>{{ $procurement->nama_cabang }}</td>
                        <td>{{ $procurement->user_name ?? '-' }}</td>
                        <td>
                            <strong>{{ $procurement->nama_barang }}</strong><br>
                            <small style="color:#64748b;">
                                {{ $procurement->sku }} · {{ $procurement->kategori }}
                            </small>
                        </td>
                        <td>{{ number_format($procurement->jumlah) }} {{ $procurement->satuan }}</td>
                        <td>{{ $procurement->sumber }}</td>
                        <td>
                            <span class="badge badge-{{ $procurement->status }}">
                                {{ ucfirst($procurement->status) }}
                            </span>
                        </td>
                        <td>{{ $procurement->tanggal_dikirim ?? '-' }}</td>
                        <td>{{ $procurement->tanggal_diterima ?? '-' }}</td>
                        <td>
                            <form action="/procurements/{{ $procurement->id }}/status" method="POST" class="status-form">
                                @csrf

                                <select name="status">
                                    <option value="diproses" {{ $procurement->status == 'diproses' ? 'selected' : '' }}>Diproses</option>
                                    <option value="dikirim" {{ $procurement->status == 'dikirim' ? 'selected' : '' }}>Dikirim</option>
                                    <option value="selesai" {{ $procurement->status == 'selesai' ? 'selected' : '' }}>Selesai</option>
                                    <option value="dibatalkan" {{ $procurement->status == 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                                </select>

                                <button type="submit" class="button">
                                    Update
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11">Belum ada data pengadaan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="custom-pagination">
        <div class="pagination-info">
            Menampilkan
            <strong>{{ $procurements->firstItem() ?? 0 }}</strong>
            -
            <strong>{{ $procurements->lastItem() ?? 0 }}</strong>
            dari
            <strong>{{ $procurements->total() }}</strong>
            data pengadaan
        </div>

        <div class="pagination-actions">
            @if($procurements->onFirstPage())
                <span class="page-btn disabled">‹ Sebelumnya</span>
            @else
                <a class="page-btn" href="{{ $procurements->previousPageUrl() }}">‹ Sebelumnya</a>
            @endif

            <span class="page-status">
                Halaman {{ $procurements->currentPage() }} dari {{ $procurements->lastPage() }}
            </span>

            @if($procurements->hasMorePages())
                <a class="page-btn" href="{{ $procurements->nextPageUrl() }}">Berikutnya ›</a>
            @else
                <span class="page-btn disabled">Berikutnya ›</span>
            @endif
        </div>
    </div>
</div>
@endsection