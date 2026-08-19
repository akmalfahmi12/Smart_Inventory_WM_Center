@extends('layouts.user')

@section('content')

<style>

    .dashboard-header {
        margin-bottom: 22px;
    }

    .dashboard-header h2 {
        margin: 0;
        color: #1f2937;
    }

    .dashboard-header p {
        margin: 6px 0 0;
        color: #64748b;
    }


    .dashboard-stats {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }


    .stat-box {
        background: white;
        border-radius: 14px;
        padding: 16px 18px;
        box-shadow: 0 4px 15px rgba(0,0,0,.06);
        min-width: 0;
    }


    .stat-label {
        color: #64748b;
        font-size: 14px;
        font-weight: bold;
        margin-bottom: 8px;
    }


    .stat-number {
        font-size: 26px;
        font-weight: 800;
        color: #1f2937;
        margin-top: 4px;
    }


    .stat-number.aman {
        color: #16a34a;
    }

    .stat-number.waspada {
        color: #d97706;
    }

    .stat-number.kritis {
        color: #dc2626;
    }


    .dashboard-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-top: 20px;
    }


    .chart-card {
        background: white;
        border-radius: 14px;
        padding: 20px;
        box-shadow: 0 4px 15px rgba(0,0,0,.06);
    }

    .attention-section {
        display: grid;
        grid-template-columns: minmax(0, 3fr) minmax(320px, 1fr);
        gap: 20px;
        margin-bottom: 20px;
    }

    .procurement-mini-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
        margin-bottom: 18px;
    }

    .procurement-mini-stat {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px;
        text-align: center;
    }

    .procurement-mini-stat strong {
        display: block;
        font-size: 22px;
        margin-bottom: 3px;
    }

    .procurement-item {
        padding: 12px 0;
        border-bottom: 1px solid #e2e8f0;
    }

    .procurement-item:last-child {
        border-bottom: none;
    }

    .chart-card h3 {
        margin-top: 0;
        margin-bottom: 5px;
    }


    .chart-description {
        margin: 0 0 18px;
        color: #64748b;
        font-size: 14px;
    }


    .chart-container {
        position: relative;
        height: 320px;
    }


    .status-info {
        display: grid;
        gap: 12px;
    }


    .status-info-item {
        padding: 14px;
        border-radius: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
    }


    .status-info-item strong {
        display: block;
        margin-bottom: 4px;
    }


    @media(max-width: 1250px) {

        .dashboard-stats {
            grid-template-columns: repeat(3, 1fr);
        }

    }

    @media(max-width: 800px) {

        .dashboard-stats {
            grid-template-columns: repeat(2, 1fr);
        }

        .dashboard-grid {
            grid-template-columns: 1fr;
        }

        .attention-section {
            grid-template-columns: 1fr;
        }
    }


    @media(max-width: 500px) {

        .dashboard-stats {
            grid-template-columns: 1fr;
        }

    }

</style>


{{-- ========================================================= --}}
{{-- HEADER --}}
{{-- ========================================================= --}}

<div class="card dashboard-header">

    <h2>
        Dashboard Branch Coordinator
    </h2>

    <p>
        Selamat datang,
        <strong>{{ $user->name }}</strong>.
    </p>

    <p>
        Cabang:
        <strong>
            {{ $branch->nama_cabang ?? $branch->name ?? 'Belum memiliki cabang' }}
        </strong>
    </p>

</div>



@if(!$branch)

    <div class="card">

        <p style="color:red; margin:0;">

            Akun ini belum terhubung dengan cabang.

            Silakan hubungkan pengguna ke cabang
            melalui menu Manajemen Pengguna.

        </p>

    </div>

@else


    {{-- ===================================================== --}}
    {{-- STATISTIC CARDS --}}
    {{-- ===================================================== --}}

    <div class="dashboard-stats">


        <div class="stat-box">

            <div class="stat-label">
                Total Barang
            </div>

            <div class="stat-number">
                {{ number_format($totalBarangCabang) }}
            </div>

        </div>


        <div class="stat-box">

            <div class="stat-label">
                Total Stok
            </div>

            <div class="stat-number">
                {{ number_format($totalStokCabang) }}
            </div>

        </div>


        <div class="stat-box">

            <div class="stat-label">
                Permintaan Aktif
            </div>

            <div class="stat-number">
                {{ number_format($permintaanAktif) }}
            </div>

        </div>


        <div class="stat-box">

            <div class="stat-label">
                Stok Aman
            </div>

            <div class="stat-number aman">
                {{ number_format($stokAman) }}
            </div>

        </div>


        <div class="stat-box">

            <div class="stat-label">
                Stok Waspada
            </div>

            <div class="stat-number waspada">
                {{ number_format($stokWaspada) }}
            </div>

        </div>


        <div class="stat-box">

            <div class="stat-label">
                Stok Kritis
            </div>

            <div class="stat-number kritis">
                {{ number_format($stokKritis) }}
            </div>

        </div>

    </div>


    {{-- ========================================================= --}}
    {{-- PERHATIAN STOK + STATUS PENGADAAN --}}
    {{-- ========================================================= --}}

    <div class="attention-section">

        {{-- ===================================================== --}}
        {{-- KIRI : BARANG PERLU PERHATIAN --}}
        {{-- ===================================================== --}}

        <div class="chart-card">

            <div style="
                display:flex;
                justify-content:space-between;
                align-items:flex-start;
                gap:20px;
                margin-bottom:18px;
            ">

                <div>

                    <h3 style="margin:0 0 5px;">
                        ⚠ Barang Perlu Perhatian
                    </h3>

                    <p class="chart-description" style="margin-bottom:0;">
                        Barang dengan kondisi stok Waspada atau Kritis
                        berdasarkan Safety Stock dan Reorder Point terbaru.
                    </p>

                </div>


                <div style="
                    background:#fef2f2;
                    color:#991b1b;
                    padding:8px 12px;
                    border-radius:999px;
                    font-size:13px;
                    font-weight:bold;
                    white-space:nowrap;
                ">
                    {{ $attentionItems->count() }} Barang
                </div>

            </div>


            <div style="overflow-x:auto;">

                <table>

                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th>Stok</th>
                            <th>SS</th>
                            <th>ROP</th>
                            <th>Status</th>
                        </tr>
                    </thead>


                    <tbody>

                        @forelse($attentionItems as $item)

                            <tr>

                                <td>
                                    <strong>
                                        {{ $item->nama_barang }}
                                    </strong>

                                    <br>

                                    <small style="color:#64748b;">
                                        {{ $item->sku }}
                                    </small>
                                </td>


                                <td>
                                    {{ number_format($item->stok) }}
                                    {{ $item->satuan }}
                                </td>


                                <td>
                                    {{ number_format($item->safety_stock) }}
                                </td>


                                <td>
                                    {{ number_format($item->reorder_point) }}
                                </td>


                                <td>

                                    @if($item->status_stok === 'Kritis')

                                        <span style="
                                            display:inline-block;
                                            padding:5px 9px;
                                            border-radius:999px;
                                            background:#fee2e2;
                                            color:#991b1b;
                                            font-size:12px;
                                            font-weight:bold;
                                        ">
                                            Kritis
                                        </span>

                                    @else

                                        <span style="
                                            display:inline-block;
                                            padding:5px 9px;
                                            border-radius:999px;
                                            background:#fef3c7;
                                            color:#92400e;
                                            font-size:12px;
                                            font-weight:bold;
                                        ">
                                            Waspada
                                        </span>

                                    @endif

                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td
                                    colspan="5"
                                    style="
                                        text-align:center;
                                        color:#64748b;
                                        padding:25px;
                                    "
                                >
                                    Tidak ada barang dalam kondisi
                                    Waspada atau Kritis.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>



        {{-- ===================================================== --}}
        {{-- KANAN : STATUS PENGADAAN --}}
        {{-- ===================================================== --}}

        <div class="chart-card">

            <h3 style="margin:0 0 5px;">
                Status Pengadaan
            </h3>

            <p class="chart-description">
                Ringkasan pengadaan dari permintaan barang Anda.
            </p>


            {{-- MINI STATUS --}}
            <div class="procurement-mini-grid">

                <div class="procurement-mini-stat">

                    <strong style="color:#d97706;">
                        {{ $procurementSummary['diproses'] }}
                    </strong>

                    <span style="font-size:12px; color:#64748b;">
                        Diproses
                    </span>

                </div>


                <div class="procurement-mini-stat">

                    <strong style="color:#2563eb;">
                        {{ $procurementSummary['dikirim'] }}
                    </strong>

                    <span style="font-size:12px; color:#64748b;">
                        Dikirim
                    </span>

                </div>


                <div class="procurement-mini-stat">

                    <strong style="color:#16a34a;">
                        {{ $procurementSummary['selesai'] }}
                    </strong>

                    <span style="font-size:12px; color:#64748b;">
                        Selesai
                    </span>

                </div>

            </div>



            {{-- PENGADAAN TERBARU --}}
            <h4 style="margin:0 0 8px;">
                Pengadaan Terbaru
            </h4>


            @forelse($latestProcurements as $procurement)

                <div class="procurement-item">

                    <strong>
                        {{ $procurement->nama_barang }}
                    </strong>


                    <div style="
                        font-size:13px;
                        color:#64748b;
                        margin-top:4px;
                    ">

                        {{ number_format($procurement->jumlah) }}
                        {{ $procurement->satuan }}

                    </div>


                    <div style="margin-top:6px;">

                        @if($procurement->status === 'diproses')

                            <span style="
                                color:#92400e;
                                font-size:13px;
                                font-weight:bold;
                            ">
                                Diproses
                            </span>

                        @elseif($procurement->status === 'dikirim')

                            <span style="
                                color:#1d4ed8;
                                font-size:13px;
                                font-weight:bold;
                            ">
                                Dikirim
                            </span>

                        @elseif($procurement->status === 'selesai')

                            <span style="
                                color:#166534;
                                font-size:13px;
                                font-weight:bold;
                            ">
                                Selesai
                            </span>

                        @endif

                    </div>

                </div>

            @empty

                <p style="
                    color:#64748b;
                    font-size:14px;
                    padding:12px 0;
                ">
                    Belum ada pengadaan dari permintaan Anda.
                </p>

            @endforelse


            <a
                href="/user/request-status"
                style="
                    display:inline-block;
                    margin-top:15px;
                    color:#0f766e;
                    font-size:14px;
                    font-weight:bold;
                    text-decoration:none;
                "
            >
                Lihat semua status →
            </a>

        </div>

    </div>

    {{-- ===================================================== --}}
    {{-- CHART --}}
    {{-- ===================================================== --}}

    <div class="dashboard-grid">


        <div class="chart-card">

            <h3>
                Komposisi Status Stok
            </h3>

            <p class="chart-description">
                Kondisi persediaan barang berdasarkan
                Safety Stock dan Reorder Point periode terbaru.
            </p>


            <div class="chart-container">

                <canvas id="stockStatusChart"></canvas>

            </div>

        </div>



        {{-- ================================================= --}}
        {{-- KETERANGAN --}}
        {{-- ================================================= --}}

        <div class="chart-card">

            <h3>
                Top 5 Barang Paling Banyak Digunakan
            </h3>

            <p class="chart-description">
                Barang dengan jumlah pemakaian tertinggi
                selama 6 bulan terakhir.
            </p>


            @if($topUsedProducts->count() > 0)

                <div class="chart-container">
                    <canvas id="topUsedProductsChart"></canvas>
                </div>

            @else

                <p style="
                    text-align:center;
                    color:#64748b;
                    padding:40px 0;
                ">
                    Belum tersedia data pemakaian barang.
                </p>

            @endif

        </div>

            </div>

            <div
            class="chart-card"
            style="margin-top:20px;"
        >

            <h3>
                Tren Pemakaian Barang
            </h3>

            <p class="chart-description">
                Total barang yang digunakan pada cabang
                selama Januari sampai Desember 2026.
            </p>


            <div class="chart-container">
                <canvas id="monthlyUsageChart"></canvas>
            </div>

        </div>

        <div
            class="chart-card"
            style="margin-top:20px;"
        >

            <h3>
                Barang Masuk vs Barang Keluar
            </h3>

            <p class="chart-description">
                Perbandingan jumlah barang yang masuk
                dengan jumlah barang yang digunakan
                selama Januari sampai Desember 2026.
            </p>


            <div class="chart-container">
                <canvas id="stockMovementChart"></canvas>
            </div>

        </div>

@endif



{{-- ========================================================= --}}
{{-- CHART JS --}}
{{-- ========================================================= --}}

@if($branch)

<script>

window.addEventListener('load', function () {

    const canvas = document.getElementById('stockStatusChart');

    if (!canvas || !window.Chart) {
        return;
    }


    new Chart(
        canvas,
        {
            type: 'doughnut',

            data: {

                labels: [
                    'Aman',
                    'Waspada',
                    'Kritis',
                    'Belum Dihitung'
                ],

                datasets: [
                    {
                        data: [
                            {{ $stokAman }},
                            {{ $stokWaspada }},
                            {{ $stokKritis }},
                            {{ $belumDihitung }}
                        ],

                        backgroundColor: [
                            '#22c55e',
                            '#f59e0b',
                            '#ef4444',
                            '#94a3b8'
                        ],

                        borderWidth: 0
                    }
                ]
            },


            options: {

                responsive: true,

                maintainAspectRatio: false,

                cutout: '65%',

                plugins: {

                    legend: {
                        position: 'bottom'
                    },

                    tooltip: {

                        callbacks: {

                            label: function(context) {

                                return context.label
                                    + ': '
                                    + context.raw
                                    + ' barang';
                            }
                        }
                    }
                }
            }
        }
    );

});

</script>

<script>

window.addEventListener('load', function () {

    const canvas =
        document.getElementById(
            'topUsedProductsChart'
        );

    if (!canvas || !window.Chart) {
        return;
    }


    new Chart(canvas, {

        type: 'bar',

        data: {

            labels: @json(
                $topUsedProducts
                    ->pluck('nama_barang')
                    ->values()
            ),

            datasets: [
                {
                    label: 'Jumlah Pemakaian',

                    data: @json(
                        $topUsedProducts
                            ->pluck('total_pemakaian')
                            ->map(fn($value) => (int) $value)
                            ->values()
                    ),

                    backgroundColor: '#10b981',

                    borderRadius: 7
                }
            ]
        },


        options: {

            indexAxis: 'y',

            responsive: true,

            maintainAspectRatio: false,

            plugins: {

                legend: {
                    display: false
                }

            },

            scales: {

                x: {
                    beginAtZero: true
                }

            }

        }

    });

});

</script>

<script>

window.addEventListener('load', function () {

    const canvas =
        document.getElementById(
            'monthlyUsageChart'
        );

    if (!canvas || !window.Chart) {
        return;
    }


    new Chart(canvas, {

        type: 'line',

        data: {

            labels: @json($chartMonthLabels),

            datasets: [
                {
                    label: 'Barang Digunakan',

                    data: @json($monthlyUsageData),

                    borderColor: '#0f766e',

                    backgroundColor: 'rgba(15, 118, 110, 0.12)',

                    borderWidth: 3,

                    fill: true,

                    tension: 0.35,

                    pointRadius: 4
                }
            ]
        },


        options: {

            responsive: true,

            maintainAspectRatio: false,

            plugins: {

                legend: {
                    position: 'bottom'
                }

            },

            scales: {

                y: {
                    beginAtZero: true
                }

            }

        }

    });

});

</script>

<script>

window.addEventListener('load', function () {

    const canvas =
        document.getElementById(
            'stockMovementChart'
        );

    if (!canvas || !window.Chart) {
        return;
    }


    new Chart(canvas, {

        type: 'bar',

        data: {

            labels: @json($chartMonthLabels),

            datasets: [

                {
                    label: 'Barang Masuk',

                    data: @json(
                        $monthlyIncomingData
                    ),

                    backgroundColor:
                        '#3b82f6',

                    borderRadius: 6
                },

                {
                    label: 'Barang Keluar',

                    data: @json(
                        $monthlyUsageData
                    ),

                    backgroundColor:
                        '#f59e0b',

                    borderRadius: 6
                }

            ]
        },


        options: {

            responsive: true,

            maintainAspectRatio: false,

            plugins: {

                legend: {
                    position: 'bottom'
                }

            },

            scales: {

                y: {
                    beginAtZero: true
                }

            }

        }

    });

});

</script>

@endif

@endsection