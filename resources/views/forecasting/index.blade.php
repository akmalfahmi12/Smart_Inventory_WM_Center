@extends('layouts.app')

@section('content')
<style>
    .forecast-header {
        margin-bottom: 18px;
    }

    .forecast-header h2 {
        margin: 0;
    }

    .forecast-header p {
        margin: 6px 0 0;
        color: #64748b;
        line-height: 1.6;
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
    grid-template-columns:
        1.2fr 1.8fr 1fr 1fr auto auto;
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
        display: inline-block;
        text-align: center;
    }

    .info-box {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e3a8a;
        padding: 14px;
        border-radius: 12px;
        margin-bottom: 18px;
        line-height: 1.6;
    }

    .summary-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 18px;
    }

    .summary-card {
        background: white;
        border-radius: 14px;
        padding: 18px;
        border-left: 5px solid #2563eb;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
    }

    .summary-card.green {
        border-left-color: #16a34a;
    }

    .summary-card.orange {
        border-left-color: #d97706;
    }

    .summary-card.red {
        border-left-color: #dc2626;
    }

    .summary-label {
        color: #64748b;
        font-size: 14px;
        font-weight: bold;
        margin-bottom: 8px;
    }

    .summary-value {
        font-size: 28px;
        font-weight: 800;
        color: #0f172a;
    }

    .summary-note {
        margin-top: 6px;
        color: #94a3b8;
        font-size: 12px;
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
        white-space: nowrap;
    }

    .badge-good {
        background: #dcfce7;
        color: #166534;
    }

    .badge-medium {
        background: #fef3c7;
        color: #92400e;
    }

    .badge-bad {
        background: #fee2e2;
        color: #991b1b;
    }

    .badge-muted {
        background: #e2e8f0;
        color: #475569;
    }

    .actual {
        font-weight: bold;
        color: #0f172a;
    }

    .forecast {
        font-weight: bold;
        color: #2563eb;
    }

    .error-plus {
        font-weight: bold;
        color: #16a34a;
    }

    .error-minus {
        font-weight: bold;
        color: #dc2626;
    }

    .mase {
    font-weight: bold;
    color: #d97706;
    }

    .empty-state {
        padding: 24px;
        text-align: center;
        color: #64748b;
        background: #f8fafc;
        border-radius: 12px;
        border: 1px dashed #cbd5e1;
    }

    @media (max-width: 1200px) {
        .filter-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .summary-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 700px) {
        .filter-grid {
            grid-template-columns: 1fr;
        }

        .summary-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="card">
    <div class="forecast-header">
        @if($selectedProduct && $forecastMethod)
            Peramalan kebutuhan barang berdasarkan histori penggunaan barang keluar.
            Metode dipilih otomatis berdasarkan pola permintaan.

            <strong>
                {{ $forecastMethod }}
            </strong>

            digunakan karena pola permintaan barang ini adalah

            <strong>
                {{ ucfirst($demandPattern) }}
            </strong>.
        @else
            Peramalan kebutuhan barang berdasarkan histori penggunaan barang keluar.
            Sistem memilih metode SES atau SBA secara otomatis berdasarkan
            klasifikasi pola permintaan.
        @endif
    </div>

    <div class="filter-box">
        <form method="GET" action="{{ route('forecasting.index') }}">
            <div class="filter-grid">
                <div class="filter-group">
                    <label>Cabang</label>
                    <select name="branch_id" required>
                        <option value="">Pilih Cabang</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ request('branch_id') == $branch->id ? 'selected' : '' }}>
                                {{ $branch->nama_cabang }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-group">
                    <label>Barang</label>
                    <select name="product_id">
                        <option value="">Semua Barang</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}" {{ request('product_id') == $product->id ? 'selected' : '' }}>
                                {{ $product->nama_barang }} - {{ $product->sku }}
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

                <button type="submit" class="button">Hitung</button>

                <a href="{{ route('forecasting.index') }}" class="btn-reset">Reset</a>
            </div>
        </form>
    </div>

    <div class="info-box">
        @if($forecastMethod === 'SES')

            <strong>Metode SES:</strong>

        Forecast = α × Aktual + (1 - α) × Forecast sebelumnya.

        @if($selectedProduct && $alpha !== null)
            Alpha optimal hasil kalibrasi:
            <strong>{{ $alpha }}</strong>.
        @endif

        @elseif($forecastMethod === 'SBA')

            <strong>Metode SBA:</strong>

            Forecast = (1 - α / 2) × estimasi demand / estimasi interval.

            @if($selectedProduct && $alpha !== null)
                Alpha optimal hasil kalibrasi:
                <strong>{{ $alpha }}</strong>.
            @endif

        @else

            Sistem akan memilih metode forecasting secara otomatis
            berdasarkan klasifikasi ADI dan CV².

        @endif
    </div>

    @if(!request('branch_id'))
        <div class="empty-state">
            Pilih cabang terlebih dahulu untuk melihat rekap forecasting.
        </div>
    @elseif(request('branch_id') && !request('product_id'))
        <div style="margin-bottom: 18px;">
            <strong>Cabang:</strong> {{ $selectedBranch->nama_cabang ?? '-' }}<br>
            <span style="color:#64748b;">
                Mode: Rekap forecasting otomatis berdasarkan klasifikasi pola permintaan.
            </span>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>SKU</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Total Penggunaan</th>
                        <th>Bulan Aktif</th>
                        <th>Pola Demand</th>
                        <th>Metode</th>
                        <th>Alpha Optimal</th>
                        <th>Prediksi Bulan Berikutnya</th>
                        <th>Pembulatan</th>
                        <th>MASE</th>
                        <th>Akurasi</th>
                        <th>Detail</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($summaryRows as $row)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $row->sku }}</td>
                            <td><strong>{{ $row->nama_barang }}</strong></td>
                            <td>{{ $row->kategori }}</td>
                            <td class="actual">
                                {{ number_format($row->total_penggunaan) }} {{ $row->satuan }}
                            </td>
                            <td>{{ $row->bulan_aktif }}</td>
                            <td>
                                {{ ucfirst($row->demand_pattern) }}
                            </td>
                            <td>
                                <strong>{{ $row->forecast_method }}</strong>
                            </td>
                            <td>
                                {{ $row->alpha !== null
                                    ? number_format($row->alpha, 1)
                                    : '-'
                                }}
                            </td>
                            <td class="forecast">
                                {{ $row->next_forecast !== null ? number_format($row->next_forecast, 2, ',', '.') . ' ' . $row->satuan : '-' }}
                            </td>
                            <td class="forecast">
                                {{ $row->next_forecast_rounded !== null ? number_format($row->next_forecast_rounded) . ' ' . $row->satuan : '-' }}
                            </td>
                            <td class="mase">
                                {{ $row->mase !== null ? number_format($row->mase, 4, ',', '.') : '-' }}
                            <td>
                                @if($row->status_akurasi === 'Lebih Baik dari Naive')

                                    <span class="badge badge-good">
                                        {{ $row->status_akurasi }}
                                    </span>

                                @elseif($row->status_akurasi === 'Setara dengan Naive')

                                    <span class="badge badge-medium">
                                        {{ $row->status_akurasi }}
                                    </span>

                                @elseif($row->status_akurasi === 'Data belum cukup')

                                    <span class="badge badge-muted">
                                        {{ $row->status_akurasi }}
                                    </span>

                                @else

                                    <span class="badge badge-bad">
                                        {{ $row->status_akurasi }}
                                    </span>

                                @endif
                            </td>
                            <td>
                                <a
                                    href="{{ route('forecasting.index', array_merge(request()->query(), ['product_id' => $row->product_id])) }}"
                                    class="button"
                                >
                                    Lihat Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11">Data penggunaan tidak ditemukan atau belum cukup untuk dihitung.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @else
        <div class="summary-grid">
            <div class="summary-card">
                <div class="summary-label">Cabang</div>
                <div class="summary-value" style="font-size: 22px;">
                    {{ $selectedBranch->nama_cabang ?? '-' }}
                </div>
                <div class="summary-note">Lokasi data penggunaan</div>
            </div>

            {{-- CARD PREDIKSI BULAN BERIKUTNYA --}}
<div class="summary-card green">

    <div class="summary-label">
        Prediksi Bulan Berikutnya
    </div>

    <div class="summary-value">
        {{ $nextForecast !== null
            ? number_format($nextForecast, 2, ',', '.')
            : '-'
        }}
    </div>

    <div class="summary-note">

        @if($nextPeriod)

            Untuk periode {{ $nextPeriod }}

        @else

            Data belum cukup

        @endif

        @if($nextForecastRounded !== null)

            <br>

            Rekomendasi pembulatan:
            {{ number_format($nextForecastRounded) }}

        @endif

    </div>

</div>


        {{-- CARD ALPHA OPTIMAL --}}
        <div class="summary-card">

            <div class="summary-label">
                Alpha Optimal
            </div>

            <div class="summary-value">
                {{ $alpha !== null
                    ? number_format($alpha, 1)
                    : '-'
                }}
            </div>

            <div class="summary-note">

                @if($alpha !== null)

                    Dipilih berdasarkan MASE terkecil

                @else

                    Alpha belum dapat ditentukan

                @endif

            </div>

        </div>


        {{-- CARD MASE --}}
        <div class="summary-card orange">

            <div class="summary-label">
                MASE
            </div>

            <div class="summary-value">
                {{ $mase !== null
                    ? number_format($mase, 4, ',', '.')
                    : '-'
                }}
            </div>

            <div class="summary-note">

                @if($mase === null)

                    Data belum cukup untuk menghitung MASE

                @elseif($mase < 1)

                    Lebih baik dibandingkan metode naive

                @elseif($mase == 1)

                    Setara dengan metode naive

                @else

                    Lebih buruk dibandingkan metode naive

                @endif

            </div>

        </div>

                </div>

            </div>
            </div>
        </div>

        <div style="margin-bottom: 18px;">
            <strong>Barang:</strong>
            {{ $selectedProduct->nama_barang ?? '-' }}
            <span style="color:#64748b;">
                — {{ $selectedProduct->sku ?? '-' }}
            </span>

            <br>

            <a href="{{ route('forecasting.index', request()->except('product_id')) }}" style="color:#2563eb; font-weight:bold;">
                ← Kembali ke rekap semua barang
            </a>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Periode</th>
                        <th>Aktual Penggunaan</th>
                        <th>Forecast {{ $forecastMethod ?? '' }}</th>
                        <th>Error</th>
                        <th>Estimasi Demand</th>
                        @if($forecastMethod === 'SBA')
                            <th>Estimasi Interval</th>
                        @endif
                    </tr>
                </thead>

                <tbody>
                    @forelse($detailRows as $row)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $row->nama_periode }}</td>
                            <td class="actual">{{ number_format($row->aktual) }}</td>
                            <td class="forecast">
                                {{ $row->forecast !== null ? number_format($row->forecast, 2, ',', '.') : '-' }}
                            </td>
                            <td>
                                @if($row->error === null)
                                    -
                                @elseif($row->error >= 0)
                                    <span class="error-plus">{{ number_format($row->error, 2, ',', '.') }}</span>
                                @else
                                    <span class="error-minus">{{ number_format($row->error, 2, ',', '.') }}</span>
                                @endif
                            </td>
                            <td>
                                {{ $row->demand_estimate !== null ? number_format($row->demand_estimate, 2, ',', '.') : '-' }}
                            </td>
                            @if($forecastMethod === 'SBA')
                                <td>
                                    {{ $row->interval_estimate ?? '-' }}
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $forecastMethod === 'SBA' ? 7 : 6 }}">
                                Data penggunaan tidak ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection