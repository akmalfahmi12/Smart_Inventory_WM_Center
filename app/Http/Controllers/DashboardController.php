<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {

        $branchId = $request->input('branch_id');
        $kategori = $request->input('kategori');
        $tanggalMulai = $request->input('tanggal_mulai');
        $tanggalSelesai = $request->input('tanggal_selesai');


        $branches = DB::table('branches')
            ->orderBy('nama_cabang')
            ->get();


        $categories = DB::table('products')
            ->whereNotNull('kategori')
            ->where('kategori', '!=', '')
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori');

        $totalCabang = DB::table('branches')->count();
        $totalProduk = DB::table('products')->count();

        $totalStokSemuaCabang = DB::table('branch_product_stocks')
            ->sum('stok');


        /*
        |--------------------------------------------------------------------------
        | Ambil periode EOQ terbaru per cabang + produk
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
        | Barang Habis Pakai
        |--------------------------------------------------------------------------
        */

        $totalProdukHabisPakai = DB::table('products')
            ->where('jenis', 'Barang Habis Pakai')
            ->count();


        $totalStokHabisPakai = DB::table('branch_product_stocks')
            ->join(
                'products',
                'branch_product_stocks.product_id',
                '=',
                'products.id'
            )
            ->where(
                'products.jenis',
                'Barang Habis Pakai'
            )
            ->sum('branch_product_stocks.stok');


        /*
        |--------------------------------------------------------------------------
        | Stok benar-benar habis
        |--------------------------------------------------------------------------
        |
        | Ini tetap berdasarkan stok fisik <= 0.
        |
        */

        $stokHabis = DB::table('branch_product_stocks')
            ->join(
                'products',
                'branch_product_stocks.product_id',
                '=',
                'products.id'
            )
            ->where(
                'products.jenis',
                'Barang Habis Pakai'
            )
            ->where(
                'branch_product_stocks.stok',
                '<=',
                0
            )
            ->count();



        $statusBase = function () use (
            $latestEoqPeriods,
            $branchId,
            $kategori
        ) {

            return DB::table('branch_product_stocks')
                ->join(
                    'products',
                    'branch_product_stocks.product_id',
                    '=',
                    'products.id'
                )
                ->leftJoinSub(
                    $latestEoqPeriods,
                    'latest_eoq',
                    function ($join) {
                        $join
                            ->on(
                                'branch_product_stocks.branch_id',
                                '=',
                                'latest_eoq.branch_id'
                            )
                            ->on(
                                'branch_product_stocks.product_id',
                                '=',
                                'latest_eoq.product_id'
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
                                'branch_product_stocks.branch_id'
                            )
                            ->on(
                                'ec.product_id',
                                '=',
                                'branch_product_stocks.product_id'
                            )
                            ->on(
                                'ec.periode',
                                '=',
                                'latest_eoq.latest_periode'
                            );
                    }
                )
                ->where(
                    'products.jenis',
                    'Barang Habis Pakai'
                )

                ->when(
                    $branchId,
                    fn ($query) =>
                        $query->where(
                            'branch_product_stocks.branch_id',
                            $branchId
                        )
                )

                ->when(
                    $kategori,
                    fn ($query) =>
                        $query->where(
                            'products.kategori',
                            $kategori
                        )
                );
        };


        /*
        |--------------------------------------------------------------------------
        | KRITIS
        |--------------------------------------------------------------------------
        */

        $stokKritis = $statusBase()
            ->whereNotNull('ec.safety_stock')
            ->whereColumn(
                'branch_product_stocks.stok',
                '<=',
                'ec.safety_stock'
            )
            ->count();


        /*
        |--------------------------------------------------------------------------
        | WASPADA
        |--------------------------------------------------------------------------
        */

        $stokWaspada = $statusBase()
            ->whereNotNull('ec.safety_stock')
            ->whereNotNull('ec.reorder_point')
            ->whereColumn(
                'branch_product_stocks.stok',
                '>',
                'ec.safety_stock'
            )
            ->whereColumn(
                'branch_product_stocks.stok',
                '<=',
                'ec.reorder_point'
            )
            ->count();


        /*
        |--------------------------------------------------------------------------
        | AMAN
        |--------------------------------------------------------------------------
        */

        $stokAman = $statusBase()
            ->whereNotNull('ec.reorder_point')
            ->whereColumn(
                'branch_product_stocks.stok',
                '>',
                'ec.reorder_point'
            )
            ->count();


        /*
        |--------------------------------------------------------------------------
        | Belum memiliki hasil EOQ / SS / ROP
        |--------------------------------------------------------------------------
        */

        $stokBelumDihitung = $statusBase()
            ->whereNull('ec.id')
            ->count();



        $stokMenipis = $statusBase()
            ->whereNotNull('ec.reorder_point')
            ->whereColumn(
                'branch_product_stocks.stok',
                '<=',
                'ec.reorder_point'
            )
            ->count();


        /*
        |--------------------------------------------------------------------------
        | Barang Tidak Habis Pakai / Aset
        |--------------------------------------------------------------------------
        */

        $totalAset = DB::table('products')
            ->where(
                'jenis',
                'Barang Tidak Habis Pakai'
            )
            ->count();


        $totalUnitAset = DB::table('branch_product_stocks')
            ->join(
                'products',
                'branch_product_stocks.product_id',
                '=',
                'products.id'
            )
            ->where(
                'products.jenis',
                'Barang Tidak Habis Pakai'
            )
            ->sum('branch_product_stocks.stok');


        /*
        |--------------------------------------------------------------------------
        | Ringkasan per cabang
        |--------------------------------------------------------------------------
        */

        $stokPerCabang = DB::table('branches')
            ->leftJoin(
                'branch_product_stocks',
                'branches.id',
                '=',
                'branch_product_stocks.branch_id'
            )
            ->leftJoin(
                'products',
                'branch_product_stocks.product_id',
                '=',
                'products.id'
            )
            ->leftJoinSub(
                $latestEoqPeriods,
                'latest_eoq',
                function ($join) {
                    $join
                        ->on(
                            'branch_product_stocks.branch_id',
                            '=',
                            'latest_eoq.branch_id'
                        )
                        ->on(
                            'branch_product_stocks.product_id',
                            '=',
                            'latest_eoq.product_id'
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
                            'branch_product_stocks.branch_id'
                        )
                        ->on(
                            'ec.product_id',
                            '=',
                            'branch_product_stocks.product_id'
                        )
                        ->on(
                            'ec.periode',
                            '=',
                            'latest_eoq.latest_periode'
                        );
                }
            )
            ->select(
                'branches.id',
                'branches.nama_cabang',

                DB::raw("
                    COUNT(
                        CASE
                            WHEN products.jenis = 'Barang Habis Pakai'
                            THEN branch_product_stocks.product_id
                        END
                    ) as total_barang_habis_pakai
                "),

                DB::raw("
                    COALESCE(
                        SUM(
                            CASE
                                WHEN products.jenis = 'Barang Habis Pakai'
                                THEN branch_product_stocks.stok
                                ELSE 0
                            END
                        ),
                        0
                    ) as total_stok_habis_pakai
                "),

                DB::raw("
                    SUM(
                        CASE
                            WHEN products.jenis = 'Barang Habis Pakai'
                            AND branch_product_stocks.stok <= 0
                            THEN 1
                            ELSE 0
                        END
                    ) as stok_habis
                "),

                DB::raw("
                    SUM(
                        CASE
                            WHEN products.jenis = 'Barang Habis Pakai'
                            AND (
                                ec.safety_stock IS NULL
                                OR ec.reorder_point IS NULL
                            )
                            THEN 1
                            ELSE 0
                        END
                    ) as stok_belum_dihitung
                "),

                /*
                | Compatibility untuk Blade lama:
                | stok_menipis sekarang = stok <= ROP
                */

                DB::raw("
                    SUM(
                        CASE
                            WHEN products.jenis = 'Barang Habis Pakai'
                            AND ec.reorder_point IS NOT NULL
                            AND branch_product_stocks.stok <= ec.reorder_point
                            THEN 1
                            ELSE 0
                        END
                    ) as stok_menipis
                "),

                DB::raw("
                    SUM(
                        CASE
                            WHEN products.jenis = 'Barang Habis Pakai'
                            AND ec.reorder_point IS NOT NULL
                            AND branch_product_stocks.stok > ec.reorder_point
                            THEN 1
                            ELSE 0
                        END
                    ) as stok_aman
                "),

                DB::raw("
                    SUM(
                        CASE
                            WHEN products.jenis = 'Barang Habis Pakai'
                            AND ec.safety_stock IS NOT NULL
                            AND ec.reorder_point IS NOT NULL
                            AND branch_product_stocks.stok > ec.safety_stock
                            AND branch_product_stocks.stok <= ec.reorder_point
                            THEN 1
                            ELSE 0
                        END
                    ) as stok_waspada
                "),

                DB::raw("
                    SUM(
                        CASE
                            WHEN products.jenis = 'Barang Habis Pakai'
                            AND ec.safety_stock IS NOT NULL
                            AND branch_product_stocks.stok <= ec.safety_stock
                            THEN 1
                            ELSE 0
                        END
                    ) as stok_kritis
                "),

                DB::raw("
                    COUNT(
                        CASE
                            WHEN products.jenis = 'Barang Tidak Habis Pakai'
                            THEN branch_product_stocks.product_id
                        END
                    ) as total_aset
                "),

                DB::raw("
                    COALESCE(
                        SUM(
                            CASE
                                WHEN products.jenis = 'Barang Tidak Habis Pakai'
                                THEN branch_product_stocks.stok
                                ELSE 0
                            END
                        ),
                        0
                    ) as total_unit_aset
                ")
            )

            ->when(
                $branchId,
                fn ($query) =>
                    $query->where(
                        'branches.id',
                        $branchId
                    )
            )

            ->when(
                $kategori,
                fn ($query) =>
                    $query->where(
                        'products.kategori',
                        $kategori
                    )
            )

            ->groupBy(
                'branches.id',
                'branches.nama_cabang'
            )
            ->orderBy('branches.nama_cabang')
            ->get();


        $barangStokMenipis = DB::table('branch_product_stocks')
            ->join(
                'branches',
                'branch_product_stocks.branch_id',
                '=',
                'branches.id'
            )
            ->join(
                'products',
                'branch_product_stocks.product_id',
                '=',
                'products.id'
            )
            ->leftJoinSub(
                $latestEoqPeriods,
                'latest_eoq',
                function ($join) {
                    $join
                        ->on(
                            'branch_product_stocks.branch_id',
                            '=',
                            'latest_eoq.branch_id'
                        )
                        ->on(
                            'branch_product_stocks.product_id',
                            '=',
                            'latest_eoq.product_id'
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
                            'branch_product_stocks.branch_id'
                        )
                        ->on(
                            'ec.product_id',
                            '=',
                            'branch_product_stocks.product_id'
                        )
                        ->on(
                            'ec.periode',
                            '=',
                            'latest_eoq.latest_periode'
                        );
                }
            )
            ->select(
                'branches.nama_cabang',
                'products.nama_barang',
                'products.sku',
                'products.kategori',
                'products.jenis',

                'branch_product_stocks.stok',

                'ec.safety_stock',
                'ec.reorder_point',
                'ec.eoq_result',
                'ec.lead_time',
                'ec.periode',

                DB::raw("
                    CASE
                        WHEN branch_product_stocks.stok <= ec.safety_stock
                            THEN 'Kritis'

                        WHEN branch_product_stocks.stok <= ec.reorder_point
                            THEN 'Waspada'

                        ELSE 'Aman'
                    END as status_stok
                ")
            )
            ->where(
                'products.jenis',
                'Barang Habis Pakai'
            )
            ->whereNotNull(
                'ec.reorder_point'
            )
            ->whereColumn(
                'branch_product_stocks.stok',
                '<=',
                'ec.reorder_point'
            )
            ->orderByRaw("
                CASE
                    WHEN branch_product_stocks.stok <= ec.safety_stock
                    THEN 0
                    ELSE 1
                END
            ")
            ->orderBy('branches.nama_cabang')
            ->orderBy('branch_product_stocks.stok')
            ->limit(20)
            ->get();

            /*
|--------------------------------------------------------------------------
| FORECASTING & DEMAND INTELLIGENCE
|--------------------------------------------------------------------------
*/


/*
|--------------------------------------------------------------------------
| Base klasifikasi demand sesuai filter
|--------------------------------------------------------------------------
*/

$classificationBase = DB::table('demand_classifications as dc')

    ->join(
        'products as p',
        'dc.product_id',
        '=',
        'p.id'
    )

    ->when(
        $branchId,
        fn ($query) =>
            $query->where(
                'dc.branch_id',
                $branchId
            )
    )

    ->when(
        $kategori,
        fn ($query) =>
            $query->where(
                'p.kategori',
                $kategori
            )
    );


/*
|--------------------------------------------------------------------------
| Periode klasifikasi terbaru sesuai filter
|--------------------------------------------------------------------------
*/

$latestClassificationPeriod =
    (clone $classificationBase)
        ->max('dc.period_end');


/*
|--------------------------------------------------------------------------
| Default jumlah metode forecast
|--------------------------------------------------------------------------
*/

$forecastMethodCounts = collect([
    'SES' => 0,
    'SBA' => 0,
]);


/*
|--------------------------------------------------------------------------
| Default klasifikasi pola demand
|--------------------------------------------------------------------------
*/

$demandPatternCounts = collect([
    'smooth' => 0,
    'erratic' => 0,
    'intermittent' => 0,
    'lumpy' => 0,
]);


/*
|--------------------------------------------------------------------------
| Statistik klasifikasi periode terbaru
|--------------------------------------------------------------------------
*/

if ($latestClassificationPeriod) {

    $rawMethodCounts =
        (clone $classificationBase)

            ->whereDate(
                'dc.period_end',
                $latestClassificationPeriod
            )

            ->whereNotNull(
                'dc.forecast_method'
            )

            ->selectRaw("
                UPPER(dc.forecast_method) as metode,
                COUNT(*) as total
            ")

            ->groupBy(
                DB::raw('UPPER(dc.forecast_method)')
            )

            ->pluck(
                'total',
                'metode'
            );


    $forecastMethodCounts['SES'] =
        (int) ($rawMethodCounts['SES'] ?? 0);

    $forecastMethodCounts['SBA'] =
        (int) ($rawMethodCounts['SBA'] ?? 0);



    /*
    |--------------------------------------------------------------------------
    | Smooth / Erratic / Intermittent / Lumpy
    |--------------------------------------------------------------------------
    */

    $rawPatternCounts =
        (clone $classificationBase)

            ->whereDate(
                'dc.period_end',
                $latestClassificationPeriod
            )

            ->whereNotNull(
                'dc.demand_pattern'
            )

            ->selectRaw("
                LOWER(dc.demand_pattern) as pola,
                COUNT(*) as total
            ")

            ->groupBy(
                DB::raw('LOWER(dc.demand_pattern)')
            )

            ->pluck(
                'total',
                'pola'
            );


    $demandPatternCounts['smooth'] =
        (int) ($rawPatternCounts['smooth'] ?? 0);

    $demandPatternCounts['erratic'] =
        (int) ($rawPatternCounts['erratic'] ?? 0);

    $demandPatternCounts['intermittent'] =
        (int) ($rawPatternCounts['intermittent'] ?? 0);

    $demandPatternCounts['lumpy'] =
        (int) ($rawPatternCounts['lumpy'] ?? 0);
}


/*
|--------------------------------------------------------------------------
| Base hasil forecasting sesuai filter
|--------------------------------------------------------------------------
*/

$forecastBase = DB::table('forecast_results as fr')

    ->join(
        'products as p',
        'fr.product_id',
        '=',
        'p.id'
    )

    ->when(
        $branchId,
        fn ($query) =>
            $query->where(
                'fr.branch_id',
                $branchId
            )
    )

    ->when(
        $kategori,
        fn ($query) =>
            $query->where(
                'p.kategori',
                $kategori
            )
    );


/*
|--------------------------------------------------------------------------
| Periode forecast terbaru sesuai filter
|--------------------------------------------------------------------------
*/

$latestForecastPeriod =
    (clone $forecastBase)
        ->max('fr.periode');


/*
|--------------------------------------------------------------------------
| Default statistik forecast
|--------------------------------------------------------------------------
*/

$forecastStats = (object) [
    'total_forecast' => 0,
    'avg_mase' => null,
    'avg_alpha' => null,
];

$forecastErrorTertinggi = collect();


/*
|--------------------------------------------------------------------------
| Statistik forecast periode terbaru
|--------------------------------------------------------------------------
*/

if ($latestForecastPeriod) {

    $forecastStats =
        (clone $forecastBase)

            ->where(
                'fr.periode',
                $latestForecastPeriod
            )

            ->selectRaw("
                COUNT(*) as total_forecast,
                AVG(fr.mase) as avg_mase,
                AVG(fr.alpha) as avg_alpha
            ")

            ->first();



    /*
    |--------------------------------------------------------------------------
    | 5 forecast dengan MASE tertinggi
    |--------------------------------------------------------------------------
    */

    $forecastErrorTertinggi =
        (clone $forecastBase)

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
                'p.nama_barang',
                'p.sku',

                'b.nama_cabang',

                'fr.metode',
                'fr.alpha',
                'fr.hasil_forecast',
                'fr.mase',
                'fr.periode'
            )

            ->orderByDesc(
                'fr.mase'
            )

            ->limit(5)

            ->get();
}

        /*
        |--------------------------------------------------------------------------
        | PROCUREMENT CONTROL
        |--------------------------------------------------------------------------
        */


        /*
        |--------------------------------------------------------------------------
        | Request yang sudah disetujui dan belum dibuat pengadaannya
        |--------------------------------------------------------------------------
        */

        $procurementReadyCount = DB::table('item_requests as ir')

    ->join(
        'products as p',
        'ir.product_id',
        '=',
        'p.id'
    )

    ->where(
        'ir.status',
        'approved'
    )

    ->whereNotExists(function ($query) {

        $query->select(DB::raw(1))
            ->from('procurements as pr')
            ->whereColumn(
                'pr.item_request_id',
                'ir.id'
            );

    })

    ->when(
        $branchId,
        fn ($query) =>
            $query->where(
                'ir.branch_id',
                $branchId
            )
    )

    ->when(
        $kategori,
        fn ($query) =>
            $query->where(
                'p.kategori',
                $kategori
            )
    )

    ->count('ir.id');


        /*
|--------------------------------------------------------------------------
| Base procurement
|--------------------------------------------------------------------------
*/

$procurementBase = DB::table('procurements as pr')

    ->join(
        'products as p',
        'pr.product_id',
        '=',
        'p.id'
    )

    ->when(
        $branchId,
        fn ($query) =>
            $query->where(
                'pr.branch_id',
                $branchId
            )
    )

    ->when(
        $kategori,
        fn ($query) =>
            $query->where(
                'p.kategori',
                $kategori
            )
    );


$procurementDiprosesCount =
    (clone $procurementBase)
        ->where(
            'pr.status',
            'diproses'
        )
        ->count('pr.id');


$procurementDikirimCount =
    (clone $procurementBase)
        ->where(
            'pr.status',
            'dikirim'
        )
        ->count('pr.id');


$activeProcurements =
    (clone $procurementBase)

        ->join(
            'branches as b',
            'pr.branch_id',
            '=',
            'b.id'
        )

        ->whereIn(
            'pr.status',
            [
                'diproses',
                'dikirim'
            ]
        )

        ->select(
            'pr.id',

            'p.nama_barang',
            'p.sku',
            'p.satuan',

            'b.nama_cabang',

            'pr.jumlah',
            'pr.status',
            'pr.sumber',

            'pr.tanggal_pengadaan',
            'pr.tanggal_dikirim',
            'pr.created_at'
        )

        ->orderByRaw("
            CASE
                WHEN pr.status = 'dikirim' THEN 1
                WHEN pr.status = 'diproses' THEN 2
                ELSE 3
            END
        ")

        ->orderByDesc(
            'pr.created_at'
        )

        ->limit(8)

        ->get();


/*
|--------------------------------------------------------------------------
| PERMINTAAN & REKOMENDASI PENGADAAN
|--------------------------------------------------------------------------
*/


/*
|--------------------------------------------------------------------------
| Base query rekomendasi sistem
|--------------------------------------------------------------------------
|
| Logika dibuat sama dengan halaman Permintaan:
| - Barang Habis Pakai
| - EOQ / SS / ROP tersedia
| - stok <= ROP
| - belum pernah ditinjau pada periode yang sama
| - tidak sedang punya request aktif
|
*/

$systemRecommendationBase = DB::table('branch_product_stocks as bps')

    ->join(
        'branches as b',
        'bps.branch_id',
        '=',
        'b.id'
    )

    ->join(
        'products as p',
        'bps.product_id',
        '=',
        'p.id'
    )

    ->joinSub(
        $latestEoqPeriods,
        'latest_request_eoq',
        function ($join) {

            $join
                ->on(
                    'bps.branch_id',
                    '=',
                    'latest_request_eoq.branch_id'
                )
                ->on(
                    'bps.product_id',
                    '=',
                    'latest_request_eoq.product_id'
                );

        }
    )

    ->join(
        'eoq_calculations as request_ec',
        function ($join) {

            $join
                ->on(
                    'request_ec.branch_id',
                    '=',
                    'bps.branch_id'
                )
                ->on(
                    'request_ec.product_id',
                    '=',
                    'bps.product_id'
                )
                ->on(
                    'request_ec.periode',
                    '=',
                    'latest_request_eoq.latest_periode'
                );

        }
    )

    ->where(
        'p.jenis',
        'Barang Habis Pakai'
    )

        ->when(
        $branchId,
        fn ($query) =>
            $query->where(
                'bps.branch_id',
                $branchId
            )
    )

    ->when(
        $kategori,
        fn ($query) =>
            $query->where(
                'p.kategori',
                $kategori
            )
    )

    ->whereNotNull(
        'request_ec.eoq_result'
    )

    ->whereNotNull(
        'request_ec.safety_stock'
    )

    ->whereNotNull(
        'request_ec.reorder_point'
    )

    ->whereColumn(
        'bps.stok',
        '<=',
        'request_ec.reorder_point'
    )


    /*
    |--------------------------------------------------------------------------
    | Sudah pernah ditinjau pada periode tersebut
    |--------------------------------------------------------------------------
    */

    ->whereNotExists(function ($query) {

        $query
            ->select(DB::raw(1))
            ->from('item_requests as system_ir')

            ->whereColumn(
                'system_ir.branch_id',
                'bps.branch_id'
            )

            ->whereColumn(
                'system_ir.product_id',
                'bps.product_id'
            )

            ->where(
                'system_ir.source',
                'system'
            )

            ->whereColumn(
                'system_ir.recommendation_period',
                'request_ec.periode'
            );

    })


    /*
    |--------------------------------------------------------------------------
    | Jangan tampil kalau masih ada request aktif
    |--------------------------------------------------------------------------
    */

    ->whereNotExists(function ($query) {

        $query
            ->select(DB::raw(1))
            ->from('item_requests as ir')

            ->whereColumn(
                'ir.branch_id',
                'bps.branch_id'
            )

            ->whereColumn(
                'ir.product_id',
                'bps.product_id'
            )

            ->where(function ($statusQuery) {

                $statusQuery

                    ->where(
                        'ir.status',
                        'pending'
                    )

                    ->orWhere(function ($approvedQuery) {

                        $approvedQuery

                            ->where(
                                'ir.status',
                                'approved'
                            )

                            ->where(function ($deliveryQuery) {

                                $deliveryQuery

                                    ->whereNull(
                                        'ir.delivery_status'
                                    )

                                    ->orWhere(
                                        'ir.delivery_status',
                                        '!=',
                                        'diterima'
                                    );

                            });

                    });

            });

    });



/*
|--------------------------------------------------------------------------
| Jumlah rekomendasi sistem aktif
|--------------------------------------------------------------------------
*/

$systemRecommendationCount =
    (clone $systemRecommendationBase)
        ->count();



/*
|--------------------------------------------------------------------------
| Preview rekomendasi sistem
|--------------------------------------------------------------------------
*/

$systemRecommendationPreview =
    (clone $systemRecommendationBase)

        ->select(
            'bps.branch_id',
            'bps.product_id',
            'bps.stok',

            'b.nama_cabang',

            'p.nama_barang',
            'p.sku',
            'p.satuan',

            'request_ec.periode',
            'request_ec.eoq_result',
            'request_ec.safety_stock',
            'request_ec.reorder_point',
            'request_ec.lead_time',

            DB::raw("
                CASE

                    WHEN bps.stok <= request_ec.safety_stock
                        THEN 'Kritis'

                    ELSE 'Waspada'

                END as status_stok
            ")
        )

        ->orderByRaw("
            CASE

                WHEN bps.stok <= request_ec.safety_stock
                    THEN 0

                ELSE 1

            END
        ")

        ->orderBy(
            'b.nama_cabang'
        )

        ->orderBy(
            'p.nama_barang'
        )

        ->limit(4)

        ->get();



        /*
        |--------------------------------------------------------------------------
        | Permintaan manual aktif
        |--------------------------------------------------------------------------
        */

        $manualRequestCount = DB::table('item_requests')
            ->where(
                'source',
                'manual'
            )
            ->where(
                'status',
                'pending'
            )
            ->count();



        /*
        |--------------------------------------------------------------------------
        | Preview permintaan manual
        |--------------------------------------------------------------------------
        */

        $manualRequestPreview = DB::table('item_requests as ir')

            ->join(
                'products as p',
                'ir.product_id',
                '=',
                'p.id'
            )

            ->join(
                'branches as b',
                'ir.branch_id',
                '=',
                'b.id'
            )

            ->leftJoin(
                'users as u',
                'ir.user_id',
                '=',
                'u.id'
            )

            ->where(
                'ir.source',
                'manual'
            )

            ->where(
                'ir.status',
                'pending'
            )

            ->select(
                'ir.id',
                'ir.jumlah',
                'ir.tanggal_pengajuan',
                'ir.escalated_at',

                'p.nama_barang',
                'p.sku',
                'p.satuan',

                'b.nama_cabang',

                'u.name as requester_name'
            )

            /*
            |--------------------------------------------------------------------------
            | Yang belum ditinjau GA tampil lebih dahulu
            |--------------------------------------------------------------------------
            */

            ->orderByRaw("
                CASE

                    WHEN ir.escalated_at IS NULL
                        THEN 0

                    ELSE 1

                END
            ")

            ->orderByDesc(
                'ir.tanggal_pengajuan'
            )

            ->limit(4)

            ->get();

            /*
|--------------------------------------------------------------------------
| Transaksi terbaru sesuai filter
|--------------------------------------------------------------------------
*/

$transaksiTerbaru = DB::table('stock_transactions as st')

    ->join(
        'products as p',
        'st.product_id',
        '=',
        'p.id'
    )

    ->join(
        'branches as b',
        'st.branch_id',
        '=',
        'b.id'
    )

    ->when(
        $branchId,
        fn ($query) =>
            $query->where(
                'st.branch_id',
                $branchId
            )
    )

    ->when(
        $kategori,
        fn ($query) =>
            $query->where(
                'p.kategori',
                $kategori
            )
    )

    ->when(
        $tanggalMulai,
        fn ($query) =>
            $query->whereDate(
                'st.tanggal',
                '>=',
                $tanggalMulai
            )
    )

    ->when(
        $tanggalSelesai,
        fn ($query) =>
            $query->whereDate(
                'st.tanggal',
                '<=',
                $tanggalSelesai
            )
    )

    ->select(
        'st.id',
        'st.tanggal',
        'st.tipe',
        'st.jumlah',

        'p.nama_barang',
        'p.sku',

        'b.nama_cabang'
    )

    ->orderByDesc(
        'st.tanggal'
    )

    ->orderByDesc(
        'st.id'
    )

    ->limit(8)

    ->get();

        return view('dashboard.dashboard', [
            'pageTitle' => 'Dashboard Admin',
            'title' => 'Dashboard Admin',

            'totalCabang' => $totalCabang,
            'totalProduk' => $totalProduk,
            'totalStokSemuaCabang' => $totalStokSemuaCabang,

            'totalProdukHabisPakai' => $totalProdukHabisPakai,
            'totalStokHabisPakai' => $totalStokHabisPakai,

            'stokHabis' => $stokHabis,

            // Legacy variable sementara
            'stokMenipis' => $stokMenipis,

            // Status baru
            'stokAman' => $stokAman,
            'stokWaspada' => $stokWaspada,
            'stokKritis' => $stokKritis,
            'stokBelumDihitung' => $stokBelumDihitung,

            'totalAset' => $totalAset,
            'totalUnitAset' => $totalUnitAset,

            'stokPerCabang' => $stokPerCabang,
            'barangStokMenipis' => $barangStokMenipis,

            'latestClassificationPeriod' => $latestClassificationPeriod,
            'forecastMethodCounts' => $forecastMethodCounts,
            'demandPatternCounts' => $demandPatternCounts,

            'latestForecastPeriod' => $latestForecastPeriod,
            'forecastStats' => $forecastStats,
            'forecastErrorTertinggi' => $forecastErrorTertinggi,

            'procurementReadyCount' => $procurementReadyCount,
            'procurementDiprosesCount' => $procurementDiprosesCount,
            'procurementDikirimCount' => $procurementDikirimCount,
            'activeProcurements' => $activeProcurements,

            'systemRecommendationCount' => $systemRecommendationCount,
            'systemRecommendationPreview' => $systemRecommendationPreview,

            'manualRequestCount' => $manualRequestCount,
            'manualRequestPreview' => $manualRequestPreview,

            'branches' => $branches,
            'categories' => $categories,

            'branchId' => $branchId,
            'kategori' => $kategori,
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,

            'transaksiTerbaru' => $transaksiTerbaru,
        ]);
    }
}