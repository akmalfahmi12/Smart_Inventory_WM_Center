@extends('layouts.app')

@section('content')

<style>
    .head-dashboard {
        --text: #0f172a;
        --muted: #64748b;
        --border: #e2e8f0;
        --surface: #ffffff;
        --surface-soft: #f8fafc;
        --blue: #2563eb;
        --red: #dc2626;
        --orange: #d97706;
        --green: #16a34a;
        --purple: #7c3aed;
    }

    .head-dashboard * {
        box-sizing: border-box;
    }

    .head-header {
        margin-bottom: 20px;
    }

    .head-header h2 {
        margin: 0 0 6px;
        font-size: 26px;
        color: var(--text);
    }

    .head-header p {
        margin: 0;
        color: var(--muted);
        line-height: 1.5;
    }

    .executive-summary {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }

    .executive-card,
    .head-panel {
        background: var(--surface);
        border: 1px solid rgba(226, 232, 240, .8);
        border-radius: 16px;
        box-shadow: 0 8px 20px rgba(15, 23, 42, .05);
    }

    .executive-card {
        padding: 17px;
        min-width: 0;
        border-top: 4px solid var(--blue);
    }

    .executive-card.red { border-top-color: var(--red); }
    .executive-card.orange { border-top-color: var(--orange); }
    .executive-card.purple { border-top-color: var(--purple); }
    .executive-card.green { border-top-color: var(--green); }

    .executive-label {
        color: var(--muted);
        font-size: 12px;
        font-weight: 800;
        margin-bottom: 9px;
    }

    .executive-value {
        color: var(--text);
        font-size: 28px;
        line-height: 1;
        font-weight: 900;
    }

    .executive-note {
        margin-top: 8px;
        color: #94a3b8;
        font-size: 11px;
        line-height: 1.4;
    }

    .head-main-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.2fr) minmax(360px, .8fr);
        gap: 20px;
        align-items: start;
    }

    .head-panel {
        padding: 20px;
        min-width: 0;
    }

    .panel-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 14px;
        margin-bottom: 16px;
    }

    .panel-header h3 {
        margin: 0 0 5px;
        color: var(--text);
        font-size: 18px;
    }

    .panel-header p {
        margin: 0;
        color: var(--muted);
        font-size: 13px;
        line-height: 1.45;
    }

    .count-badge {
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 30px;
        height: 30px;
        padding: 0 9px;
        border-radius: 999px;
        background: #fee2e2;
        color: #991b1b;
        font-size: 12px;
        font-weight: 900;
    }

    .approval-list {
        display: grid;
        gap: 10px;
    }

    .approval-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        padding: 13px 14px;
        border: 1px solid var(--border);
        border-radius: 13px;
        background: var(--surface-soft);
    }

    .approval-main {
        min-width: 0;
    }

    .approval-name {
        color: var(--text);
        font-size: 14px;
        font-weight: 900;
        margin-bottom: 4px;
    }

    .approval-meta {
        color: var(--muted);
        font-size: 12px;
        line-height: 1.55;
    }

    .approval-side {
        flex: 0 0 auto;
        text-align: right;
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        padding: 5px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 900;
        white-space: nowrap;
    }

    .status-badge.warning {
        background: #fef3c7;
        color: #92400e;
    }

    .status-badge.danger {
        background: #fee2e2;
        color: #991b1b;
    }

    .status-badge.info {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .status-badge.muted {
        background: #e2e8f0;
        color: #475569;
    }

    .approval-age {
        margin-top: 5px;
        color: #94a3b8;
        font-size: 11px;
    }

    .panel-footer {
        display: flex;
        justify-content: flex-end;
        margin-top: 14px;
    }

    .panel-link {
        color: var(--blue);
        font-size: 13px;
        font-weight: 900;
        text-decoration: none;
    }

    .attention-list {
        display: grid;
        gap: 10px;
    }

    .attention-item {
        padding: 13px 14px;
        border: 1px solid var(--border);
        border-radius: 13px;
        background: var(--surface-soft);
    }

    .attention-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 8px;
    }

    .attention-rank {
        display: flex;
        align-items: center;
        gap: 9px;
        min-width: 0;
    }

    .rank-number {
        width: 26px;
        height: 26px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        background: #e2e8f0;
        color: #334155;
        font-size: 11px;
        font-weight: 900;
        flex: 0 0 auto;
    }

    .branch-name {
        color: var(--text);
        font-size: 13px;
        font-weight: 900;
    }

    .attention-metrics {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    .metric-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 5px 8px;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 800;
    }

    .metric-chip.red {
        background: #fee2e2;
        color: #991b1b;
    }

    .metric-chip.orange {
        background: #fef3c7;
        color: #92400e;
    }

    .metric-chip.gray {
        background: #e2e8f0;
        color: #475569;
    }

    .attention-note {
        margin-top: 8px;
        color: var(--muted);
        font-size: 11px;
        line-height: 1.45;
    }

    .empty-state {
        padding: 26px 18px;
        border: 1px dashed #cbd5e1;
        border-radius: 13px;
        background: var(--surface-soft);
        text-align: center;
        color: var(--muted);
        font-size: 13px;
    }


    .forecast-performance-panel {
        margin-top: 20px;
    }

    .forecast-performance-chart {
        position: relative;
        height: 340px;
        min-width: 0;
    }

    .chart-period-badge {
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        padding: 6px 10px;
        border-radius: 999px;
        background: #ede9fe;
        color: #6d28d9;
        font-size: 11px;
        font-weight: 900;
        white-space: nowrap;
    }

    .chart-explanation {
        display: flex;
        flex-wrap: wrap;
        gap: 8px 14px;
        margin-top: 12px;
        padding-top: 12px;
        border-top: 1px solid var(--border);
        color: var(--muted);
        font-size: 11px;
        line-height: 1.45;
    }

    .chart-legend-note {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .chart-dot {
        width: 8px;
        height: 8px;
        border-radius: 999px;
        display: inline-block;
        flex: 0 0 auto;
    }

    .chart-dot.green {
        background: #22c55e;
    }

    .chart-dot.orange {
        background: #f59e0b;
    }


    .procurement-performance-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.1fr) minmax(420px, .9fr);
        gap: 20px;
        margin-top: 20px;
        align-items: start;
    }

    .procurement-performance-grid .head-panel {
        min-width: 0;
    }

    .procurement-trend-chart {
        position: relative;
        height: 300px;
        min-width: 0;
    }

    .management-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .management-table {
        width: 100%;
        border-collapse: collapse;
    }

    .management-table th,
    .management-table td {
        padding: 11px 10px;
        border-bottom: 1px solid var(--border);
        text-align: left;
        font-size: 12px;
        white-space: nowrap;
    }

    .management-table th {
        background: var(--surface-soft);
        color: #334155;
        font-weight: 900;
    }

    .management-table td {
        color: #475569;
    }

    .management-table td strong {
        color: var(--text);
    }

    .difference-badge {
        display: inline-flex;
        align-items: center;
        padding: 5px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 900;
    }

    .difference-badge.late {
        background: #fee2e2;
        color: #991b1b;
    }

    .difference-badge.good {
        background: #dcfce7;
        color: #166534;
    }

    .difference-badge.equal {
        background: #e2e8f0;
        color: #475569;
    }

    .table-note {
        margin-top: 11px;
        color: var(--muted);
        font-size: 11px;
        line-height: 1.5;
    }


    .risk-matrix-panel {
        margin-top: 20px;
    }

    .risk-matrix-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.55fr) minmax(280px, .45fr);
        gap: 20px;
        align-items: stretch;
    }

    .risk-matrix-chart {
        position: relative;
        height: 410px;
        min-width: 0;
    }

    .matrix-side {
        display: flex;
        flex-direction: column;
        gap: 12px;
        min-width: 0;
    }

    .matrix-stats {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .matrix-stat {
        padding: 13px;
        border: 1px solid var(--border);
        border-radius: 12px;
        background: var(--surface-soft);
        min-width: 0;
    }

    .matrix-stat-label {
        color: var(--muted);
        font-size: 11px;
        font-weight: 800;
        line-height: 1.35;
        margin-bottom: 6px;
    }

    .matrix-stat-value {
        color: var(--text);
        font-size: 22px;
        font-weight: 900;
        line-height: 1;
    }

    .matrix-guide {
        flex: 1;
        padding: 14px;
        border: 1px solid var(--border);
        border-radius: 12px;
        background: var(--surface-soft);
    }

    .matrix-guide h4 {
        margin: 0 0 10px;
        color: var(--text);
        font-size: 13px;
    }

    .matrix-guide p {
        margin: 0 0 10px;
        color: var(--muted);
        font-size: 11px;
        line-height: 1.55;
    }

    .matrix-guide p:last-child {
        margin-bottom: 0;
    }

    .matrix-legend {
        display: grid;
        gap: 8px;
        margin-top: 12px;
    }

    .matrix-legend-item {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        color: var(--muted);
        font-size: 11px;
        line-height: 1.4;
    }

    .matrix-color {
        width: 9px;
        height: 9px;
        border-radius: 999px;
        margin-top: 3px;
        flex: 0 0 auto;
    }

    .matrix-color.red {
        background: #ef4444;
    }

    .matrix-color.orange {
        background: #f59e0b;
    }

    .matrix-color.green {
        background: #22c55e;
    }

    .matrix-benchmark {
        margin-top: 12px;
        padding: 10px 11px;
        border-radius: 10px;
        background: #ede9fe;
        color: #6d28d9;
        font-size: 11px;
        font-weight: 800;
        line-height: 1.45;
    }


    .executive-insight-panel {
        margin-top: 20px;
    }

    .executive-insight-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .executive-insight-item {
        position: relative;
        padding: 15px 16px 15px 18px;
        border: 1px solid var(--border);
        border-radius: 13px;
        background: var(--surface-soft);
        overflow: hidden;
        min-width: 0;
    }

    .executive-insight-item::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 4px;
        background: #64748b;
    }

    .executive-insight-item.danger::before {
        background: #ef4444;
    }

    .executive-insight-item.warning::before {
        background: #f59e0b;
    }

    .executive-insight-item.info::before {
        background: #2563eb;
    }

    .executive-insight-item.success::before {
        background: #22c55e;
    }

    .insight-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 7px;
    }

    .insight-title {
        color: var(--text);
        font-size: 13px;
        font-weight: 900;
        line-height: 1.35;
    }

    .insight-category {
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        padding: 4px 7px;
        border-radius: 999px;
        background: #e2e8f0;
        color: #475569;
        font-size: 10px;
        font-weight: 900;
        white-space: nowrap;
    }

    .insight-message {
        color: var(--muted);
        font-size: 12px;
        line-height: 1.55;
    }

    .insight-footnote {
        margin-top: 12px;
        color: #94a3b8;
        font-size: 10px;
        line-height: 1.5;
    }

    @media (max-width: 1250px) {
        .executive-summary {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .head-main-grid {
            grid-template-columns: 1fr;
        }

        .procurement-performance-grid {
            grid-template-columns: 1fr;
        }

        .risk-matrix-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 800px) {
        .executive-summary {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .executive-insight-grid {
            grid-template-columns: 1fr;
        }

        .approval-item {
            align-items: flex-start;
            flex-direction: column;
        }

        .approval-side {
            text-align: left;
        }
    }

    @media (max-width: 520px) {
        .executive-summary {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="head-dashboard">

    <div class="head-header">
        <h2>Executive Inventory Dashboard</h2>
        <p>
            Ringkasan manajerial persediaan, forecasting, approval,
            dan proses pengadaan seluruh cabang WM Center.
        </p>
    </div>

    {{-- ========================================================= --}}
    {{-- EXECUTIVE SUMMARY --}}
    {{-- ========================================================= --}}

    <div class="executive-summary">

        <div class="executive-card red">
            <div class="executive-label">Pending Approval</div>
            <div class="executive-value">
                {{ number_format($pendingApprovalCount ?? 0) }}
            </div>
            <div class="executive-note">
                Permintaan manual menunggu keputusan Head HRGA
            </div>
        </div>

        <div class="executive-card orange">
            <div class="executive-label">Cabang Berisiko</div>
            <div class="executive-value">
                {{ number_format($riskBranchCount ?? 0) }}
            </div>
            <div class="executive-note">
                Cabang dengan minimal satu stok Kritis
            </div>
        </div>

        <div class="executive-card purple">
            <div class="executive-label">Rata-rata MASE</div>
            <div class="executive-value">
                @if($averageMase !== null)
                    {{ number_format((float) $averageMase, 3) }}
                @else
                    —
                @endif
            </div>
            <div class="executive-note">
                @if($latestForecastPeriod)
                    Forecast periode {{ $latestForecastPeriod }}
                @else
                    Belum ada hasil forecast
                @endif
            </div>
        </div>

        <div class="executive-card">
            <div class="executive-label">Pengadaan Aktif</div>
            <div class="executive-value">
                {{ number_format($activeProcurementCount ?? 0) }}
            </div>
            <div class="executive-note">
                Pengadaan berstatus Diproses atau Dikirim
            </div>
        </div>

        <div class="executive-card green">
            <div class="executive-label">Avg Procurement Cycle</div>
            <div class="executive-value">
                @if($averageProcurementCycle !== null)
                    {{ number_format((float) $averageProcurementCycle, 1) }}
                    <span style="font-size:14px;font-weight:800;">hari</span>
                @else
                    —
                @endif
            </div>
            <div class="executive-note">
                Rata-rata durasi pengadaan yang sudah selesai
            </div>
        </div>

    </div>

    {{-- ========================================================= --}}
    {{-- APPROVAL + MANAGEMENT ATTENTION --}}
    {{-- ========================================================= --}}

    <div class="head-main-grid">

        {{-- ===================================================== --}}
        {{-- APPROVAL CENTER --}}
        {{-- ===================================================== --}}

        <div class="head-panel">

            <div class="panel-header">
                <div>
                    <h3>Approval Center</h3>
                    <p>
                        Permintaan manual yang sudah dieskalasi General Affairs
                        dan membutuhkan keputusan Head HRGA.
                    </p>
                </div>

                <span class="count-badge">
                    {{ number_format($pendingApprovalCount ?? 0) }}
                </span>
            </div>

            <div class="approval-list">

                @forelse(($pendingApprovals ?? collect()) as $item)

                    <div class="approval-item">

                        <div class="approval-main">

                            <div class="approval-name">
                                {{ $item->product->nama_barang ?? 'Barang tidak ditemukan' }}
                            </div>

                            <div class="approval-meta">
                                {{ $item->branch->nama_cabang ?? '-' }}

                                @if($item->product->sku ?? null)
                                    · {{ $item->product->sku }}
                                @endif

                                <br>

                                Jumlah:
                                <strong>
                                    {{ number_format($item->jumlah ?? 0) }}
                                    {{ $item->product->satuan ?? '' }}
                                </strong>

                                @if($item->user->name ?? null)
                                    · Diajukan {{ $item->user->name }}
                                @endif

                                @if($item->escalator->name ?? null)
                                    <br>
                                    Dieskalasi oleh {{ $item->escalator->name }}
                                @endif
                            </div>

                        </div>

                        <div class="approval-side">

                            <span class="status-badge warning">
                                Menunggu Keputusan
                            </span>

                            @if($item->escalated_at)
                                <div class="approval-age">
                                    {{ \Carbon\Carbon::parse($item->escalated_at)->diffForHumans() }}
                                </div>
                            @endif

                        </div>

                    </div>

                @empty

                    <div class="empty-state">
                        Tidak ada permintaan yang menunggu persetujuan Head HRGA.
                    </div>

                @endforelse

            </div>

            <div class="panel-footer">
                {{-- URL ini sengaja plain URL agar Blade tetap render
                     meskipun nama route approval berbeda. --}}
                <a href="{{ url('/superadmin/requests') }}" class="panel-link">
                    Lihat Semua Persetujuan →
                </a>
            </div>

        </div>


        {{-- ===================================================== --}}
        {{-- MANAGEMENT ATTENTION --}}
        {{-- ===================================================== --}}

        <div class="head-panel">

            <div class="panel-header">
                <div>
                    <h3>Management Attention</h3>
                    <p>
                        Prioritas cabang berdasarkan kondisi persediaan
                        periode perhitungan terbaru.
                    </p>
                </div>
            </div>

            <div class="attention-list">

                @forelse(($branchAttention ?? collect()) as $branch)

                    @php
                        $kritis = (int) ($branch->total_kritis ?? 0);
                        $waspada = (int) ($branch->total_waspada ?? 0);
                        $belumDihitung = (int) ($branch->belum_dihitung ?? 0);
                    @endphp

                    <div class="attention-item">

                        <div class="attention-top">

                            <div class="attention-rank">
                                <span class="rank-number">
                                    {{ $loop->iteration }}
                                </span>

                                <span class="branch-name">
                                    {{ $branch->nama_cabang }}
                                </span>
                            </div>

                            @if($kritis > 0)
                                <span class="status-badge danger">
                                    Prioritas Tinggi
                                </span>
                            @elseif($waspada > 0)
                                <span class="status-badge warning">
                                    Perlu Dipantau
                                </span>
                            @elseif($belumDihitung > 0)
                                <span class="status-badge muted">
                                    Data Belum Lengkap
                                </span>
                            @else
                                <span class="status-badge info">
                                    Terkendali
                                </span>
                            @endif

                        </div>

                        <div class="attention-metrics">

                            <span class="metric-chip red">
                                Kritis {{ number_format($kritis) }}
                            </span>

                            <span class="metric-chip orange">
                                Waspada {{ number_format($waspada) }}
                            </span>

                            <span class="metric-chip gray">
                                Belum Dihitung {{ number_format($belumDihitung) }}
                            </span>

                        </div>

                        <div class="attention-note">

                            @if($kritis > 0)
                                Memiliki barang dengan stok ≤ Safety Stock
                                dan perlu menjadi perhatian manajemen.
                            @elseif($waspada > 0)
                                Belum Kritis, tetapi terdapat stok yang sudah
                                berada di antara Safety Stock dan Reorder Point.
                            @elseif($belumDihitung > 0)
                                Sebagian barang belum memiliki hasil Safety Stock
                                atau Reorder Point terbaru.
                            @else
                                Tidak terdapat kondisi Kritis atau Waspada
                                pada data perhitungan yang tersedia.
                            @endif

                        </div>

                    </div>

                @empty

                    <div class="empty-state">
                        Belum ada data cabang yang dapat dievaluasi.
                    </div>

                @endforelse

            </div>

        </div>

    </div>

    {{-- ========================================================= --}}
    {{-- FORECAST PERFORMANCE PER CABANG --}}
    {{-- ========================================================= --}}

    <div class="head-panel forecast-performance-panel">

        <div class="panel-header">

            <div>
                <h3>Forecast Performance per Cabang</h3>
                <p>
                    Perbandingan rata-rata MASE setiap cabang pada
                    periode forecast terbaru, diurutkan dari nilai tertinggi.
                </p>
            </div>

            @if($latestForecastPeriod)
                <span class="chart-period-badge">
                    Periode {{ $latestForecastPeriod }}
                </span>
            @endif

        </div>


        @if(($forecastPerformanceByBranch ?? collect())->isNotEmpty())

            <div class="forecast-performance-chart">
                <canvas id="headForecastPerformanceChart"></canvas>
            </div>

            <div class="chart-explanation">

                <span class="chart-legend-note">
                    <span class="chart-dot green"></span>
                    MASE &lt; 1: performa lebih baik dari benchmark naive
                </span>

                <span class="chart-legend-note">
                    <span class="chart-dot orange"></span>
                    MASE ≥ 1: perlu evaluasi lebih lanjut
                </span>

            </div>

        @else

            <div class="empty-state">
                Belum ada hasil forecast per cabang yang dapat dievaluasi.
            </div>

        @endif

    </div>


</div>



    {{-- ========================================================= --}}
    {{-- PROCUREMENT PERFORMANCE + LEAD TIME PERFORMANCE --}}
    {{-- ========================================================= --}}

    <div class="procurement-performance-grid">

        {{-- ===================================================== --}}
        {{-- PROCUREMENT PERFORMANCE TREND --}}
        {{-- ===================================================== --}}

        <div class="head-panel">

            <div class="panel-header">
                <div>
                    <h3>Procurement Performance Trend</h3>
                    <p>
                        Tren rata-rata waktu penyelesaian pengadaan
                        berdasarkan procurement yang sudah selesai.
                    </p>
                </div>
            </div>

            @if(($procurementTrend ?? collect())->isNotEmpty())

                <div class="procurement-trend-chart">
                    <canvas id="headProcurementTrendChart"></canvas>
                </div>

                <div class="table-note">
                    Procurement cycle dihitung dari selisih
                    tanggal diterima dan tanggal pengadaan.
                </div>

            @else

                <div class="empty-state">
                    Belum ada procurement selesai yang dapat dianalisis.
                </div>

            @endif

        </div>


        {{-- ===================================================== --}}
        {{-- LEAD TIME VS ACTUAL CYCLE --}}
        {{-- ===================================================== --}}

        <div class="head-panel">

            <div class="panel-header">
                <div>
                    <h3>Lead Time vs Actual Procurement</h3>
                    <p>
                        Perbandingan parameter lead time perencanaan
                        dengan durasi procurement aktual per cabang.
                    </p>
                </div>
            </div>


            @if(($leadTimePerformance ?? collect())->isNotEmpty())

                <div class="management-table-wrap">

                    <table class="management-table">

                        <thead>
                            <tr>
                                <th>Cabang</th>
                                <th>Planning LT</th>
                                <th>Actual Cycle</th>
                                <th>Selisih</th>
                                <th>Data</th>
                            </tr>
                        </thead>

                        <tbody>

                            @foreach($leadTimePerformance as $item)

                                @php
                                    $planning = (float) ($item->avg_planning_lead_time ?? 0);
                                    $actual = (float) ($item->avg_actual_cycle ?? 0);
                                    $difference = (float) ($item->avg_difference ?? 0);
                                @endphp

                                <tr>

                                    <td>
                                        <strong>{{ $item->nama_cabang }}</strong>
                                    </td>

                                    <td>
                                        {{ number_format($planning, 1) }} hari
                                    </td>

                                    <td>
                                        {{ number_format($actual, 1) }} hari
                                    </td>

                                    <td>

                                        @if($difference > 0.05)

                                            <span class="difference-badge late">
                                                +{{ number_format($difference, 1) }} hari
                                            </span>

                                        @elseif($difference < -0.05)

                                            <span class="difference-badge good">
                                                {{ number_format($difference, 1) }} hari
                                            </span>

                                        @else

                                            <span class="difference-badge equal">
                                                Sesuai
                                            </span>

                                        @endif

                                    </td>

                                    <td>
                                        {{ number_format($item->total_procurement ?? 0) }}
                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

                <div class="table-note">
                    Selisih positif berarti actual procurement cycle
                    lebih lama dibanding lead time perencanaan.
                </div>

            @else

                <div class="empty-state">
                    Belum ada data lead time dan procurement selesai
                    yang dapat dibandingkan.
                </div>

            @endif

        </div>

    </div>


    {{-- ========================================================= --}}
    {{-- BRANCH RISK MATRIX --}}
    {{-- ========================================================= --}}

    <div class="head-panel risk-matrix-panel">

        <div class="panel-header">

            <div>
                <h3>Branch Risk Matrix</h3>
                <p>
                    Pemetaan risiko cabang berdasarkan performa forecasting
                    dan jumlah barang dengan kondisi stok Kritis.
                </p>
            </div>

            @if($latestForecastPeriod)
                <span class="chart-period-badge">
                    Forecast {{ $latestForecastPeriod }}
                </span>
            @endif

        </div>


        @if(($branchRiskMatrix ?? collect())->isNotEmpty())

            <div class="risk-matrix-grid">

                {{-- CHART --}}
                <div class="risk-matrix-chart">
                    <canvas id="headBranchRiskMatrixChart"></canvas>
                </div>


                {{-- MANAGEMENT SUMMARY --}}
                <div class="matrix-side">

                    <div class="matrix-stats">

                        <div class="matrix-stat">
                            <div class="matrix-stat-label">
                                Cabang Dievaluasi
                            </div>
                            <div class="matrix-stat-value">
                                {{ number_format($matrixEvaluatedCount ?? 0) }}
                            </div>
                        </div>

                        <div class="matrix-stat">
                            <div class="matrix-stat-label">
                                Prioritas Tinggi
                            </div>
                            <div class="matrix-stat-value" style="color:#dc2626;">
                                {{ number_format($matrixHighPriorityCount ?? 0) }}
                            </div>
                        </div>

                        <div class="matrix-stat">
                            <div class="matrix-stat-label">
                                Terkendali
                            </div>
                            <div class="matrix-stat-value" style="color:#16a34a;">
                                {{ number_format($matrixControlledCount ?? 0) }}
                            </div>
                        </div>

                        <div class="matrix-stat">
                            <div class="matrix-stat-label">
                                Belum Ada Forecast
                            </div>
                            <div class="matrix-stat-value" style="color:#64748b;">
                                {{ number_format($matrixNoForecastCount ?? 0) }}
                            </div>
                        </div>

                    </div>


                    <div class="matrix-guide">

                        <h4>Cara Membaca Matriks</h4>

                        <p>
                            Semakin ke <strong>kanan</strong>, rata-rata MASE
                            semakin tinggi. Semakin ke <strong>atas</strong>,
                            semakin banyak barang berstatus Kritis.
                        </p>

                        <div class="matrix-legend">

                            <div class="matrix-legend-item">
                                <span class="matrix-color red"></span>
                                <span>
                                    <strong>Prioritas Tinggi:</strong>
                                    MASE ≥ 1 dan memiliki stok Kritis.
                                </span>
                            </div>

                            <div class="matrix-legend-item">
                                <span class="matrix-color orange"></span>
                                <span>
                                    <strong>Perlu Dipantau:</strong>
                                    salah satu dimensi menunjukkan risiko.
                                </span>
                            </div>

                            <div class="matrix-legend-item">
                                <span class="matrix-color green"></span>
                                <span>
                                    <strong>Terkendali:</strong>
                                    MASE &lt; 1 dan tidak memiliki stok Kritis.
                                </span>
                            </div>

                        </div>

                        <div class="matrix-benchmark">
                            Garis vertikal MASE = 1 menunjukkan benchmark naive.
                            Titik di sebelah kanan garis perlu mendapat evaluasi
                            forecasting lebih lanjut.
                        </div>

                    </div>

                </div>

            </div>

        @else

            <div class="empty-state">
                Branch Risk Matrix belum dapat dibuat karena belum tersedia
                nilai MASE per cabang pada periode forecast terbaru.
            </div>

        @endif

    </div>


    {{-- ========================================================= --}}
    {{-- EXECUTIVE INSIGHT --}}
    {{-- ========================================================= --}}

    <div class="head-panel executive-insight-panel">

        <div class="panel-header">

            <div>
                <h3>Executive Insight</h3>
                <p>
                    Ringkasan otomatis berbasis aturan dari kondisi
                    approval, persediaan, forecasting, dan procurement.
                </p>
            </div>

        </div>


        @if(($executiveInsights ?? collect())->isNotEmpty())

            <div class="executive-insight-grid">

                @foreach($executiveInsights as $insight)

                    <div class="executive-insight-item {{ $insight->level }}">

                        <div class="insight-top">

                            <div class="insight-title">
                                {{ $insight->title }}
                            </div>

                            <span class="insight-category">
                                {{ $insight->category }}
                            </span>

                        </div>

                        <div class="insight-message">
                            {{ $insight->message }}
                        </div>

                    </div>

                @endforeach

            </div>


            <div class="insight-footnote">
                Insight bersifat rule-based sebagai ringkasan pendukung
                keputusan. Keputusan akhir tetap dilakukan oleh Head HRGA.
            </div>

        @else

            <div class="empty-state">
                Belum tersedia data yang cukup untuk membentuk
                executive insight.
            </div>

        @endif

    </div>

@if(($forecastPerformanceByBranch ?? collect())->isNotEmpty())
<script>
    window.addEventListener('load', function () {

        const canvas =
            document.getElementById('headForecastPerformanceChart');

        if (!canvas || !window.Chart) {
            return;
        }

        const maseValues = {{ Illuminate\Support\Js::from(
            ($forecastPerformanceByBranch ?? collect())
                ->pluck('avg_mase')
                ->map(fn($value) => round((float) $value, 3))
                ->values()
        ) }};

        const forecastCounts = {{ Illuminate\Support\Js::from(
            ($forecastPerformanceByBranch ?? collect())
                ->pluck('total_forecast')
                ->map(fn($value) => (int) $value)
                ->values()
        ) }};

        new Chart(canvas, {

            type: 'bar',

            data: {

                labels: {{ Illuminate\Support\Js::from(
                    ($forecastPerformanceByBranch ?? collect())
                        ->pluck('nama_cabang')
                        ->values()
                ) }},

                datasets: [
                    {
                        label: 'Rata-rata MASE',

                        data: maseValues,

                        backgroundColor: maseValues.map(function (value) {
                            return value < 1
                                ? '#22c55e'
                                : '#f59e0b';
                        }),

                        borderRadius: 7,

                        borderSkipped: false,

                        barThickness: 20
                    }
                ]
            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                indexAxis: 'y',

                interaction: {
                    mode: 'nearest',
                    intersect: false
                },

                plugins: {

                    legend: {
                        display: false
                    },

                    tooltip: {

                        callbacks: {

                            label: function (context) {
                                return 'Rata-rata MASE: '
                                    + Number(context.raw).toFixed(3);
                            },

                            afterLabel: function (context) {
                                return 'Forecast dievaluasi: '
                                    + forecastCounts[context.dataIndex]
                                    + ' barang';
                            }
                        }
                    }
                },

                scales: {

                    x: {
                        beginAtZero: true,

                        grid: {
                            color: 'rgba(148, 163, 184, 0.16)'
                        },

                        ticks: {
                            precision: 1
                        }
                    },

                    y: {
                        grid: {
                            display: false
                        },

                        ticks: {
                            color: '#334155',
                            font: {
                                weight: '700'
                            }
                        }
                    }
                }
            }
        });
    });
</script>
@endif



@if(($procurementTrend ?? collect())->isNotEmpty())
<script>
    window.addEventListener('load', function () {

        const canvas =
            document.getElementById('headProcurementTrendChart');

        if (!canvas || !window.Chart) {
            return;
        }

        const trendValues = {{ Illuminate\Support\Js::from(
            ($procurementTrend ?? collect())
                ->pluck('avg_cycle')
                ->map(fn($value) => round((float) $value, 2))
                ->values()
        ) }};

        const completedCounts = {{ Illuminate\Support\Js::from(
            ($procurementTrend ?? collect())
                ->pluck('total_selesai')
                ->map(fn($value) => (int) $value)
                ->values()
        ) }};

        new Chart(canvas, {

            type: 'line',

            data: {

                labels: {{ Illuminate\Support\Js::from(
                    ($procurementTrend ?? collect())
                        ->pluck('periode')
                        ->map(fn($periode) => \Carbon\Carbon::createFromFormat('Y-m', $periode)->translatedFormat('M Y'))
                        ->values()
                ) }},

                datasets: [
                    {
                        label: 'Avg Procurement Cycle',

                        data: trendValues,

                        borderColor: '#2563eb',

                        backgroundColor: 'rgba(37, 99, 235, 0.10)',

                        pointBackgroundColor: '#2563eb',

                        pointRadius: 4,

                        pointHoverRadius: 6,

                        tension: 0.3,

                        fill: true
                    }
                ]
            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                interaction: {
                    mode: 'index',
                    intersect: false
                },

                plugins: {

                    legend: {
                        display: false
                    },

                    tooltip: {

                        callbacks: {

                            label: function (context) {
                                return 'Rata-rata cycle: '
                                    + Number(context.raw).toFixed(1)
                                    + ' hari';
                            },

                            afterLabel: function (context) {
                                return 'Procurement selesai: '
                                    + completedCounts[context.dataIndex];
                            }
                        }
                    }
                },

                scales: {

                    x: {
                        grid: {
                            display: false
                        }
                    },

                    y: {
                        beginAtZero: true,

                        title: {
                            display: true,
                            text: 'Hari'
                        },

                        ticks: {
                            precision: 1
                        },

                        grid: {
                            color: 'rgba(148, 163, 184, 0.16)'
                        }
                    }
                }
            }
        });
    });
</script>
@endif



@if(($branchRiskMatrix ?? collect())->isNotEmpty())
<script>
    window.addEventListener('load', function () {

        const canvas =
            document.getElementById('headBranchRiskMatrixChart');

        if (!canvas || !window.Chart) {
            return;
        }

        const matrixPoints = {{ Illuminate\Support\Js::from(
            ($branchRiskMatrix ?? collect())
                ->map(fn($item) => [
                    'x' => round((float) $item->avg_mase, 3),
                    'y' => (int) $item->total_kritis,
                    'branch' => $item->nama_cabang,
                    'waspada' => (int) $item->total_waspada,
                    'totalForecast' => (int) $item->total_forecast,
                    'riskLevel' => $item->risk_level,
                ])
                ->values()
        ) }};


        /*
        |--------------------------------------------------------------------------
        | CUSTOM PLUGIN — MASE BENCHMARK
        |--------------------------------------------------------------------------
        */

        const maseBenchmarkPlugin = {

            id: 'maseBenchmark',

            afterDraw(chart) {

                const xScale = chart.scales.x;

                if (!xScale) {
                    return;
                }

                const xPosition =
                    xScale.getPixelForValue(1);

                if (
                    xPosition < chart.chartArea.left
                    || xPosition > chart.chartArea.right
                ) {
                    return;
                }

                const ctx = chart.ctx;

                ctx.save();

                ctx.beginPath();
                ctx.setLineDash([5, 5]);
                ctx.strokeStyle = '#7c3aed';
                ctx.lineWidth = 1.5;

                ctx.moveTo(
                    xPosition,
                    chart.chartArea.top
                );

                ctx.lineTo(
                    xPosition,
                    chart.chartArea.bottom
                );

                ctx.stroke();

                ctx.setLineDash([]);

                ctx.fillStyle = '#6d28d9';
                ctx.font = '700 11px sans-serif';
                ctx.textAlign = 'left';

                ctx.fillText(
                    'MASE = 1',
                    xPosition + 6,
                    chart.chartArea.top + 13
                );

                ctx.restore();
            }
        };


        /*
        |--------------------------------------------------------------------------
        | CUSTOM PLUGIN — BRANCH LABEL
        |--------------------------------------------------------------------------
        */

        const branchLabelPlugin = {

            id: 'branchLabel',

            afterDatasetsDraw(chart) {

                const meta =
                    chart.getDatasetMeta(0);

                const dataset =
                    chart.data.datasets[0];

                const ctx =
                    chart.ctx;

                ctx.save();

                ctx.fillStyle = '#334155';
                ctx.font = '700 10px sans-serif';
                ctx.textAlign = 'left';
                ctx.textBaseline = 'middle';

                meta.data.forEach(function (point, index) {

                    const raw =
                        dataset.data[index];

                    if (!raw) {
                        return;
                    }

                    ctx.fillText(
                        raw.branch,
                        point.x + 10,
                        point.y
                    );
                });

                ctx.restore();
            }
        };


        new Chart(canvas, {

            type: 'scatter',

            data: {

                datasets: [
                    {
                        label: 'Cabang',

                        data: matrixPoints,

                        backgroundColor: matrixPoints.map(function (point) {

                            if (point.riskLevel === 'high') {
                                return '#ef4444';
                            }

                            if (point.riskLevel === 'monitor') {
                                return '#f59e0b';
                            }

                            return '#22c55e';
                        }),

                        borderColor: '#ffffff',

                        borderWidth: 2,

                        pointRadius: 7,

                        pointHoverRadius: 9
                    }
                ]
            },

            plugins: [
                maseBenchmarkPlugin,
                branchLabelPlugin
            ],

            options: {

                responsive: true,

                maintainAspectRatio: false,

                layout: {
                    padding: {
                        top: 8,
                        right: 90
                    }
                },

                interaction: {
                    mode: 'nearest',
                    intersect: true
                },

                plugins: {

                    legend: {
                        display: false
                    },

                    tooltip: {

                        callbacks: {

                            title: function (items) {

                                if (!items.length) {
                                    return '';
                                }

                                return items[0].raw.branch;
                            },

                            label: function (context) {

                                const point =
                                    context.raw;

                                return [
                                    'Avg MASE: '
                                        + Number(point.x).toFixed(3),

                                    'Stok Kritis: '
                                        + point.y
                                        + ' barang',

                                    'Stok Waspada: '
                                        + point.waspada
                                        + ' barang',

                                    'Forecast dievaluasi: '
                                        + point.totalForecast
                                        + ' barang'
                                ];
                            }
                        }
                    }
                },

                scales: {

                    x: {

                        beginAtZero: true,

                        title: {
                            display: true,
                            text: 'Rata-rata MASE'
                        },

                        grid: {
                            color: 'rgba(148, 163, 184, 0.16)'
                        }
                    },

                    y: {

                        beginAtZero: true,

                        title: {
                            display: true,
                            text: 'Jumlah Barang Kritis'
                        },

                        ticks: {
                            precision: 0,
                            stepSize: 1
                        },

                        grid: {
                            color: 'rgba(148, 163, 184, 0.16)'
                        }
                    }
                }
            }
        });
    });
</script>
@endif


@endsection