@extends('layouts.app')

@section('content')
<style>
    :root {
        --ga-text: #0f172a;
        --ga-muted: #64748b;
        --ga-soft: #f8fafc;
        --ga-border: #e2e8f0;
        --ga-blue: #2563eb;
    }

    .dashboard-header {
        margin-bottom: 18px;
    }

    .dashboard-header h2 {
        margin: 0 0 6px;
        font-size: 26px;
        color: var(--ga-text);
    }

    .dashboard-header p {
        margin: 0;
        color: var(--ga-muted);
        line-height: 1.5;
    }

    .filter-card,
    .dashboard-card,
    .ga-summary-panel,
    .ga-request-panel {
        background: #fff;
        border-radius: 16px;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
    }

    .filter-card {
        padding: 16px 18px;
        margin-bottom: 20px;
    }

    .filter-card h3,
    .dashboard-card h3,
    .ga-panel-title h3 {
        margin: 0;
        color: var(--ga-text);
    }

    .filter-card h3 {
        margin-bottom: 13px;
        font-size: 16px;
    }

    .filter-grid {
        display: grid;
        grid-template-columns: minmax(160px, 1.1fr) minmax(180px, 1.1fr) minmax(145px, .9fr) minmax(145px, .9fr) auto;
        gap: 12px;
        align-items: end;
    }

    .filter-group {
        min-width: 0;
    }

    .filter-group label {
        display: block;
        margin-bottom: 6px;
        font-size: 12px;
        font-weight: 700;
        color: #475569;
    }

    .filter-group input,
    .filter-group select {
        width: 100%;
        height: 38px;
        box-sizing: border-box;
        padding: 0 11px;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        background: #fff;
        color: var(--ga-text);
        font-size: 13px;
        outline: none;
        transition: border-color .2s ease, box-shadow .2s ease;
    }

    .filter-group input:focus,
    .filter-group select:focus {
        border-color: var(--ga-blue);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .10);
    }

    .filter-actions {
        display: flex;
        gap: 8px;
        align-items: center;
        white-space: nowrap;
    }

    .btn-filter {
        height: 38px;
        min-width: 76px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 14px;
        border: 1px solid transparent;
        border-radius: 9px;
        background: var(--ga-blue);
        color: #fff;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
    }

    .btn-filter:hover {
        background: #1d4ed8;
    }

    .btn-reset {
        background: #f1f5f9;
        border-color: #cbd5e1;
        color: #475569;
    }

    .btn-reset:hover {
        background: #e2e8f0;
    }

    .ga-overview-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 20px;
        margin-bottom: 20px;
        align-items: start;
    }

    .ga-summary-panel,
    .ga-request-panel {
        padding: 20px;
        min-width: 0;
    }

    .ga-panel-title {
        margin-bottom: 16px;
    }

    .ga-panel-title h3 {
        margin-bottom: 5px;
        font-size: 18px;
    }

    .ga-panel-title p,
    .section-header p {
        margin: 0;
        color: var(--ga-muted);
        font-size: 13px;
        line-height: 1.45;
    }

    .ga-mini-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .ga-mini-stat,
    .forecast-stat,
    .procurement-stat {
        min-width: 0;
        border: 1px solid var(--ga-border);
        border-radius: 13px;
        background: var(--ga-soft);
        padding: 15px;
    }

    .ga-mini-label,
    .forecast-stat-label,
    .procurement-stat-label {
        margin-bottom: 7px;
        color: var(--ga-muted);
        font-size: 12px;
        font-weight: 700;
    }

    .ga-mini-value,
    .forecast-stat-value,
    .procurement-stat-value {
        color: var(--ga-text);
        font-size: 26px;
        font-weight: 800;
        line-height: 1;
    }

    .ga-mini-note,
    .forecast-stat-note,
    .procurement-stat-note {
        margin-top: 7px;
        color: #94a3b8;
        font-size: 11px;
        line-height: 1.35;
    }

    .ga-request-section + .ga-request-section {
        margin-top: 16px;
        padding-top: 16px;
        border-top: 1px solid var(--ga-border);
    }

    .ga-request-section-header,
    .ga-request-top,
    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
    }

    .ga-request-section-header {
        align-items: center;
        margin-bottom: 8px;
    }

    .ga-request-section-header h4 {
        margin: 0;
        color: var(--ga-text);
        font-size: 14px;
    }

    .ga-request-count {
        padding: 4px 8px;
        border-radius: 999px;
        background: #f1f5f9;
        color: #475569;
        font-size: 11px;
        font-weight: 800;
    }

    .ga-request-item {
        padding: 10px 0;
        border-bottom: 1px solid #f1f5f9;
    }

    .ga-request-item:last-child {
        border-bottom: 0;
    }

    .ga-request-name {
        color: var(--ga-text);
        font-size: 13px;
        font-weight: 800;
    }

    .ga-request-meta {
        margin-top: 3px;
        color: var(--ga-muted);
        font-size: 12px;
        line-height: 1.45;
    }

    .ga-request-metrics {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        margin-top: 7px;
    }

    .ga-request-chip {
        padding: 4px 7px;
        border: 1px solid var(--ga-border);
        border-radius: 7px;
        background: #f1f5f9;
        color: #475569;
        font-size: 11px;
        font-weight: 700;
    }

    .ga-request-footer {
        display: flex;
        justify-content: flex-end;
        margin-top: 14px;
    }

    .ga-request-link {
        color: var(--ga-blue);
        font-size: 13px;
        font-weight: 800;
        text-decoration: none;
    }

    .dashboard-card {
        padding: 20px;
        margin-bottom: 20px;
        min-width: 0;
    }

    .dashboard-card h3 {
        margin-bottom: 14px;
        font-size: 18px;
    }

    .section-header {
        margin-bottom: 16px;
    }

    .section-header h3 {
        margin: 0 0 5px;
    }

    .table-responsive {
        width: 100%;
        overflow-x: auto;
    }

    .dashboard-table {
        width: 100%;
        border-collapse: collapse;
    }

    .dashboard-table th,
    .dashboard-table td {
        padding: 11px 10px;
        border-bottom: 1px solid var(--ga-border);
        text-align: left;
        white-space: nowrap;
        font-size: 13px;
    }

    .dashboard-table th {
        background: var(--ga-soft);
        color: #334155;
        font-weight: 800;
    }

    .dashboard-table tr:hover td {
        background: #f8fafc;
    }

    .badge {
        display: inline-block;
        padding: 5px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 800;
        white-space: nowrap;
    }

    .badge-success { background: #dcfce7; color: #166534; }
    .badge-warning { background: #fef3c7; color: #92400e; }
    .badge-danger  { background: #fee2e2; color: #991b1b; }
    .badge-info    { background: #dbeafe; color: #1d4ed8; }
    .badge-muted   { background: #e2e8f0; color: #475569; }

    .empty-state {
        padding: 18px;
        text-align: center;
        color: var(--ga-muted);
        font-size: 13px;
    }

    /* Area utama memakai dua kolom independen supaya card tidak saling mengunci tinggi. */
    .ga-main-columns {
        display: grid;
        grid-template-columns: minmax(0, 1.62fr) minmax(360px, .78fr);
        gap: 20px;
        align-items: start;
        margin-bottom: 20px;
    }

    .ga-main-column {
        display: flex;
        flex-direction: column;
        gap: 20px;
        min-width: 0;
    }

    .ga-main-column > .dashboard-card {
        margin-bottom: 0;
    }

    .stock-risk-chart {
        position: relative;
        height: 245px;
    }

    .transaction-compact .table-responsive {
        max-height: 255px;
        overflow-y: auto;
    }

    .transaction-compact .dashboard-table th,
    .transaction-compact .dashboard-table td {
        padding: 9px 7px;
        font-size: 12px;
    }

    .transaction-compact .dashboard-table th:nth-child(2),
    .transaction-compact .dashboard-table td:nth-child(2) {
        white-space: normal;
        min-width: 145px;
    }

    .forecast-summary-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .forecast-chart-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.35fr) minmax(240px, .65fr);
        gap: 18px;
    }

    .forecast-chart-box {
        position: relative;
        height: 275px;
        min-width: 0;
    }

    .forecast-attention-table th,
    .forecast-attention-table td {
        padding: 10px 8px;
        font-size: 12px;
    }

    .forecast-attention-table td:first-child {
        white-space: normal;
        min-width: 150px;
    }

    .forecast-attention-scroll {
        max-height: 285px;
        overflow-y: auto;
    }

    .procurement-summary-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    @media (max-width: 1250px) {
        .ga-overview-grid,
        .ga-main-columns {
            grid-template-columns: 1fr;
        }

        .filter-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .filter-actions {
            grid-column: 1 / -1;
            justify-content: flex-end;
        }

        .forecast-summary-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 800px) {
        .forecast-chart-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 650px) {
        .filter-grid,
        .forecast-summary-grid,
        .procurement-summary-grid,
        .ga-mini-grid {
            grid-template-columns: 1fr;
        }

        .filter-actions {
            grid-column: auto;
        }

        .btn-filter {
            flex: 1;
        }

        .dashboard-card,
        .ga-summary-panel,
        .ga-request-panel {
            padding: 16px;
        }
    }
</style>

<div class="dashboard-header">
    <h2>Dashboard General Affairs</h2>
    <p>Pusat kendali persediaan, rekomendasi, forecasting, dan pengadaan seluruh cabang WM Center.</p>
</div>

{{-- FILTER --}}
<div class="filter-card">
    <h3>Filter Dashboard</h3>

    <form method="GET" action="{{ route('admin.dashboard') }}">
        <div class="filter-grid">
            <div class="filter-group">
                <label>Cabang</label>
                <select name="branch_id">
                    <option value="">Semua Cabang</option>
                    @foreach(($branches ?? collect()) as $branch)
                        <option value="{{ $branch->id }}" {{ request('branch_id') == $branch->id ? 'selected' : '' }}>
                            {{ $branch->nama_cabang }}
                        </option>
                    @endforeach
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

            <div class="filter-group">
                <label>Tanggal Mulai</label>
                <input type="date" name="tanggal_mulai" value="{{ request('tanggal_mulai') }}">
            </div>

            <div class="filter-group">
                <label>Tanggal Selesai</label>
                <input type="date" name="tanggal_selesai" value="{{ request('tanggal_selesai') }}">
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn-filter">Filter</button>
                <a href="{{ route('admin.dashboard') }}" class="btn-filter btn-reset">Reset</a>
            </div>
        </div>
    </form>
</div>

{{-- OVERVIEW GA --}}
<div class="ga-overview-grid">
    <div class="ga-summary-panel">
        <div class="ga-panel-title">
            <h3>Ringkasan Operasional</h3>
            <p>Kondisi persediaan, permintaan, dan pengadaan yang sedang berjalan.</p>
        </div>

        <div class="ga-mini-grid">
            <div class="ga-mini-stat">
                <div class="ga-mini-label">Stok Kritis</div>
                <div class="ga-mini-value" style="color:#dc2626;">{{ number_format($stokKritis ?? 0) }}</div>
                <div class="ga-mini-note">Stok ≤ Safety Stock</div>
            </div>

            <div class="ga-mini-stat">
                <div class="ga-mini-label">Stok Waspada</div>
                <div class="ga-mini-value" style="color:#d97706;">{{ number_format($stokWaspada ?? 0) }}</div>
                <div class="ga-mini-note">SS &lt; stok ≤ ROP</div>
            </div>

            <div class="ga-mini-stat">
                <div class="ga-mini-label">Rekomendasi Sistem</div>
                <div class="ga-mini-value" style="color:#2563eb;">{{ number_format($systemRecommendationCount ?? 0) }}</div>
                <div class="ga-mini-note">Menunggu review GA</div>
            </div>

            <div class="ga-mini-stat">
                <div class="ga-mini-label">Permintaan Manual</div>
                <div class="ga-mini-value" style="color:#7c3aed;">{{ number_format($manualRequestCount ?? 0) }}</div>
                <div class="ga-mini-note">Permintaan cabang aktif</div>
            </div>

            <div class="ga-mini-stat">
                <div class="ga-mini-label">Sedang Diproses</div>
                <div class="ga-mini-value">{{ number_format($procurementDiprosesCount ?? 0) }}</div>
                <div class="ga-mini-note">Pengadaan oleh GA</div>
            </div>

            <div class="ga-mini-stat">
                <div class="ga-mini-label">Sedang Dikirim</div>
                <div class="ga-mini-value" style="color:#0284c7;">{{ number_format($procurementDikirimCount ?? 0) }}</div>
                <div class="ga-mini-note">Menuju cabang</div>
            </div>
        </div>
    </div>

    <div class="ga-request-panel">
        <div class="ga-panel-title">
            <h3>Permintaan & Rekomendasi Pengadaan</h3>
            <p>Antrian terbaru yang berkaitan dengan proses pengadaan General Affairs.</p>
        </div>

        <div class="ga-request-section">
            <div class="ga-request-section-header">
                <h4>Rekomendasi Sistem</h4>
                <span class="ga-request-count">{{ number_format($systemRecommendationCount ?? 0) }}</span>
            </div>

            @forelse(($systemRecommendationPreview ?? collect())->take(2) as $item)
                <div class="ga-request-item">
                    <div class="ga-request-top">
                        <div>
                            <div class="ga-request-name">{{ $item->nama_barang }}</div>
                            <div class="ga-request-meta">{{ $item->nama_cabang }} • {{ $item->sku }}</div>
                        </div>

                        @if($item->status_stok === 'Kritis')
                            <span class="badge badge-danger">Kritis</span>
                        @else
                            <span class="badge badge-warning">Waspada</span>
                        @endif
                    </div>

                    <div class="ga-request-metrics">
                        <span class="ga-request-chip">Stok {{ number_format($item->stok) }}</span>
                        <span class="ga-request-chip">SS {{ number_format($item->safety_stock) }}</span>
                        <span class="ga-request-chip">ROP {{ number_format($item->reorder_point) }}</span>
                        <span class="ga-request-chip">EOQ {{ number_format($item->eoq_result) }}</span>
                        <span class="ga-request-chip">LT {{ number_format($item->lead_time ?? 0) }} hari</span>
                    </div>
                </div>
            @empty
                <div class="empty-state">Tidak ada rekomendasi sistem aktif.</div>
            @endforelse
        </div>

        <div class="ga-request-section">
            <div class="ga-request-section-header">
                <h4>Permintaan Manual Cabang</h4>
                <span class="ga-request-count">{{ number_format($manualRequestCount ?? 0) }}</span>
            </div>

            @forelse(($manualRequestPreview ?? collect())->take(2) as $item)
                <div class="ga-request-item">
                    <div class="ga-request-top">
                        <div>
                            <div class="ga-request-name">{{ $item->nama_barang }}</div>
                            <div class="ga-request-meta">
                                {{ $item->nama_cabang }} • {{ number_format($item->jumlah) }} {{ $item->satuan }}
                                @if($item->requester_name)
                                    <br>Diajukan oleh {{ $item->requester_name }}
                                @endif
                            </div>
                        </div>

                        @if($item->escalated_at)
                            <span class="badge badge-info">Menunggu Head HRGA</span>
                        @else
                            <span class="badge badge-warning">Perlu Ditinjau GA</span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="empty-state">Tidak ada permintaan manual aktif.</div>
            @endforelse
        </div>

        <div class="ga-request-footer">
            <a href="/requests" class="ga-request-link">Lihat Semua Permintaan →</a>
        </div>
    </div>
</div>

{{-- MAIN ANALYTICS: DUA KOLOM INDEPENDEN --}}
<div class="ga-main-columns">

    {{-- KOLOM KIRI --}}
    <div class="ga-main-column">

        {{-- RINGKASAN STOK PER CABANG --}}
        <div class="dashboard-card">
            <div class="section-header">
                <div>
                    <h3>Ringkasan Stok per Cabang</h3>
                    <p>Kondisi stok barang habis pakai berdasarkan hasil SS dan ROP periode terbaru.</p>
                </div>
            </div>

            <div class="table-responsive">
                <table class="dashboard-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Cabang</th>
                            <th>Barang Habis Pakai</th>
                            <th>Total Stok</th>
                            <th>Aman</th>
                            <th>Waspada</th>
                            <th>Kritis</th>
                            <th>Belum Dihitung</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($stokPerCabang ?? collect()) as $item)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><strong>{{ $item->nama_cabang }}</strong></td>
                                <td>{{ number_format($item->total_barang_habis_pakai ?? 0) }}</td>
                                <td>{{ number_format($item->total_stok_habis_pakai ?? 0) }}</td>
                                <td>
                                    @if(($item->stok_aman ?? 0) > 0)
                                        <span class="badge badge-success">{{ $item->stok_aman }} item</span>
                                    @else
                                        <span class="badge badge-muted">0</span>
                                    @endif
                                </td>
                                <td>
                                    @if(($item->stok_waspada ?? 0) > 0)
                                        <span class="badge badge-warning">{{ $item->stok_waspada }} item</span>
                                    @else
                                        <span class="badge badge-muted">0</span>
                                    @endif
                                </td>
                                <td>
                                    @if(($item->stok_kritis ?? 0) > 0)
                                        <span class="badge badge-danger">{{ $item->stok_kritis }} item</span>
                                    @else
                                        <span class="badge badge-muted">0</span>
                                    @endif
                                </td>
                                <td>
                                    @if(($item->stok_belum_dihitung ?? 0) > 0)
                                        <span class="badge badge-muted">{{ $item->stok_belum_dihitung }} item</span>
                                    @else
                                        <span class="badge badge-muted">0</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="empty-state">Belum ada data stok cabang.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- FORECASTING & DEMAND INTELLIGENCE --}}
        <div class="dashboard-card">
            <div class="section-header">
                <div>
                    <h3>Forecasting & Demand Intelligence</h3>
                    <p>Ringkasan pola permintaan, metode forecasting, dan tingkat error hasil peramalan terbaru.</p>
                </div>

                @if($latestForecastPeriod)
                    <span class="badge badge-muted">Forecast: {{ $latestForecastPeriod }}</span>
                @endif
            </div>

            <div class="forecast-summary-grid">
                <div class="forecast-stat">
                    <div class="forecast-stat-label">Metode SES</div>
                    <div class="forecast-stat-value">{{ number_format($forecastMethodCounts['SES'] ?? 0) }}</div>
                    <div class="forecast-stat-note">Smooth / Erratic demand</div>
                </div>

                <div class="forecast-stat">
                    <div class="forecast-stat-label">Metode SBA</div>
                    <div class="forecast-stat-value">{{ number_format($forecastMethodCounts['SBA'] ?? 0) }}</div>
                    <div class="forecast-stat-note">Intermittent / Lumpy demand</div>
                </div>

                <div class="forecast-stat">
                    <div class="forecast-stat-label">Rata-rata MASE</div>
                    <div class="forecast-stat-value">
                        @if(($forecastStats->avg_mase ?? null) !== null)
                            {{ number_format((float) $forecastStats->avg_mase, 3) }}
                        @else
                            —
                        @endif
                    </div>
                    <div class="forecast-stat-note">Evaluasi error forecasting</div>
                </div>

                <div class="forecast-stat">
                    <div class="forecast-stat-label">Forecast Tersimpan</div>
                    <div class="forecast-stat-value">{{ number_format($forecastStats->total_forecast ?? 0) }}</div>
                    <div class="forecast-stat-note">Periode forecast terbaru</div>
                </div>
            </div>

            <div class="forecast-chart-grid">
                <div>
                    <h4 style="margin:0 0 5px;">Komposisi Pola Demand</h4>
                    <p style="margin:0 0 12px; font-size:12px; color:#64748b;">Klasifikasi berdasarkan ADI dan CV² pada periode terbaru.</p>
                    <div class="forecast-chart-box">
                        <canvas id="demandPatternChart"></canvas>
                    </div>
                </div>

                <div>
                    <h4 style="margin:0 0 5px;">Metode Forecast</h4>
                    <p style="margin:0 0 12px; font-size:12px; color:#64748b;">Distribusi penggunaan SES dan SBA.</p>
                    <div class="forecast-chart-box">
                        <canvas id="forecastMethodChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

    </div>

    {{-- KOLOM KANAN --}}
    <div class="ga-main-column">

        {{-- RISIKO PERSEDIAAN --}}
        <div class="dashboard-card">
            <div class="section-header">
                <div>
                    <h3>Risiko Persediaan per Cabang</h3>
                    <p>Aman, Waspada, Kritis, dan Belum Dihitung.</p>
                </div>
            </div>

            <div class="stock-risk-chart">
                <canvas id="branchRiskChart"></canvas>
            </div>
        </div>

        {{-- TRANSAKSI TERBARU --}}
        <div class="dashboard-card transaction-compact">
            <div class="section-header">
                <div>
                    <h3>Transaksi Terbaru</h3>
                    <p>Aktivitas stok terbaru sesuai filter dashboard.</p>
                </div>
            </div>

            <div class="table-responsive">
                <table class="dashboard-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Barang</th>
                            <th>Tipe</th>
                            <th>Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($transaksiTerbaru ?? collect()) as $trx)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($trx->tanggal)->format('d-m-Y') }}</td>
                                <td>
                                    <strong>{{ $trx->nama_barang }}</strong><br>
                                    <small style="color:#64748b;">{{ $trx->nama_cabang }} · {{ $trx->sku }}</small>
                                </td>
                                <td>
                                    @if($trx->tipe === 'masuk')
                                        <span class="badge badge-success">Masuk</span>
                                    @else
                                        <span class="badge badge-danger">Keluar</span>
                                    @endif
                                </td>
                                <td>{{ number_format($trx->jumlah) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="empty-state">Belum ada transaksi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- FORECAST PERLU PERHATIAN --}}
        <div class="dashboard-card">
            <div class="section-header">
                <div>
                    <h3>Forecast Perlu Perhatian</h3>
                    <p>Lima hasil forecasting dengan nilai MASE tertinggi pada periode terbaru.</p>
                </div>

                @if($latestForecastPeriod)
                    <span class="badge badge-muted">{{ $latestForecastPeriod }}</span>
                @endif
            </div>

            <div class="table-responsive forecast-attention-scroll">
                <table class="dashboard-table forecast-attention-table">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th>Cabang</th>
                            <th>Metode</th>
                            <th>MASE</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($forecastErrorTertinggi ?? collect()) as $item)
                            <tr>
                                <td>
                                    <strong>{{ $item->nama_barang }}</strong><br>
                                    <small style="color:#64748b;">{{ $item->sku }}</small>
                                </td>
                                <td>{{ $item->nama_cabang }}</td>
                                <td>
                                    @if(strtoupper($item->metode) === 'SES')
                                        <span class="badge badge-success">SES</span>
                                    @else
                                        <span class="badge badge-warning">SBA</span>
                                    @endif
                                </td>
                                <td><strong>{{ number_format((float) $item->mase, 3) }}</strong></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="empty-state">Belum ada hasil forecasting yang dapat dievaluasi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</div>

{{-- PROCUREMENT --}}
<div class="dashboard-card">
    <div class="section-header">
        <div>
            <h3>Procurement Control</h3>
            <p>Ringkasan proses pengadaan yang memerlukan pemantauan General Affairs.</p>
        </div>
    </div>

    <div class="procurement-summary-grid">
        <div class="procurement-stat">
            <div class="procurement-stat-label">Siap Diproses</div>
            <div class="procurement-stat-value">{{ number_format($procurementReadyCount ?? 0) }}</div>
            <div class="procurement-stat-note">Request approved yang belum dibuat pengadaan</div>
        </div>

        <div class="procurement-stat">
            <div class="procurement-stat-label">Sedang Diproses</div>
            <div class="procurement-stat-value">{{ number_format($procurementDiprosesCount ?? 0) }}</div>
            <div class="procurement-stat-note">Pengadaan yang sedang diproses GA</div>
        </div>

        <div class="procurement-stat">
            <div class="procurement-stat-label">Sedang Dikirim</div>
            <div class="procurement-stat-value">{{ number_format($procurementDikirimCount ?? 0) }}</div>
                        <div class="procurement-stat-note">Pengadaan dalam perjalanan ke cabang</div>
        </div>
    </div>

    <div class="section-header" style="margin-top:4px;">
        <div>
            <h3 style="font-size:16px;">Pengadaan Aktif</h3>
            <p>Daftar pengadaan yang masih berstatus Diproses atau Dikirim.</p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="dashboard-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Barang</th>
                    <th>Cabang</th>
                    <th>Sumber</th>
                    <th>Jumlah</th>
                    <th>Status</th>
                    <th>Tanggal Pengadaan</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($activeProcurements ?? collect()) as $item)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>
                            <strong>{{ $item->nama_barang }}</strong><br>
                            <small style="color:#64748b;">{{ $item->sku }}</small>
                        </td>
                        <td>{{ $item->nama_cabang }}</td>
                        <td>
                            @if($item->sumber === 'rekomendasi_sistem')
                                <span class="badge badge-info">Rekomendasi Sistem</span>
                            @elseif($item->sumber === 'permintaan_user')
                                <span class="badge badge-muted">Permintaan Cabang</span>
                            @else
                                <span class="badge badge-muted">{{ $item->sumber ?? '-' }}</span>
                            @endif
                        </td>
                        <td>{{ number_format($item->jumlah) }} {{ $item->satuan }}</td>
                        <td>
                            @if($item->status === 'diproses')
                                <span class="badge badge-warning">Diproses</span>
                            @elseif($item->status === 'dikirim')
                                <span class="badge badge-info">Dikirim</span>
                            @else
                                <span class="badge badge-muted">{{ ucfirst($item->status) }}</span>
                            @endif
                        </td>
                        <td>
                            @if($item->tanggal_pengadaan)
                                {{ \Carbon\Carbon::parse($item->tanggal_pengadaan)->format('d-m-Y') }}
                            @else
                                <span style="color:#94a3b8;">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty-state">Tidak ada pengadaan aktif saat ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
window.addEventListener('load', function () {
    if (!window.Chart) return;

    const branchRiskCanvas = document.getElementById('branchRiskChart');
    if (branchRiskCanvas) {
        new Chart(branchRiskCanvas, {
            type: 'bar',
            data: {
                labels: {{ Illuminate\Support\Js::from(($stokPerCabang ?? collect())->pluck('nama_cabang')->values()) }},
                datasets: [
                    {
                        label: 'Aman',
                        data: {{ Illuminate\Support\Js::from(($stokPerCabang ?? collect())->pluck('stok_aman')->map(fn($value) => (int) $value)->values()) }},
                        backgroundColor: '#22c55e',
                        borderRadius: 4
                    },
                    {
                        label: 'Waspada',
                        data: {{ Illuminate\Support\Js::from(($stokPerCabang ?? collect())->pluck('stok_waspada')->map(fn($value) => (int) $value)->values()) }},
                        backgroundColor: '#f59e0b',
                        borderRadius: 4
                    },
                    {
                        label: 'Kritis',
                        data: {{ Illuminate\Support\Js::from(($stokPerCabang ?? collect())->pluck('stok_kritis')->map(fn($value) => (int) $value)->values()) }},
                        backgroundColor: '#ef4444',
                        borderRadius: 4
                    },
                    {
                        label: 'Belum Dihitung',
                        data: {{ Illuminate\Support\Js::from(($stokPerCabang ?? collect())->pluck('stok_belum_dihitung')->map(fn($value) => (int) $value)->values()) }},
                        backgroundColor: '#94a3b8',
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return context.dataset.label + ': ' + context.raw + ' barang';
                            }
                        }
                    }
                },
                scales: {
                    x: { stacked: true, beginAtZero: true, ticks: { precision: 0 } },
                    y: { stacked: true }
                }
            }
        });
    }

    const demandPatternCanvas = document.getElementById('demandPatternChart');
    if (demandPatternCanvas) {
        new Chart(demandPatternCanvas, {
            type: 'bar',
            data: {
                labels: ['Smooth', 'Erratic', 'Intermittent', 'Lumpy'],
                datasets: [{
                    label: 'Jumlah Barang',
                    data: {{ Illuminate\Support\Js::from([
                        (int) ($demandPatternCounts['smooth'] ?? 0),
                        (int) ($demandPatternCounts['erratic'] ?? 0),
                        (int) ($demandPatternCounts['intermittent'] ?? 0),
                        (int) ($demandPatternCounts['lumpy'] ?? 0),
                    ]) }},
                    backgroundColor: ['#16a34a', '#2563eb', '#f59e0b', '#7c3aed'],
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return context.raw + ' barang';
                            }
                        }
                    }
                },
                scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }

    const forecastMethodCanvas = document.getElementById('forecastMethodChart');
    if (forecastMethodCanvas) {
        new Chart(forecastMethodCanvas, {
            type: 'doughnut',
            data: {
                labels: ['SES', 'SBA'],
                datasets: [{
                    data: {{ Illuminate\Support\Js::from([
                        (int) ($forecastMethodCounts['SES'] ?? 0),
                        (int) ($forecastMethodCounts['SBA'] ?? 0),
                    ]) }},
                    backgroundColor: ['#2563eb', '#7c3aed'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return context.label + ': ' + context.raw + ' barang';
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>
@endsection
