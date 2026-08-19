<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\ForecastResult;
use App\Models\EoqCalculation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class EoqController extends Controller
{
    public function index(Request $request)
    {
        $branches = Branch::orderBy('nama_cabang')->get();

        $selectedBranchId = $request->input('branch_id');

        $eoqData = collect();

        $latestForecastPeriod = null;

        if ($selectedBranchId) {

            /*
            |--------------------------------------------------------------------------
            | Ambil periode forecast terbaru
            |--------------------------------------------------------------------------
            */

            $latestForecastPeriod = ForecastResult::where(
                'branch_id',
                $selectedBranchId
            )->max('periode');


            /*
            |--------------------------------------------------------------------------
            | Ambil hasil forecast terbaru
            |--------------------------------------------------------------------------
            */

            if ($latestForecastPeriod !== null) {

                $forecastResults = ForecastResult::with([
                    'product',
                    'classification',
                ])
                    ->where('branch_id', $selectedBranchId)
                    ->where('periode', $latestForecastPeriod)
                    ->get();


                /*
                |--------------------------------------------------------------------------
                | Hitung parameter setiap barang
                |--------------------------------------------------------------------------
                */

                foreach ($forecastResults as $forecast) {

                    $product = $forecast->product;

                    if (!$product) {
                        continue;
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Demand (D)
                    |--------------------------------------------------------------------------
                    |
                    | Demand berasal dari hasil forecast periode berikutnya.
                    | Karena barang dicatat dalam satuan unit, forecast dibulatkan
                    | ke atas.
                    |
                    */

                    $demand = max(
                        0,
                        (int) ceil((float) $forecast->hasil_forecast)
                    );


                    /*
                    |--------------------------------------------------------------------------
                    | Ordering Cost (S)
                    |--------------------------------------------------------------------------
                    */

                    $orderingCost = (float) (
                        $product->biaya_pemesanan ?? 0
                    );


                    /*
                    |--------------------------------------------------------------------------
                    | Holding Cost (H)
                    |--------------------------------------------------------------------------
                    |
                    | Biaya penyimpanan pada master barang berbasis tahunan.
                    | Karena demand adalah kebutuhan satu bulan, biaya penyimpanan
                    | dikonversi menjadi biaya per unit per bulan.
                    |
                    */

                    $holdingCostAnnual = (float) (
                        $product->biaya_penyimpanan ?? 0
                    );

                    $holdingCostMonthly = $holdingCostAnnual > 0
                        ? $holdingCostAnnual / 12
                        : 0;


                    /*
                    |--------------------------------------------------------------------------
                    | Economic Order Quantity
                    |--------------------------------------------------------------------------
                    |
                    | EOQ = sqrt((2 × D × S) / H)
                    |
                    */

                    $eoqResult = 0;

                    if (
                        $demand > 0
                        && $orderingCost > 0
                        && $holdingCostMonthly > 0
                    ) {

                        $eoqResult = (int) round(
                            sqrt(
                                (2 * $demand * $orderingCost)
                                / $holdingCostMonthly
                            )
                        );
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Periode histori forecasting
                    |--------------------------------------------------------------------------
                    */

                    $classification = $forecast->classification;

                    $historyStart = $classification
                        ? $classification->period_start
                        : null;

                    $historyEnd = $classification
                        ? $classification->period_end
                        : null;


                    /*
                    |--------------------------------------------------------------------------
                    | Historical Usage untuk Safety Stock
                    |--------------------------------------------------------------------------
                    |
                    | Metode disamakan dengan BAB 4:
                    |
                    | 1. Penggunaan direkap per bulan.
                    | 2. Rata-rata dihitung dari seluruh bulan histori,
                    |    termasuk bulan dengan penggunaan 0.
                    | 3. Pemakaian maksimum diambil dari total penggunaan
                    |    bulanan terbesar.
                    | 4. Nilai bulanan dikonversi menjadi harian dengan
                    |    asumsi 30 hari per bulan.
                    |
                    */

                    $maxMonthlyUsage = 0;
                    $avgMonthlyUsage = 0;

                    $maxDailyUsage = 0;
                    $avgDailyUsage = 0;


                    if ($historyStart && $historyEnd) {

                        /*
                        |--------------------------------------------------------------------------
                        | Batas histori
                        |--------------------------------------------------------------------------
                        */

                        $historyStartDate = Carbon::parse($historyStart)
                            ->startOfMonth();

                        $historyEndDate = Carbon::parse($historyEnd)
                            ->endOfMonth();


                        /*
                        |--------------------------------------------------------------------------
                        | Total penggunaan setiap bulan
                        |--------------------------------------------------------------------------
                        */

                        $monthlyUsage = DB::table('stock_transactions')
                            ->selectRaw(
                                "DATE_FORMAT(tanggal, '%Y-%m') as usage_month,
                                SUM(jumlah) as total_usage"
                            )
                            ->where(
                                'branch_id',
                                $selectedBranchId
                            )
                            ->where(
                                'product_id',
                                $product->id
                            )
                            ->where(
                                'tipe',
                                'keluar'
                            )
                            ->whereBetween(
                                'tanggal',
                                [
                                    $historyStartDate,
                                    $historyEndDate,
                                ]
                            )
                            ->groupByRaw(
                                "DATE_FORMAT(tanggal, '%Y-%m')"
                            )
                            ->get();


                        /*
                        |--------------------------------------------------------------------------
                        | Total seluruh pemakaian
                        |--------------------------------------------------------------------------
                        */

                        $totalUsage = (float) $monthlyUsage
                            ->sum('total_usage');


                        /*
                        |--------------------------------------------------------------------------
                        | Jumlah seluruh periode bulan
                        |--------------------------------------------------------------------------
                        |
                        | Bulan tanpa transaksi tetap dihitung sebagai periode,
                        | sehingga rata-rata Safety Stock berbeda dengan rata-rata
                        | yang dipakai dalam CV².
                        |
                        */

                        $totalMonths = (int) Carbon::parse($historyStart)
                            ->startOfMonth()
                            ->diffInMonths(
                                Carbon::parse($historyEnd)
                                    ->startOfMonth()
                            ) + 1;


                        /*
                        |--------------------------------------------------------------------------
                        | Rata-rata penggunaan per bulan
                        |--------------------------------------------------------------------------
                        */

                        if ($totalMonths > 0) {

                            $avgMonthlyUsage =
                                $totalUsage / $totalMonths;
                        }


                        /*
                        |--------------------------------------------------------------------------
                        | Pemakaian maksimum per bulan
                        |--------------------------------------------------------------------------
                        */

                        $maxMonthlyUsage = (float) (
                            $monthlyUsage->max('total_usage') ?? 0
                        );


                        /*
                        |--------------------------------------------------------------------------
                        | Konversi bulanan menjadi harian
                        |--------------------------------------------------------------------------
                        |
                        | Asumsi penelitian: 1 bulan = 30 hari.
                        |
                        */

                        $avgDailyUsage =
                            $avgMonthlyUsage / 30;

                        $maxDailyUsage =
                            $maxMonthlyUsage / 30;
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Rata-rata Lead Time
                    |--------------------------------------------------------------------------
                    */

                    $averageLeadTime = DB::table('procurements')
                        ->where(
                            'branch_id',
                            $selectedBranchId
                        )
                        ->where(
                            'product_id',
                            $product->id
                        )
                        ->whereNotNull(
                            'tanggal_pengadaan'
                        )
                        ->whereNotNull(
                            'tanggal_diterima'
                        )
                        ->whereColumn(
                            'tanggal_diterima',
                            '>=',
                            'tanggal_pengadaan'
                        )
                        ->selectRaw(
                            'AVG(
                                COALESCE(
                                    lead_time_hari,
                                    DATEDIFF(
                                        tanggal_diterima,
                                        tanggal_pengadaan
                                    )
                                )
                            ) as avg_lead_time'
                        )
                        ->value('avg_lead_time');


                    $leadTime = $averageLeadTime !== null
                        ? max(
                            0,
                            (int) round($averageLeadTime)
                        )
                        : null;


                    /*
                    |--------------------------------------------------------------------------
                    | Safety Stock
                    |--------------------------------------------------------------------------
                    |
                    | SS =
                    | (Max Daily Usage - Average Daily Usage)
                    | × Lead Time
                    |
                    | Nilai mentah disimpan sementara untuk menghitung ROP.
                    | Hasil SS yang ditampilkan/disimpan dibulatkan ke atas.
                    |
                    */

                    $safetyStockRaw = null;
                    $safetyStock = null;


                    if ($leadTime !== null) {

                        $safetyStockRaw = max(
                            0,
                            (
                                $maxDailyUsage
                                - $avgDailyUsage
                            )
                            * $leadTime
                        );


                        $safetyStock = (int) ceil(
                            $safetyStockRaw
                        );
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Forecast Demand per Hari
                    |--------------------------------------------------------------------------
                    |
                    | Demand operasional yang telah dibulatkan dibagi 30 hari
                    | sesuai metode yang digunakan pada BAB 4.
                    |
                    */

                    $forecastDailyDemand =
                        $demand / 30;


                    /*
                    |--------------------------------------------------------------------------
                    | Reorder Point
                    |--------------------------------------------------------------------------
                    |
                    | ROP =
                    | (Demand Harian × Lead Time)
                    | + Safety Stock
                    |
                    | ROP menggunakan Safety Stock sebelum pembulatan agar
                    | tidak terjadi pembulatan dua kali.
                    |
                    */

                    $reorderPoint = null;


                    if (
                        $leadTime !== null
                        && $safetyStockRaw !== null
                    ) {

                        $reorderPoint = (int) ceil(
                            (
                                $forecastDailyDemand
                                * $leadTime
                            )
                            + $safetyStockRaw
                        );
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Simpan hasil perhitungan
                    |--------------------------------------------------------------------------
                    */

                    EoqCalculation::updateOrCreate(
                        [
                            'branch_id' =>
                                $selectedBranchId,

                            'product_id' =>
                                $product->id,

                            'periode' =>
                                $forecast->periode,
                        ],
                        [
                            'forecast_result_id' =>
                                $forecast->id,

                            'demand' =>
                                $demand,

                            'ordering_cost' =>
                                $orderingCost,

                            'holding_cost' =>
                                $holdingCostMonthly,

                            'eoq_result' =>
                                $eoqResult,

                            'lead_time' =>
                                $leadTime,

                            'safety_stock' =>
                                $safetyStock,

                            'reorder_point' =>
                                $reorderPoint,
                        ]
                    );


                    /*
                    |--------------------------------------------------------------------------
                    | Data untuk Blade
                    |--------------------------------------------------------------------------
                    */

                    $eoqData->push((object) [

                        'product_id' =>
                            $product->id,

                        'nama_barang' =>
                            $product->nama_barang,

                        'sku' =>
                            $product->sku,

                        'kategori' =>
                            $product->kategori,

                        'satuan' =>
                            $product->satuan,


                        // Forecasting
                        'forecast_period' =>
                            $forecast->periode,

                        'forecast_method' =>
                            $forecast->metode,

                        'alpha' =>
                            $forecast->alpha,

                        'mase' =>
                            $forecast->mase,

                        'hasil_forecast' =>
                            (float) $forecast->hasil_forecast,


                        // EOQ
                        'demand' =>
                            $demand,

                        'biaya_pemesanan' =>
                            $orderingCost,

                        'biaya_penyimpanan_tahunan' =>
                            $holdingCostAnnual,

                        'biaya_penyimpanan' =>
                            $holdingCostMonthly,

                        'eoq_result' =>
                            $eoqResult,


                        // Historical Usage
                        'max_monthly_usage' =>
                            $maxMonthlyUsage,

                        'avg_monthly_usage' =>
                            $avgMonthlyUsage,

                        'max_daily_usage' =>
                            $maxDailyUsage,

                        'avg_daily_usage' =>
                            $avgDailyUsage,


                        // ROP
                        'forecast_daily_demand' =>
                            $forecastDailyDemand,

                        'lead_time' =>
                            $leadTime,

                        'safety_stock' =>
                            $safetyStock,

                        'reorder_point' =>
                            $reorderPoint,
                    ]);
                }


                /*
                |--------------------------------------------------------------------------
                | Urutkan berdasarkan nama barang
                |--------------------------------------------------------------------------
                */

                $eoqData = $eoqData
                    ->sortBy('nama_barang')
                    ->values();
            }
        }


        return view('eoq.index', [

            'pageTitle' =>
                'Kalkulasi EOQ Otomatis',

            'title' =>
                'Daftar EOQ Barang',

            'branches' =>
                $branches,

            'selectedBranchId' =>
                $selectedBranchId,

            'latestForecastPeriod' =>
                $latestForecastPeriod,

            'eoqData' =>
                $eoqData,
        ]);
    }
}