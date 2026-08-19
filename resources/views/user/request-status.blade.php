@extends('layouts.user')

@section('content')
<style>
    .status-card {
        max-width: 1100px;
        margin: 0 auto;
    }

    .status-header {
        margin-bottom: 20px;
    }

    .status-header h2 {
        margin: 0;
        font-size: 26px;
        color: #111827;
    }

    .status-header p {
        margin: 8px 0 0;
        color: #64748b;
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

    .badge-pending {
        background: #fef3c7;
        color: #92400e;
    }

    .badge-approved {
        background: #dcfce7;
        color: #166534;
    }

    .badge-rejected {
        background: #fee2e2;
        color: #991b1b;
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

    .badge-none {
        background: #e2e8f0;
        color: #475569;
    }

    .success-box {
        background: #dcfce7;
        color: #166534;
        padding: 12px;
        border-radius: 10px;
        margin-bottom: 16px;
    }

    .error-box {
        background: #fee2e2;
        color: #991b1b;
        padding: 12px;
        border-radius: 10px;
        margin-bottom: 16px;
    }

    .small-text {
        font-size: 13px;
        color: #64748b;
    }
</style>

<div class="card status-card">
    <div class="status-header">
        <h2>Status Permintaan Barang</h2>
        <p>Pantau status permintaan barang, proses pengadaan, dan penerimaan barang.</p>
    </div>

    @if(session('success'))
        <div class="success-box">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="error-box">{{ session('error') }}</div>
    @endif

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>Cabang</th>
                    <th>Barang</th>
                    <th>Jumlah</th>
                    <th>Status Permintaan</th>
                    <th>Status Pengadaan</th>
                    <th>Tanggal Dikirim</th>
                    <th>Tanggal Diterima</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($requests as $requestItem)
                    <tr>
                        <td>{{ $loop->iteration }}</td>

                        <td>{{ $requestItem->tanggal_pengajuan ?? '-' }}</td>

                        <td>{{ $requestItem->nama_cabang ?? '-' }}</td>

                        <td>
                            <strong>{{ $requestItem->nama_barang ?? '-' }}</strong><br>
                            <span class="small-text">
                                {{ $requestItem->sku ?? '-' }}
                            </span>
                        </td>

                        <td>
                            {{ number_format($requestItem->jumlah ?? 0) }}
                            {{ $requestItem->satuan ?? '' }}
                        </td>

                        <td>
                            @if($requestItem->status === 'pending')
                                <span class="badge badge-pending">Pending</span>
                            @elseif($requestItem->status === 'approved')
                                <span class="badge badge-approved">Disetujui</span>
                            @elseif($requestItem->status === 'rejected')
                                <span class="badge badge-rejected">Ditolak</span>
                            @else
                                <span class="badge badge-none">{{ $requestItem->status ?? '-' }}</span>
                            @endif
                        </td>

                        <td>
                            @if($requestItem->procurement_status === 'diproses')
                                <span class="badge badge-diproses">Diproses</span>
                            @elseif($requestItem->procurement_status === 'dikirim')
                                <span class="badge badge-dikirim">Dikirim</span>
                            @elseif($requestItem->procurement_status === 'selesai')
                                <span class="badge badge-selesai">Selesai</span>
                            @else
                                <span class="badge badge-none">Belum Ada</span>
                            @endif
                        </td>

                        <td>{{ $requestItem->tanggal_dikirim ?? '-' }}</td>

                        <td>{{ $requestItem->tanggal_diterima ?? '-' }}</td>

                        <td>
                            @if(
                                $requestItem->status === 'approved' &&
                                $requestItem->procurement_status === 'dikirim' &&
                                $requestItem->delivery_status !== 'diterima'
                            )
                                <form action="/user/requests/{{ $requestItem->id }}/receive" method="POST">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="button"
                                        onclick="return confirm('Konfirmasi barang sudah diterima?')"
                                    >
                                        Barang Diterima
                                    </button>
                                </form>
                            @elseif($requestItem->delivery_status === 'diterima' || $requestItem->procurement_status === 'selesai')
                                <span class="badge badge-selesai">Sudah Diterima</span>
                            @elseif($requestItem->status === 'pending')
                                <span class="small-text">Menunggu approval admin</span>
                            @elseif($requestItem->status === 'rejected')
                                <span class="small-text">Permintaan ditolak</span>
                            @else
                                <span class="small-text">Menunggu pengiriman</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10">Belum ada permintaan barang.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection