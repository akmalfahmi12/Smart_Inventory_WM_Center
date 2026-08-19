@extends('layouts.app')

@section('content')

<style>
    .page-header {
        margin-bottom: 20px;
    }

    .page-header h2 {
        margin: 0;
    }

    .page-header p {
        color: #64748b;
        margin-top: 6px;
    }

    .filter-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 18px;
        margin-bottom: 20px;
    }

    .filter-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr) auto;
        gap: 12px;
        align-items: end;
    }

    .filter-group label {
        display: block;
        margin-bottom: 6px;
        font-weight: bold;
        font-size: 13px;
        color: #334155;
    }

    .filter-group select,
    .filter-group input {
        width: 100%;
        padding: 10px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
    }

    .summary-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 15px;
        margin-bottom: 20px;
    }

    .summary-card {
        background: white;
        border-radius: 12px;
        padding: 16px;
        border-left: 5px solid #2563eb;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    }

    .summary-card h4 {
        margin: 0 0 7px;
        color: #64748b;
        font-size: 13px;
    }

    .summary-card .value {
        font-size: 24px;
        font-weight: bold;
        color: #1e293b;
    }

    .badge {
        display: inline-block;
        padding: 6px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: bold;
    }

    .badge-smooth {
        background: #dcfce7;
        color: #166534;
    }

    .badge-intermittent {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .badge-erratic {
        background: #fef3c7;
        color: #92400e;
    }

    .badge-lumpy {
        background: #fee2e2;
        color: #991b1b;
    }

    .badge-method {
        background: #ede9fe;
        color: #6d28d9;
    }

    .table-wrapper {
        overflow-x: auto;
    }

    @media(max-width: 1000px) {
        .filter-grid,
        .summary-grid {
            grid-template-columns: 1fr 1fr;
        }
    }

    @media(max-width: 600px) {
        .filter-grid,
        .summary-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="card">

    <div class="page-header">
        <h2>Klasifikasi Pola Permintaan</h2>

        <p>
            Menghitung Average Demand Interval (ADI) dan
            Coefficient of Variation Squared (CV²)
            berdasarkan histori pemakaian barang.
        </p>
    </div>

    {{-- FILTER --}}
    <div class="filter-box">

        <form method="GET"
              action="{{ route('demand-classification.index') }}">

            <div class="filter-grid">

                <div class="filter-group">
                    <label>Cabang</label>

                    <select name="branch_id"
                            onchange="this.form.submit()"
                            required>

                        <option value="">
                            Pilih Cabang
                        </option>

                        @foreach($branches as $branch)

                            <option value="{{ $branch->id }}"
                                {{ $branchId == $branch->id ? 'selected' : '' }}>

                                {{ $branch->nama_cabang }}

                            </option>

                        @endforeach

                    </select>
                </div>


                <div class="filter-group">
                    <label>Barang</label>

                    <select name="product_id"
                            {{ !$branchId ? 'disabled' : '' }}>

                        <option value="">
                            Pilih Barang
                        </option>

                        @foreach($products as $product)

                            <option value="{{ $product->id }}"
                                {{ $productId == $product->id ? 'selected' : '' }}>

                                {{ $product->nama_barang }}
                                @if($product->sku)
                                    - {{ $product->sku }}
                                @endif

                            </option>

                        @endforeach

                    </select>
                </div>


                <div class="filter-group">
                    <label>Tanggal Mulai</label>

                    <input
                        type="date"
                        name="tanggal_mulai"
                        value="{{ $tanggalMulai }}"
                        required
                    >
                </div>


                <div class="filter-group">
                    <label>Tanggal Selesai</label>

                    <input
                        type="date"
                        name="tanggal_selesai"
                        value="{{ $tanggalSelesai }}"
                        required
                    >
                </div>


                <div>
                    <button
                        type="submit"
                        class="button"
                        {{ !$branchId ? 'disabled' : '' }}
                    >
                        Hitung
                    </button>
                </div>

            </div>

        </form>

    </div>


    {{-- HASIL --}}
    @if($result)

        <div class="summary-grid">

            <div class="summary-card">
                <h4>Total Periode</h4>

                <div class="value">
                    {{ $result['total_periods'] }}
                </div>

                <small>Bulan</small>
            </div>


            <div class="summary-card">
                <h4>Periode Ada Demand</h4>

                <div class="value">
                    {{ $result['demand_periods'] }}
                </div>

                <small>Bulan</small>
            </div>


            <div class="summary-card">
                <h4>ADI</h4>

                <div class="value">
                    {{ number_format($result['adi'], 4) }}
                </div>
            </div>


            <div class="summary-card">
                <h4>CV²</h4>

                <div class="value">
                    {{ number_format($result['cv2'], 4) }}
                </div>
            </div>

        </div>


        <div style="margin-bottom: 20px;">

            <strong>Pola Permintaan:</strong>

            @if($result['demand_pattern'])

                <span class="badge badge-{{ $result['demand_pattern'] }}">
                    {{ ucfirst($result['demand_pattern']) }}
                </span>

            @else

                <span class="badge">
                    Tidak dapat diklasifikasikan
                </span>

            @endif


            &nbsp;&nbsp;


            <strong>Metode Forecasting:</strong>

            @if($result['forecast_method'])

                <span class="badge badge-method">
                    {{ $result['forecast_method'] }}
                </span>

            @else

                -
            @endif

        </div>


        <h3>Histori Demand per Bulan</h3>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Periode</th>
                        <th>Demand</th>
                        <th>Status Demand</th>
                    </tr>
                </thead>

                <tbody>

                    @foreach($monthlyData as $index => $data)

                        <tr>

                            <td>
                                {{ $index + 1 }}
                            </td>

                            <td>
                                {{ $data['nama_periode'] }}
                            </td>

                            <td>
                                {{ $data['demand'] }}
                            </td>

                            <td>

                                @if($data['demand'] > 0)

                                    <span style="color: green; font-weight:bold;">
                                        Ada Demand
                                    </span>

                                @else

                                    <span style="color: #dc2626; font-weight:bold;">
                                        Tidak Ada Demand
                                    </span>

                                @endif

                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>

    @elseif($branchId && $productId)

        <p>
            Data belum dapat dihitung.
        </p>

    @else

        <div style="
            background:#f8fafc;
            border:1px dashed #cbd5e1;
            padding:20px;
            border-radius:10px;
            color:#64748b;
        ">

            Pilih cabang dan barang terlebih dahulu untuk melihat
            hasil klasifikasi pola permintaan.

        </div>

    @endif

</div>

@endsection