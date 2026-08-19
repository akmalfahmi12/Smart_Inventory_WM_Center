<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\ForecastingService;
use App\Services\DemandClassificationService;
use App\Models\DemandClassification;
use App\Models\ForecastResult;

class ForecastingController extends Controller
{
    protected $forecastingService;
    protected $demandClassificationService;

    public function __construct(
        ForecastingService $forecastingService,
        DemandClassificationService $demandClassificationService
    ) {
        $this->forecastingService =
            $forecastingService;

        $this->demandClassificationService =
            $demandClassificationService;
    }

    public function index(Request $request)
    {
        $branchId =
            $request->branch_id;

        $productId =
            $request->product_id;

        $firstUsageDate = DB::table('stock_transactions')
            ->where('tipe', 'keluar')
            ->min('tanggal');

        $lastUsageDate = DB::table('stock_transactions')
            ->where('tipe', 'keluar')
            ->max('tanggal');

        $tanggalMulai = $request->tanggal_mulai
            ?? ($firstUsageDate
                ? Carbon::parse($firstUsageDate)->startOfMonth()->toDateString()
                : now()->subMonths(11)->startOfMonth()->toDateString());

        $tanggalSelesai = $request->tanggal_selesai
            ?? ($lastUsageDate
                ? Carbon::parse($lastUsageDate)->endOfMonth()->toDateString()
                : now()->endOfMonth()->toDateString());


        /*
        |--------------------------------------------------------------------------
        | Default state
        |--------------------------------------------------------------------------
        */

        $alpha = null;

        $branches =
            DB::table('branches')
                ->orderBy('nama_cabang')
                ->get();

        $products =
            DB::table('products')
                ->join(
                    'stock_transactions',
                    'products.id',
                    '=',
                    'stock_transactions.product_id'
                )
                ->when(
                    $branchId,
                    function ($query) use ($branchId) {
                        $query->where(
                            'stock_transactions.branch_id',
                            $branchId
                        );
                    }
                )
                ->where(
                    'stock_transactions.tipe',
                    'keluar'
                )
                ->select(
                    'products.id',
                    'products.nama_barang',
                    'products.sku',
                    'products.satuan'
                )
                ->distinct()
                ->orderBy('products.nama_barang')
                ->get();

        $selectedBranch = null;
        $selectedProduct = null;

        $summaryRows = collect();
        $detailRows = collect();

        $mase = null;
        $nextForecast = null;
        $nextForecastRounded = null;
        $nextPeriod = null;

        $adi = null;
        $cv2 = null;
        $demandPattern = null;
        $forecastMethod = null;

        $calibrationResults = [];

        $trainingPeriods = null;
        $validationPeriods = null;

        $trainingPeriodStart = null;
        $trainingPeriodEnd = null;

        $validationPeriodStart = null;
        $validationPeriodEnd = null;


        if ($branchId) {

            $selectedBranch =
                DB::table('branches')
                    ->where('id', $branchId)
                    ->first();


            /*
            |--------------------------------------------------------------------------
            | DETAIL SATU BARANG
            |--------------------------------------------------------------------------
            */

            if ($productId) {

                $selectedProduct =
                    DB::table('products')
                        ->where('id', $productId)
                        ->first();

                $actualData =
                    $this->forecastingService
                        ->getActualDataForProduct(
                            $branchId,
                            $productId,
                            $tanggalMulai,
                            $tanggalSelesai
                        );


                /*
                |--------------------------------------------------------------------------
                | Split histori
                |--------------------------------------------------------------------------
                */

                $historySplit =
                    $this->forecastingService
                        ->splitHistoryForValidation(
                            $actualData
                        );

                $trainingData =
                    $historySplit['training_data'];

                $trainingPeriods =
                    $historySplit['training_periods'];

                $validationPeriods =
                    $historySplit['validation_periods'];

                $trainingPeriodStart =
                    $historySplit['training_period_start'];

                $trainingPeriodEnd =
                    $historySplit['training_period_end'];

                $validationPeriodStart =
                    $historySplit['validation_period_start'];

                $validationPeriodEnd =
                    $historySplit['validation_period_end'];


                /*
                |--------------------------------------------------------------------------
                | ADI + CV² HANYA DARI TRAINING
                |--------------------------------------------------------------------------
                */

                $trainingDemands =
                    collect($trainingData)
                        ->pluck('aktual')
                        ->map(
                            fn ($value) =>
                                (int) $value
                        )
                        ->toArray();

                $classification =
                    $this->demandClassificationService
                        ->calculate(
                            $trainingDemands
                        );

                $adi =
                    $classification['adi'];

                $cv2 =
                    $classification['cv2'];

                $demandPattern =
                    $classification['demand_pattern'];

                $forecastMethod =
                    $classification['forecast_method'];


                /*
                |--------------------------------------------------------------------------
                | Data training belum cukup
                |--------------------------------------------------------------------------
                */

                if ($forecastMethod === null) {

                    $result = [
                        'rows' =>
                            collect($actualData)
                                ->map(
                                    function ($data) {
                                        return (object) [
                                            'periode' =>
                                                $data['periode'],

                                            'nama_periode' =>
                                                $data['nama_periode'],

                                            'aktual' =>
                                                $data['aktual'],

                                            'forecast' =>
                                                null,

                                            'error' =>
                                                null,

                                            'demand_estimate' =>
                                                null,

                                            'interval_estimate' =>
                                                null,
                                        ];
                                    }
                                ),

                        'mase' => null,
                        'next_forecast' => null,
                        'next_forecast_rounded' => null,
                        'next_period' => null,
                    ];

                } else {

                    /*
                    |--------------------------------------------------------------------------
                    | Simpan klasifikasi TRAINING
                    |--------------------------------------------------------------------------
                    */

                    $classificationPeriodStart =
                        $trainingPeriodStart
                            ? Carbon::createFromFormat(
                                'Y-m',
                                $trainingPeriodStart
                            )
                                ->startOfMonth()
                                ->toDateString()
                            : Carbon::parse(
                                $tanggalMulai
                            )
                                ->startOfMonth()
                                ->toDateString();

                    $classificationPeriodEnd =
                        $trainingPeriodEnd
                            ? Carbon::createFromFormat(
                                'Y-m',
                                $trainingPeriodEnd
                            )
                                ->endOfMonth()
                                ->toDateString()
                            : Carbon::parse(
                                $tanggalSelesai
                            )
                                ->endOfMonth()
                                ->toDateString();

                    $classificationRecord =
                        DemandClassification::updateOrCreate(
                            [
                                'branch_id' =>
                                    $branchId,

                                'product_id' =>
                                    $productId,

                                'period_start' =>
                                    $classificationPeriodStart,

                                'period_end' =>
                                    $classificationPeriodEnd,
                            ],
                            [
                                'total_periods' =>
                                    $classification['total_periods'],

                                'demand_periods' =>
                                    $classification['demand_periods'],

                                'adi' =>
                                    $classification['adi'],

                                'cv2' =>
                                    $classification['cv2'],

                                'demand_pattern' =>
                                    $classification['demand_pattern'],

                                'forecast_method' =>
                                    $classification['forecast_method'],
                            ]
                        );


                    /*
                    |--------------------------------------------------------------------------
                    | Alpha dipilih dari TRAINING
                    | MASE dihitung dari VALIDATION
                    |--------------------------------------------------------------------------
                    */

                    $calibration =
                        $this->forecastingService
                            ->findBestAlpha(
                                $actualData,
                                $tanggalSelesai,
                                $forecastMethod
                            );

                    $alpha =
                        $calibration['alpha'];

                    $calibrationResults =
                        $calibration[
                            'calibration_results'
                        ];


                    if ($calibration['result'] !== null) {

                        $result =
                            $calibration['result'];


                        /*
                        |--------------------------------------------------------------------------
                        | Simpan forecast periode berikutnya
                        |--------------------------------------------------------------------------
                        |
                        | Forecast final memakai SELURUH histori sampai tanggal selesai,
                        | tetapi metode + alpha sudah dipilih tanpa melihat validation.
                        |
                        */

                        $forecastPeriod =
                            Carbon::parse(
                                $tanggalSelesai
                            )
                                ->startOfMonth()
                                ->addMonth()
                                ->format('Y-m');

                        if (
                            $result['next_forecast'] !== null
                            && $alpha !== null
                            && $result['mase'] !== null
                        ) {

                            ForecastResult::updateOrCreate(
                                [
                                    'branch_id' =>
                                        $branchId,

                                    'product_id' =>
                                        $productId,

                                    'periode' =>
                                        $forecastPeriod,
                                ],
                                [
                                    'classification_id' =>
                                        $classificationRecord->id,

                                    'metode' =>
                                        $forecastMethod,

                                    'alpha' =>
                                        $alpha,

                                    'hasil_forecast' =>
                                        $result['next_forecast'],

                                    // MASE = validation MASE
                                    'mase' =>
                                        $result['mase'],
                                ]
                            );
                        }

                    } else {

                        $result = [
                            'rows' => collect(),
                            'mase' => null,
                            'next_forecast' => null,
                            'next_forecast_rounded' => null,
                            'next_period' => null,
                        ];
                    }
                }


                $detailRows =
                    $result['rows'];

                $mase =
                    $result['mase'];

                $nextForecast =
                    $result['next_forecast'];

                $nextForecastRounded =
                    $result[
                        'next_forecast_rounded'
                    ];

                $nextPeriod =
                    $result['next_period'];


            /*
            |--------------------------------------------------------------------------
            | REKAP SEMUA BARANG
            |--------------------------------------------------------------------------
            */

            } else {

                $summaryRows =
                    $this->forecastingService
                        ->buildSummaryForecast(
                            $branchId,
                            $tanggalMulai,
                            $tanggalSelesai
                        );


                $forecastPeriod =
                    Carbon::parse(
                        $tanggalSelesai
                    )
                        ->startOfMonth()
                        ->addMonth()
                        ->format('Y-m');


                /*
                |--------------------------------------------------------------------------
                | Simpan hasil rekap
                |--------------------------------------------------------------------------
                */

                foreach ($summaryRows as $row) {

                    $classificationPeriodStart =
                        $row->classification_period_start
                            ? Carbon::createFromFormat(
                                'Y-m',
                                $row->classification_period_start
                            )
                                ->startOfMonth()
                                ->toDateString()
                            : Carbon::parse(
                                $tanggalMulai
                            )
                                ->startOfMonth()
                                ->toDateString();

                    $classificationPeriodEnd =
                        $row->classification_period_end
                            ? Carbon::createFromFormat(
                                'Y-m',
                                $row->classification_period_end
                            )
                                ->endOfMonth()
                                ->toDateString()
                            : Carbon::parse(
                                $tanggalSelesai
                            )
                                ->endOfMonth()
                                ->toDateString();

                    $classificationRecord =
                        DemandClassification::updateOrCreate(
                            [
                                'branch_id' =>
                                    $branchId,

                                'product_id' =>
                                    $row->product_id,

                                'period_start' =>
                                    $classificationPeriodStart,

                                'period_end' =>
                                    $classificationPeriodEnd,
                            ],
                            [
                                'total_periods' =>
                                    $row->total_periods,

                                'demand_periods' =>
                                    $row->demand_periods,

                                'adi' =>
                                    $row->adi,

                                'cv2' =>
                                    $row->cv2,

                                'demand_pattern' =>
                                    $row->demand_pattern,

                                'forecast_method' =>
                                    $row->forecast_method,
                            ]
                        );


                    if (
                        $row->next_forecast !== null
                        && $row->alpha !== null
                        && $row->forecast_method !== null
                        && $row->mase !== null
                    ) {

                        ForecastResult::updateOrCreate(
                            [
                                'branch_id' =>
                                    $branchId,

                                'product_id' =>
                                    $row->product_id,

                                'periode' =>
                                    $forecastPeriod,
                            ],
                            [
                                'classification_id' =>
                                    $classificationRecord->id,

                                'metode' =>
                                    $row->forecast_method,

                                'alpha' =>
                                    $row->alpha,

                                'hasil_forecast' =>
                                    $row->next_forecast,

                                // MASE = validation MASE
                                'mase' =>
                                    $row->mase,
                            ]
                        );
                    }
                }


                /*
                |--------------------------------------------------------------------------
                | Metadata UI rekap
                |--------------------------------------------------------------------------
                */

                if ($summaryRows->isNotEmpty()) {

                    $firstRow =
                        $summaryRows->first();

                    $trainingPeriods =
                        $firstRow->training_periods;

                    $validationPeriods =
                        $firstRow->validation_periods;

                    $trainingPeriodStart =
                        $firstRow->classification_period_start;

                    $trainingPeriodEnd =
                        $firstRow->classification_period_end;

                    $validationPeriodStart =
                        $firstRow->validation_period_start;

                    $validationPeriodEnd =
                        $firstRow->validation_period_end;
                }
            }
        }


        return view(
            'forecasting.index',
            [
                'pageTitle' =>
                    'Demand Forecasting',

                'title' =>
                    'Demand Forecasting',

                'branches' =>
                    $branches,

                'products' =>
                    $products,

                'selectedBranch' =>
                    $selectedBranch,

                'selectedProduct' =>
                    $selectedProduct,

                'summaryRows' =>
                    $summaryRows,

                'detailRows' =>
                    $detailRows,

                'mase' =>
                    $mase,

                'nextForecast' =>
                    $nextForecast,

                'nextForecastRounded' =>
                    $nextForecastRounded,

                'nextPeriod' =>
                    $nextPeriod,

                'adi' =>
                    $adi,

                'cv2' =>
                    $cv2,

                'demandPattern' =>
                    $demandPattern,

                'forecastMethod' =>
                    $forecastMethod,

                'calibrationResults' =>
                    $calibrationResults,

                'tanggalMulai' =>
                    $tanggalMulai,

                'tanggalSelesai' =>
                    $tanggalSelesai,

                'alpha' =>
                    $alpha,

                'trainingPeriods' =>
                    $trainingPeriods,

                'validationPeriods' =>
                    $validationPeriods,

                'trainingPeriodStart' =>
                    $trainingPeriodStart,

                'trainingPeriodEnd' =>
                    $trainingPeriodEnd,

                'validationPeriodStart' =>
                    $validationPeriodStart,

                'validationPeriodEnd' =>
                    $validationPeriodEnd,
            ]
        );
    }
}