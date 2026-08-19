<?php

namespace App\Services;

use Carbon\Carbon;
use App\Models\Branch;
use App\Models\ForecastResult;
use App\Models\DemandClassification;

class MonthlyInventoryCalculationService
{
    public function __construct(
        protected ForecastingService $forecastingService,
        protected EoqCalculationService $eoqCalculationService
    ) {
    }

    public function calculate(string $targetPeriod): array
    {
        /*
        |--------------------------------------------------------------------------
        | Tentukan periode target dan histori
        |--------------------------------------------------------------------------
        */

        $targetMonth = Carbon::createFromFormat(
            'Y-m',
            $targetPeriod
        )->startOfMonth();

        $historyStart = Carbon::create(
            2025,
            2,
            1
        )->startOfMonth();

        $historyEnd = $targetMonth
            ->copy()
            ->subMonth()
            ->endOfMonth();

        /*
        |--------------------------------------------------------------------------
        | Ambil seluruh cabang aktif
        |--------------------------------------------------------------------------
        */

        $branches = Branch::where(
            'status',
            'aktif'
        )
            ->orderBy('nama_cabang')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Jalankan forecasting setiap cabang
        |--------------------------------------------------------------------------
        */

        $branchResults = [];

        $totalClassificationsSaved = 0;
        $totalForecastsSaved = 0;

        foreach ($branches as $branch) {
            $summaryRows = $this->forecastingService
                ->buildSummaryForecast(
                    $branch->id,
                    $historyStart->toDateString(),
                    $historyEnd->toDateString()
                );

        $classificationSaved = 0;
        $forecastSaved = 0;

        foreach ($summaryRows as $row) {

            /*
            |--------------------------------------------------------------------------
            | Periode klasifikasi = TRAINING ONLY
            |--------------------------------------------------------------------------
            */

            $classificationPeriodStart =
                $row->classification_period_start
                    ? Carbon::createFromFormat(
                        'Y-m',
                        $row->classification_period_start
                    )
                        ->startOfMonth()
                        ->toDateString()
                    : $historyStart->toDateString();

            $classificationPeriodEnd =
                $row->classification_period_end
                    ? Carbon::createFromFormat(
                        'Y-m',
                        $row->classification_period_end
                    )
                        ->endOfMonth()
                        ->toDateString()
                    : $historyEnd->toDateString();


            /*
            |--------------------------------------------------------------------------
            | Simpan ADI / CV² / klasifikasi
            |--------------------------------------------------------------------------
            */

            $classificationRecord =
                DemandClassification::updateOrCreate(
                    [
                        'branch_id' => $branch->id,
                        'product_id' => $row->product_id,
                        'period_start' => $classificationPeriodStart,
                        'period_end' => $classificationPeriodEnd,
                    ],
                    [
                        'total_periods' => $row->total_periods,
                        'demand_periods' => $row->demand_periods,
                        'adi' => $row->adi,
                        'cv2' => $row->cv2,
                        'demand_pattern' => $row->demand_pattern,
                        'forecast_method' => $row->forecast_method,
                    ]
                );

            $classificationSaved++;


            /*
            |--------------------------------------------------------------------------
            | Simpan hasil forecasting
            |--------------------------------------------------------------------------
            */

            if (
                $row->next_forecast !== null
                && $row->alpha !== null
                && $row->forecast_method !== null
                && $row->mase !== null
            ) {

                ForecastResult::updateOrCreate(
                    [
                        'branch_id' => $branch->id,
                        'product_id' => $row->product_id,
                        'periode' => $targetMonth->format('Y-m'),
                    ],
                    [
                        'classification_id' => $classificationRecord->id,
                        'metode' => $row->forecast_method,
                        'alpha' => $row->alpha,
                        'hasil_forecast' => $row->next_forecast,
                        'mase' => $row->mase,
                    ]
                );

                $forecastSaved++;
            }
        }

        $totalClassificationsSaved += $classificationSaved;
        $totalForecastsSaved += $forecastSaved;

        $inventoryResult =
            $this->eoqCalculationService
                ->calculateForBranchPeriod(
                    $branch->id,
                    $targetMonth->format('Y-m')
                );

            $branchResults[] = [
                'branch_id' => $branch->id,
                'branch_name' => $branch->nama_cabang,

                'forecast_count' => $summaryRows->count(),

                'classification_saved' =>
                    $classificationSaved,

                'forecast_saved' =>
                    $forecastSaved,

                'inventory_calculated' =>
                    $inventoryResult['calculated'],

                'inventory_saved' =>
                    $inventoryResult['saved'],

                'rows' => $summaryRows,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Return hasil
        |--------------------------------------------------------------------------
        */

        return [
            'target_period' => $targetMonth->format('Y-m'),
            'history_start' => $historyStart->toDateString(),
            'history_end' => $historyEnd->toDateString(),
            'branch_count' => $branches->count(),
            'branch_results' => $branchResults,
            'total_classifications_saved' => $totalClassificationsSaved,
            'total_forecasts_saved' => $totalForecastsSaved,
        ];
    }
}