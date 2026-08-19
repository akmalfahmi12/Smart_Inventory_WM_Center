@extends('layouts.app')

@section('content')

<style>
    .notif-header {
        margin-bottom: 20px;
    }

    .notif-header h2 {
        margin: 0;
        color: #1e293b;
    }

    .notif-header p {
        margin: 6px 0 0;
        color: #64748b;
    }

    .summary-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 20px;
    }

    .summary-card {
        background: #ffffff;
        border-radius: 14px;
        padding: 18px;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
    }

    .summary-label {
        font-size: 13px;
        color: #64748b;
        margin-bottom: 8px;
    }

    .summary-value {
        font-size: 28px;
        font-weight: 700;
        color: #1e293b;
    }

    .summary-card.total {
        border-left: 5px solid #2563eb;
    }

    .summary-card.waspada {
        border-left: 5px solid #f59e0b;
    }

    .summary-card.kritis {
        border-left: 5px solid #dc2626;
    }

    .info-box {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e3a8a;
        padding: 14px 16px;
        border-radius: 12px;
        margin-bottom: 20px;
        line-height: 1.6;
    }

    .table-wrapper {
        background: #ffffff;
        border-radius: 14px;
        overflow-x: auto;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
    }

    .notif-table {
        width: 100%;
        border-collapse: collapse;
    }

    .notif-table th {
        background: #f8fafc;
        padding: 13px 12px;
        text-align: left;
        font-size: 13px;
        color: #475569;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }

    .notif-table td {
        padding: 13px 12px;
        border-bottom: 1px solid #f1f5f9;
        color: #334155;
        vertical-align: middle;
    }

    .notif-table tr:last-child td {
        border-bottom: none;
    }

    .product-name {
        font-weight: 700;
        color: #1e293b;
    }

    .sku {
        margin-top: 4px;
        font-size: 12px;
        color: #94a3b8;
    }

    .badge {
        display: inline-block;
        padding: 6px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
    }

    .badge-waspada {
        background: #fef3c7;
        color: #92400e;
    }

    .badge-kritis {
        background: #fee2e2;
        color: #991b1b;
    }

    .eoq-value {
        font-weight: 700;
        color: #2563eb;
    }

    .empty-state {
        padding: 45px 20px;
        text-align: center;
        color: #64748b;
    }

    .empty-title {
        font-size: 18px;
        font-weight: 700;
        color: #334155;
        margin-bottom: 6px;
    }

    @media (max-width: 800px) {
        .summary-grid {
            grid-template-columns: 1fr;
        }
    }
</style>


<div class="notif-header">
    <h2>Notifikasi Pengadaan</h2>

    <p>
        Daftar barang yang telah mencapai status Waspada atau Kritis
        berdasarkan Safety Stock dan Reorder Point.
    </p>
</div>


<div class="summary-grid">

    <div class="summary-card total">
        <div class="summary-label">
            Total Notifikasi Aktif
        </div>

        <div class="summary-value">
            {{ $totalNotifikasi }}
        </div>
    </div>


    <div class="summary-card waspada">
        <div class="summary-label">
            Stok Waspada
        </div>

        <div class="summary-value">
            {{ $totalWaspada }}
        </div>
    </div>


    <div class="summary-card kritis">
        <div class="summary-label">
            Stok Kritis
        </div>

        <div class="summary-value">
            {{ $totalKritis }}
        </div>
    </div>

</div>


<div class="info-box">
    <strong>Informasi:</strong>

    Barang akan otomatis muncul pada halaman ini ketika stok aktual
    telah mencapai atau berada di bawah Reorder Point (ROP).

    Rekomendasi jumlah pengadaan menggunakan hasil
    Economic Order Quantity (EOQ) periode terbaru.
</div>


<div class="table-wrapper">

    @if($notifications->isEmpty())

        <div class="empty-state">

            <div class="empty-title">
                Tidak Ada Notifikasi Pengadaan
            </div>

            <div>
                Saat ini tidak terdapat barang dengan status
                Waspada maupun Kritis.
            </div>

        </div>

    @else

        <table class="notif-table">

            <thead>
                <tr>
                    <th>No</th>
                    <th>Cabang</th>
                    <th>Barang</th>
                    <th>Stok</th>
                    <th>Safety Stock</th>
                    <th>ROP</th>
                    <th>EOQ</th>
                    <th>Lead Time</th>
                    <th>Periode</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                @foreach($notifications as $item)

                    <tr>

                        <td>
                            {{ $loop->iteration }}
                        </td>


                        <td>
                            {{ $item->nama_cabang }}
                        </td>


                        <td>
                            <div class="product-name">
                                {{ $item->nama_barang }}
                            </div>

                            <div class="sku">
                                {{ $item->sku }}
                            </div>
                        </td>


                        <td>
                            <strong>
                                {{ number_format($item->stok, 0, ',', '.') }}
                            </strong>

                            {{ $item->satuan }}
                        </td>


                        <td>
                            {{ number_format($item->safety_stock, 0, ',', '.') }}
                        </td>


                        <td>
                            {{ number_format($item->reorder_point, 0, ',', '.') }}
                        </td>


                        <td>
                            <span class="eoq-value">
                                {{ number_format($item->eoq_result, 0, ',', '.') }}
                                {{ $item->satuan }}
                            </span>
                        </td>


                        <td>
                            {{ $item->lead_time !== null
                                ? number_format($item->lead_time, 0, ',', '.') . ' hari'
                                : '-'
                            }}
                        </td>


                        <td>
                            {{ $item->periode ?? '-' }}
                        </td>


                        <td>

                            @if($item->status_stok === 'Kritis')

                                <span class="badge badge-kritis">
                                    Kritis
                                </span>

                            @elseif($item->status_stok === 'Waspada')

                                <span class="badge badge-waspada">
                                    Waspada
                                </span>

                            @endif

                        </td>

                    </tr>

                @endforeach

            </tbody>

        </table>

    @endif

</div>

@endsection