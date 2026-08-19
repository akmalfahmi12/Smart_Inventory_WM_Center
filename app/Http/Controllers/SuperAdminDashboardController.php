<?php

namespace App\Http\Controllers;

use App\Models\ItemRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Carbon\Carbon;

class SuperAdminDashboardController extends Controller
{
    public function index(Request $request)
    {


    /*
    |--------------------------------------------------------------------------
    | FILTER ANALITIK
    |--------------------------------------------------------------------------
    */

    $request->validate([
        'branch_id' => [
            'nullable',
            'integer',
            'exists:branches,id',
        ],

        'from' => [
            'nullable',
            'date_format:Y-m',
        ],

        'to' => [
            'nullable',
            'date_format:Y-m',
            'after_or_equal:from',
        ],
    ]);

    $filterBranchId = $request->filled('branch_id')
        ? (int) $request->branch_id
        : null;

    $filterFrom = $request->input('from');

    $filterTo = $request->input('to');

    $filterFromDate = $filterFrom
    ? Carbon::createFromFormat('Y-m', $filterFrom)
        ->startOfMonth()
        ->toDateString()
    : null;

    $filterToDate = $filterTo
        ? Carbon::createFromFormat('Y-m', $filterTo)
            ->endOfMonth()
            ->toDateString()
        : null;

    /*
    |--------------------------------------------------------------------------
    | ANALITIK SUMBER PENGADAAN
    |--------------------------------------------------------------------------
    |
    | Membandingkan pengadaan yang berasal dari rekomendasi sistem
    | dengan pengadaan yang berasal dari permintaan manual user.
    |
    */

    $procurementSourceQuery = DB::table('procurements')
        ->where(
            'status',
            '!=',
            'dibatalkan'
        );

    if ($filterBranchId) {
        $procurementSourceQuery->where(
            'branch_id',
            $filterBranchId
        );
    }

    if ($filterFromDate) {
        $procurementSourceQuery->whereDate(
            'tanggal_pengadaan',
            '>=',
            $filterFromDate
        );
    }

    if ($filterToDate) {
        $procurementSourceQuery->whereDate(
            'tanggal_pengadaan',
            '<=',
            $filterToDate
        );
    }

    $procurementSourceCounts = $procurementSourceQuery
        ->select(
            'sumber',
            DB::raw('COUNT(*) as total')
        )
        ->groupBy('sumber')
        ->pluck(
            'total',
            'sumber'
        );

    $systemProcurementCount = (int) (
        $procurementSourceCounts['rekomendasi_sistem']
        ?? 0
    );

    $manualProcurementCount = (int) (
        $procurementSourceCounts['permintaan_user']
        ?? 0
    );

    $totalProcurementSource =
        $systemProcurementCount
        + $manualProcurementCount;

    $systemProcurementPercent =
        $totalProcurementSource > 0
            ? round(
                ($systemProcurementCount / $totalProcurementSource) * 100,
                1
            )
            : 0;

    $manualProcurementPercent =
        $totalProcurementSource > 0
            ? round(
                ($manualProcurementCount / $totalProcurementSource) * 100,
                1
            )
            : 0;

    /*
    |--------------------------------------------------------------------------
    | CABANG UNTUK DROPDOWN FILTER
    |--------------------------------------------------------------------------
    */

    $filterBranches = DB::table('branches')
        ->where('status', 'aktif')
        ->orderBy('nama_cabang')
        ->select(
            'id',
            'nama_cabang'
        )
        ->get();

        /*
        |--------------------------------------------------------------------------
        | PERIODE EOQ TERBARU
        |--------------------------------------------------------------------------
        */

        $latestEoqPeriods = DB::table('eoq_calculations')
            ->select(
                'branch_id',
                'product_id',
                DB::raw('MAX(periode) as latest_periode')
            )
            ->groupBy(
                'branch_id',
                'product_id'
            );


        /*
        |--------------------------------------------------------------------------
        | 1. PENDING APPROVAL HEAD HRGA
        |--------------------------------------------------------------------------
        */

        $pendingApprovalCount = ItemRequest::query()
            ->where('source', 'manual')
            ->where('status', 'pending')
            ->whereNotNull('escalated_at')
            ->count();


        /*
        |--------------------------------------------------------------------------
        | 2. CABANG BERISIKO
        |--------------------------------------------------------------------------
        */

        $riskBranchCount = DB::table('branch_product_stocks as bps')

            ->join(
                'products as p',
                'bps.product_id',
                '=',
                'p.id'
            )

            ->joinSub(
                $latestEoqPeriods,
                'latest_risk_eoq',
                function ($join) {
                    $join
                        ->on(
                            'latest_risk_eoq.branch_id',
                            '=',
                            'bps.branch_id'
                        )
                        ->on(
                            'latest_risk_eoq.product_id',
                            '=',
                            'bps.product_id'
                        );
                }
            )

            ->join(
                'eoq_calculations as ec',
                function ($join) {
                    $join
                        ->on(
                            'ec.branch_id',
                            '=',
                            'bps.branch_id'
                        )
                        ->on(
                            'ec.product_id',
                            '=',
                            'bps.product_id'
                        )
                        ->on(
                            'ec.periode',
                            '=',
                            'latest_risk_eoq.latest_periode'
                        );
                }
            )

            ->where(
                'p.jenis',
                'Barang Habis Pakai'
            )

            ->whereNotNull(
                'ec.safety_stock'
            )

            ->whereColumn(
                'bps.stok',
                '<=',
                'ec.safety_stock'
            )

            ->distinct()
            ->count('bps.branch_id');


        /*
        |--------------------------------------------------------------------------
        | 3. FORECAST PERIODE TERBARU + AVERAGE MASE
        |--------------------------------------------------------------------------
        */

        $latestForecastPeriod = DB::table('forecast_results')
            ->max('periode');


        $averageMase = null;

        if ($latestForecastPeriod) {
            $averageMase = DB::table('forecast_results')
                ->where(
                    'periode',
                    $latestForecastPeriod
                )
                ->whereNotNull('mase')
                ->avg('mase');
        }


        /*
        |--------------------------------------------------------------------------
        | 4. FORECAST PERFORMANCE PER CABANG
        |--------------------------------------------------------------------------
        |
        | Rata-rata MASE setiap cabang pada periode forecast terbaru.
        | Diurutkan dari MASE tertinggi agar Head HRGA langsung melihat
        | cabang yang paling perlu dievaluasi.
        |
        */

        $forecastPerformanceByBranch = collect();

        if ($latestForecastPeriod) {
            $forecastPerformanceByBranch = DB::table('forecast_results as fr')

                ->join(
                    'branches as b',
                    'fr.branch_id',
                    '=',
                    'b.id'
                )

                ->where(
                    'fr.periode',
                    $latestForecastPeriod
                )

                ->whereNotNull(
                    'fr.mase'
                )

                ->select(
                    'b.id',
                    'b.nama_cabang',
                    DB::raw('AVG(fr.mase) as avg_mase'),
                    DB::raw('COUNT(fr.id) as total_forecast')
                )

                ->groupBy(
                    'b.id',
                    'b.nama_cabang'
                )

                ->orderByDesc(
                    'avg_mase'
                )

                ->get();
        }


        /*
        |--------------------------------------------------------------------------
        | 5. PENGADAAN AKTIF
        |--------------------------------------------------------------------------
        */

        $activeProcurementCount = DB::table('procurements')
            ->whereIn(
                'status',
                [
                    'diproses',
                    'dikirim'
                ]
            )
            ->count();


        /*
        |--------------------------------------------------------------------------
        | 6. RATA-RATA PROCUREMENT CYCLE
        |--------------------------------------------------------------------------
        */

        $averageProcurementCycle = DB::table('procurements')

            ->where(
                'status',
                'selesai'
            )

            ->whereNotNull(
                'tanggal_pengadaan'
            )

            ->whereNotNull(
                'tanggal_diterima'
            )

            ->selectRaw("
                AVG(
                    DATEDIFF(
                        tanggal_diterima,
                        tanggal_pengadaan
                    )
                ) as average_cycle
            ")

            ->value(
                'average_cycle'
            );


        /*
        |--------------------------------------------------------------------------
        | APPROVAL CENTER
        |--------------------------------------------------------------------------
        */

        $pendingApprovals = ItemRequest::with([
                'product',
                'branch',
                'user',
                'escalator'
            ])

            ->where(
                'source',
                'manual'
            )

            ->where(
                'status',
                'pending'
            )

            ->whereNotNull(
                'escalated_at'
            )

            ->orderBy(
                'escalated_at'
            )

            ->limit(5)

            ->get();


        /*
        |--------------------------------------------------------------------------
        | MANAGEMENT ATTENTION — RISIKO CABANG
        |--------------------------------------------------------------------------
        */

        $branchAttention = DB::table('branches as b')

            ->leftJoin(
                'branch_product_stocks as bps',
                'b.id',
                '=',
                'bps.branch_id'
            )

            ->leftJoin(
                'products as p',
                'bps.product_id',
                '=',
                'p.id'
            )

            ->leftJoinSub(
                $latestEoqPeriods,
                'latest_attention_eoq',
                function ($join) {
                    $join
                        ->on(
                            'latest_attention_eoq.branch_id',
                            '=',
                            'bps.branch_id'
                        )
                        ->on(
                            'latest_attention_eoq.product_id',
                            '=',
                            'bps.product_id'
                        );
                }
            )

            ->leftJoin(
                'eoq_calculations as ec',
                function ($join) {
                    $join
                        ->on(
                            'ec.branch_id',
                            '=',
                            'bps.branch_id'
                        )
                        ->on(
                            'ec.product_id',
                            '=',
                            'bps.product_id'
                        )
                        ->on(
                            'ec.periode',
                            '=',
                            'latest_attention_eoq.latest_periode'
                        );
                }
            )

            ->select(
                'b.id',
                'b.nama_cabang',

                DB::raw("
                    SUM(
                        CASE
                            WHEN p.jenis = 'Barang Habis Pakai'
                            AND ec.safety_stock IS NOT NULL
                            AND bps.stok <= ec.safety_stock
                            THEN 1
                            ELSE 0
                        END
                    ) as total_kritis
                "),

                DB::raw("
                    SUM(
                        CASE
                            WHEN p.jenis = 'Barang Habis Pakai'
                            AND ec.safety_stock IS NOT NULL
                            AND ec.reorder_point IS NOT NULL
                            AND bps.stok > ec.safety_stock
                            AND bps.stok <= ec.reorder_point
                            THEN 1
                            ELSE 0
                        END
                    ) as total_waspada
                "),

                DB::raw("
                    SUM(
                        CASE
                            WHEN p.jenis = 'Barang Habis Pakai'
                            AND (
                                ec.safety_stock IS NULL
                                OR ec.reorder_point IS NULL
                            )
                            THEN 1
                            ELSE 0
                        END
                    ) as belum_dihitung
                ")
            )

            ->groupBy(
                'b.id',
                'b.nama_cabang'
            )

            ->orderByDesc(
                'total_kritis'
            )

            ->orderByDesc(
                'total_waspada'
            )

            ->limit(5)

            ->get();



        /*
        |--------------------------------------------------------------------------
        | 7. PROCUREMENT PERFORMANCE TREND
        |--------------------------------------------------------------------------
        |
        | Rata-rata procurement cycle per bulan untuk pengadaan yang
        | sudah selesai. Cycle = tanggal_diterima - tanggal_pengadaan.
        |
        */

        $procurementTrend = DB::table('procurements as pr')

            ->where(
                'pr.status',
                'selesai'
            )

            ->whereNotNull(
                'pr.tanggal_pengadaan'
            )

            ->whereNotNull(
                'pr.tanggal_diterima'
            )

            ->select(
                DB::raw("DATE_FORMAT(pr.tanggal_diterima, '%Y-%m') as periode"),
                DB::raw("
                    AVG(
                        DATEDIFF(
                            pr.tanggal_diterima,
                            pr.tanggal_pengadaan
                        )
                    ) as avg_cycle
                "),
                DB::raw('COUNT(pr.id) as total_selesai')
            )

            ->groupBy(
                DB::raw("DATE_FORMAT(pr.tanggal_diterima, '%Y-%m')")
            )

            ->orderBy(
                'periode'
            )

            ->get();


        /*
        |--------------------------------------------------------------------------
        | 8. LEAD TIME VS ACTUAL PROCUREMENT CYCLE
        |--------------------------------------------------------------------------
        |
        | Ringkasan per cabang:
        | - planning lead time = rata-rata lead_time dari EOQ terbaru
        | - actual cycle = rata-rata durasi procurement selesai
        | - selisih = actual cycle - planning lead time
        |
        */

        $leadTimePerformance = DB::table('procurements as pr')

            ->join(
                'branches as b',
                'pr.branch_id',
                '=',
                'b.id'
            )

            ->joinSub(
                $latestEoqPeriods,
                'latest_procurement_eoq',
                function ($join) {
                    $join
                        ->on(
                            'latest_procurement_eoq.branch_id',
                            '=',
                            'pr.branch_id'
                        )
                        ->on(
                            'latest_procurement_eoq.product_id',
                            '=',
                            'pr.product_id'
                        );
                }
            )

            ->join(
                'eoq_calculations as ec',
                function ($join) {
                    $join
                        ->on(
                            'ec.branch_id',
                            '=',
                            'pr.branch_id'
                        )
                        ->on(
                            'ec.product_id',
                            '=',
                            'pr.product_id'
                        )
                        ->on(
                            'ec.periode',
                            '=',
                            'latest_procurement_eoq.latest_periode'
                        );
                }
            )

            ->where(
                'pr.status',
                'selesai'
            )

            ->whereNotNull(
                'pr.tanggal_pengadaan'
            )

            ->whereNotNull(
                'pr.tanggal_diterima'
            )

            ->whereNotNull(
                'ec.lead_time'
            )

            ->select(
                'b.id',
                'b.nama_cabang',

                DB::raw('AVG(ec.lead_time) as avg_planning_lead_time'),

                DB::raw("
                    AVG(
                        DATEDIFF(
                            pr.tanggal_diterima,
                            pr.tanggal_pengadaan
                        )
                    ) as avg_actual_cycle
                "),

                DB::raw("
                    AVG(
                        DATEDIFF(
                            pr.tanggal_diterima,
                            pr.tanggal_pengadaan
                        )
                    ) - AVG(ec.lead_time) as avg_difference
                "),

                DB::raw('COUNT(pr.id) as total_procurement')
            )

            ->groupBy(
                'b.id',
                'b.nama_cabang'
            )

            ->orderByDesc(
                'avg_difference'
            )

            ->get();



        /*
        |--------------------------------------------------------------------------
        | 9. BRANCH RISK MATRIX
        |--------------------------------------------------------------------------
        |
        | Menggabungkan dua dimensi manajerial:
        | X = rata-rata MASE cabang pada forecast periode terbaru
        | Y = jumlah Barang Habis Pakai berstatus Kritis
        |
        | Hanya cabang yang sudah memiliki nilai MASE yang diplot.
        |
        */

        $inventoryRiskByBranch = DB::table('branches as b')

            ->leftJoin(
                'branch_product_stocks as bps',
                'b.id',
                '=',
                'bps.branch_id'
            )

            ->leftJoin(
                'products as p',
                'bps.product_id',
                '=',
                'p.id'
            )

            ->leftJoinSub(
                $latestEoqPeriods,
                'latest_matrix_eoq',
                function ($join) {
                    $join
                        ->on(
                            'latest_matrix_eoq.branch_id',
                            '=',
                            'bps.branch_id'
                        )
                        ->on(
                            'latest_matrix_eoq.product_id',
                            '=',
                            'bps.product_id'
                        );
                }
            )

            ->leftJoin(
                'eoq_calculations as ec',
                function ($join) {
                    $join
                        ->on(
                            'ec.branch_id',
                            '=',
                            'bps.branch_id'
                        )
                        ->on(
                            'ec.product_id',
                            '=',
                            'bps.product_id'
                        )
                        ->on(
                            'ec.periode',
                            '=',
                            'latest_matrix_eoq.latest_periode'
                        );
                }
            )

            ->select(
                'b.id',
                'b.nama_cabang',

                DB::raw("
                    SUM(
                        CASE
                            WHEN p.jenis = 'Barang Habis Pakai'
                            AND ec.safety_stock IS NOT NULL
                            AND bps.stok <= ec.safety_stock
                            THEN 1
                            ELSE 0
                        END
                    ) as total_kritis
                "),

                DB::raw("
                    SUM(
                        CASE
                            WHEN p.jenis = 'Barang Habis Pakai'
                            AND ec.safety_stock IS NOT NULL
                            AND ec.reorder_point IS NOT NULL
                            AND bps.stok > ec.safety_stock
                            AND bps.stok <= ec.reorder_point
                            THEN 1
                            ELSE 0
                        END
                    ) as total_waspada
                ")
            )

            ->groupBy(
                'b.id',
                'b.nama_cabang'
            )

            ->get()

            ->keyBy('id');


        $branchRiskMatrix = ($forecastPerformanceByBranch ?? collect())

            ->map(function ($forecast) use ($inventoryRiskByBranch) {

                $inventory =
                    $inventoryRiskByBranch->get($forecast->id);

                $avgMase =
                    (float) ($forecast->avg_mase ?? 0);

                $totalKritis =
                    (int) ($inventory->total_kritis ?? 0);

                $totalWaspada =
                    (int) ($inventory->total_waspada ?? 0);

                $riskLevel =
                    ($avgMase >= 1 && $totalKritis > 0)
                        ? 'high'
                        : (($avgMase >= 1 || $totalKritis > 0)
                            ? 'monitor'
                            : 'controlled');

                return (object) [
                    'branch_id' =>
                        $forecast->id,

                    'nama_cabang' =>
                        $forecast->nama_cabang,

                    'avg_mase' =>
                        $avgMase,

                    'total_kritis' =>
                        $totalKritis,

                    'total_waspada' =>
                        $totalWaspada,

                    'total_forecast' =>
                        (int) ($forecast->total_forecast ?? 0),

                    'risk_level' =>
                        $riskLevel,
                ];
            })

            ->sortByDesc(function ($item) {
                return [
                    $item->total_kritis,
                    $item->avg_mase,
                ];
            })

            ->values();


        $totalBranchCount =
            DB::table('branches')->count();


        $matrixEvaluatedCount =
            $branchRiskMatrix->count();


        $matrixHighPriorityCount =
            $branchRiskMatrix
                ->where('risk_level', 'high')
                ->count();


        $matrixControlledCount =
            $branchRiskMatrix
                ->where('risk_level', 'controlled')
                ->count();


        $matrixNoForecastCount =
            max(
                0,
                $totalBranchCount - $matrixEvaluatedCount
            );



        /*
        |--------------------------------------------------------------------------
        | 10. EXECUTIVE INSIGHT
        |--------------------------------------------------------------------------
        |
        | Insight bersifat rule-based dari data dashboard.
        | Tidak mengubah data atau melakukan keputusan otomatis.
        |
        */

        $executiveInsights = collect();


        /*
        |--------------------------------------------------------------------------
        | A. APPROVAL
        |--------------------------------------------------------------------------
        */

        if ($pendingApprovalCount > 0) {

            $executiveInsights->push((object) [
                'level' => 'danger',
                'category' => 'Approval',
                'title' => 'Keputusan Head HRGA Dibutuhkan',
                'message' =>
                    number_format($pendingApprovalCount)
                    . ' permintaan manual sudah dieskalasi General Affairs '
                    . 'dan masih menunggu keputusan Head HRGA.',
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | B. BRANCH RISK
        |--------------------------------------------------------------------------
        */

        $highestRiskBranch = ($branchRiskMatrix ?? collect())
            ->sortByDesc(function ($item) {
                return [
                    (int) ($item->total_kritis ?? 0),
                    (float) ($item->avg_mase ?? 0),
                ];
            })
            ->first();


        if (
            $highestRiskBranch
            && (int) ($highestRiskBranch->total_kritis ?? 0) > 0
        ) {

            $executiveInsights->push((object) [
                'level' => 'danger',
                'category' => 'Persediaan',
                'title' => 'Cabang Prioritas Persediaan',
                'message' =>
                    $highestRiskBranch->nama_cabang
                    . ' memiliki '
                    . number_format((int) $highestRiskBranch->total_kritis)
                    . ' barang Kritis'
                    . (
                        isset($highestRiskBranch->avg_mase)
                        ? ' dengan rata-rata MASE '
                            . number_format(
                                (float) $highestRiskBranch->avg_mase,
                                3
                            )
                        : ''
                    )
                    . '.',
            ]);
        }

    /*
    |--------------------------------------------------------------------------
    | ESTIMASI NILAI PENGADAAN PER BULAN
    |--------------------------------------------------------------------------
    |
    | Estimasi nilai = jumlah pengadaan × harga master barang.
    | Pengadaan dibatalkan tidak dihitung.
    |
    */

    $procurementCostQuery = DB::table('procurements as pr')
        ->join(
            'products as p',
            'pr.product_id',
            '=',
            'p.id'
        )
        ->whereNotNull('pr.tanggal_pengadaan')
        ->where(
            'pr.status',
            '!=',
            'dibatalkan'
        );

    if ($filterBranchId) {
        $procurementCostQuery->where(
            'pr.branch_id',
            $filterBranchId
        );
    }

    if ($filterFromDate) {
        $procurementCostQuery->whereDate(
            'pr.tanggal_pengadaan',
            '>=',
            $filterFromDate
        );
    }

    if ($filterToDate) {
        $procurementCostQuery->whereDate(
            'pr.tanggal_pengadaan',
            '<=',
            $filterToDate
        );
    }

    $procurementCostTrend = $procurementCostQuery
        ->select(
            DB::raw("
                DATE_FORMAT(
                    pr.tanggal_pengadaan,
                    '%Y-%m'
                ) as periode
            "),
            DB::raw("
                SUM(
                    pr.jumlah * p.harga
                ) as estimated_cost
            "),
            DB::raw(
                'COUNT(pr.id) as total_procurement'
            )
        )
        ->groupBy(
            DB::raw("
                DATE_FORMAT(
                    pr.tanggal_pengadaan,
                    '%Y-%m'
                )
            ")
        )
        ->orderBy('periode')
        ->get();


    $totalEstimatedProcurementCost =
        (float) $procurementCostTrend
            ->sum('estimated_cost');

        /*
        |--------------------------------------------------------------------------
        | C. FORECAST COVERAGE
        |--------------------------------------------------------------------------
        */

        if ($matrixNoForecastCount > 0) {

            $executiveInsights->push((object) [
                'level' => 'warning',
                'category' => 'Forecasting',
                'title' => 'Cakupan Forecast Belum Lengkap',
                'message' =>
                    number_format($matrixNoForecastCount)
                    . ' cabang belum memiliki hasil forecast yang dapat '
                    . 'dievaluasi pada periode terbaru.',
            ]);
        }
        elseif (
            $matrixEvaluatedCount > 0
            && $matrixHighPriorityCount > 0
        ) {

            $executiveInsights->push((object) [
                'level' => 'warning',
                'category' => 'Forecasting',
                'title' => 'Evaluasi Forecast Diperlukan',
                'message' =>
                    number_format($matrixHighPriorityCount)
                    . ' cabang berada pada kategori Prioritas Tinggi '
                    . 'di Branch Risk Matrix.',
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | D. PROCUREMENT TREND
        |--------------------------------------------------------------------------
        */

        $latestProcurementTrend =
            ($procurementTrend ?? collect())->last();

        $previousProcurementTrend =
            ($procurementTrend ?? collect())
                ->slice(-2, 1)
                ->first();


        if ($latestProcurementTrend) {

            $latestCycle =
                (float) ($latestProcurementTrend->avg_cycle ?? 0);

            $trendMessage =
                'Rata-rata procurement cycle periode '
                . $latestProcurementTrend->periode
                . ' adalah '
                . number_format($latestCycle, 1)
                . ' hari.';


            if ($previousProcurementTrend) {

                $previousCycle =
                    (float) ($previousProcurementTrend->avg_cycle ?? 0);

                $difference =
                    $latestCycle - $previousCycle;


                if (abs($difference) >= 0.05) {

                    $trendMessage .=
                        $difference > 0
                            ? ' Durasi meningkat '
                                . number_format(abs($difference), 1)
                                . ' hari dibanding periode sebelumnya.'
                            : ' Durasi membaik '
                                . number_format(abs($difference), 1)
                                . ' hari dibanding periode sebelumnya.';
                }
            }


            $executiveInsights->push((object) [
                'level' =>
                    (
                        $previousProcurementTrend
                        && $latestCycle
                            > (float) ($previousProcurementTrend->avg_cycle ?? 0)
                    )
                        ? 'warning'
                        : 'info',

                'category' => 'Procurement',

                'title' => 'Performa Procurement Terbaru',

                'message' =>
                    $trendMessage,
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | E. LEAD TIME DEVIATION
        |--------------------------------------------------------------------------
        */

        $lateLeadTimeBranches =
            ($leadTimePerformance ?? collect())
                ->filter(
                    fn($item) =>
                        (float) ($item->avg_difference ?? 0) > 0.05
                );


        if ($lateLeadTimeBranches->isNotEmpty()) {

            $worstLeadTimeBranch =
                $lateLeadTimeBranches
                    ->sortByDesc('avg_difference')
                    ->first();


            $executiveInsights->push((object) [
                'level' => 'warning',
                'category' => 'Lead Time',
                'title' => 'Actual Cycle Melebihi Planning',
                'message' =>
                    number_format($lateLeadTimeBranches->count())
                    . ' cabang memiliki actual procurement cycle '
                    . 'lebih lama dari planning lead time. Selisih terbesar '
                    . 'terjadi di '
                    . ($worstLeadTimeBranch->nama_cabang ?? '-')
                    . ' sebesar +'
                    . number_format(
                        (float) ($worstLeadTimeBranch->avg_difference ?? 0),
                        1
                    )
                    . ' hari.',
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | F. KONDISI TERKENDALI
        |--------------------------------------------------------------------------
        */

        if (
            $executiveInsights->isEmpty()
            && $matrixEvaluatedCount > 0
        ) {

            $executiveInsights->push((object) [
                'level' => 'success',
                'category' => 'Ringkasan',
                'title' => 'Kondisi Operasional Terkendali',
                'message' =>
                    'Tidak ada sinyal prioritas utama dari approval, '
                    . 'risiko persediaan, forecasting, procurement, '
                    . 'atau lead time pada data yang tersedia.',
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | Batasi agar dashboard tetap ringkas
        |--------------------------------------------------------------------------
        */

        $executiveInsights =
            $executiveInsights
                ->take(5)
                ->values();


        return view('superadmin.dashboard', [

            'pageTitle' =>
                'Executive Inventory Dashboard',

            'title' =>
                'Executive Inventory Dashboard',

            'pendingApprovalCount' =>
                $pendingApprovalCount,

            'riskBranchCount' =>
                $riskBranchCount,

            'averageMase' =>
                $averageMase,

            'latestForecastPeriod' =>
                $latestForecastPeriod,

            'forecastPerformanceByBranch' =>
                $forecastPerformanceByBranch,

            'activeProcurementCount' =>
                $activeProcurementCount,

            'averageProcurementCycle' =>
                $averageProcurementCycle,

            'procurementTrend' =>
                $procurementTrend,

            'leadTimePerformance' =>
                $leadTimePerformance,

            'branchRiskMatrix' =>
                $branchRiskMatrix,

            'matrixEvaluatedCount' =>
                $matrixEvaluatedCount,

            'matrixHighPriorityCount' =>
                $matrixHighPriorityCount,

            'matrixControlledCount' =>
                $matrixControlledCount,

            'matrixNoForecastCount' =>
                $matrixNoForecastCount,

            'executiveInsights' =>
                $executiveInsights,

            'pendingApprovals' =>
                $pendingApprovals,

            'branchAttention' =>
                $branchAttention,

            'filterBranches' =>
                $filterBranches,

            'filterBranchId' =>
                $filterBranchId,

            'filterFrom' =>
                $filterFrom,

            'filterTo' =>
                $filterTo,

            'systemProcurementCount' =>
                $systemProcurementCount,

            'manualProcurementCount' =>
                $manualProcurementCount,

            'totalProcurementSource' =>
                $totalProcurementSource,

            'systemProcurementPercent' =>
                $systemProcurementPercent,

            'manualProcurementPercent' =>
                $manualProcurementPercent,

            'procurementCostTrend' =>
                $procurementCostTrend,

            'totalEstimatedProcurementCost' =>
                $totalEstimatedProcurementCost,
            ]);
    }
}