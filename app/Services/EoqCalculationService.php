<?php

namespace App\Services;

use Carbon\Carbon;
use App\Models\ForecastResult;
use App\Models\EoqCalculation;
use Illuminate\Support\Facades\DB;

class EoqCalculationService
{
    public function calculateForBranchPeriod(
        int $branchId,
        string $period
    ): array {
        /*
        |--------------------------------------------------------------------------
        | Ambil forecast cabang + periode
        |--------------------------------------------------------------------------
        */

        $forecastResults = ForecastResult::with([
            'product',
            'classification',
        ])
            ->where('branch_id', $branchId)
            ->where('periode', $period)
            ->get();

        $calculated = 0;
        $saved = 0;

        foreach ($forecastResults as $forecast) {

            $product = $forecast->product;

            if (!$product) {
                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Demand (D)
            |--------------------------------------------------------------------------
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
            | Master barang menyimpan biaya penyimpanan tahunan.
            | Karena forecast = satu bulan, ubah menjadi bulanan.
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
            | EOQ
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
            | Periode histori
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
            */

            $maxDailyUsage = 0;
            $avgDailyUsage = 0;

            if ($historyStart && $historyEnd) {

                /*
                |--------------------------------------------------------------------------
                | Total penggunaan per bulan
                |--------------------------------------------------------------------------
                */

                $monthlyUsage = DB::table('stock_transactions')
                    ->selectRaw(
                        "DATE_FORMAT(tanggal, '%Y-%m') as usage_month,
                        SUM(jumlah) as total_usage"
                    )
                    ->where('branch_id', $branchId)
                    ->where('product_id', $product->id)
                    ->where('tipe', 'keluar')
                    ->whereBetween(
                        'tanggal',
                        [
                            Carbon::parse($historyStart)
                                ->startOfDay(),

                            Carbon::parse($historyEnd)
                                ->endOfDay(),
                        ]
                    )
                    ->groupByRaw(
                        "DATE_FORMAT(tanggal, '%Y-%m')"
                    )
                    ->get();

                /*
                |--------------------------------------------------------------------------
                | Total hari histori
                |--------------------------------------------------------------------------
                */

                $totalHistoryDays =
                    (int) Carbon::parse($historyStart)
                        ->diffInDays(
                            Carbon::parse($historyEnd)
                        ) + 1;

                /*
                |--------------------------------------------------------------------------
                | Average Daily Usage
                |--------------------------------------------------------------------------
                */

                $totalUsage = (float) $monthlyUsage
                    ->sum('total_usage');

                if ($totalHistoryDays > 0) {
                    $avgDailyUsage =
                        $totalUsage / $totalHistoryDays;
                }

                /*
                |--------------------------------------------------------------------------
                | Maximum Daily Usage
                |--------------------------------------------------------------------------
                |
                | Total penggunaan tiap bulan / jumlah hari bulan.
                | Kemudian ambil daily rate terbesar.
                |
                */

                $monthlyDailyRates = $monthlyUsage
                    ->map(function ($usage) {

                        $month = Carbon::createFromFormat(
                            'Y-m',
                            $usage->usage_month
                        );

                        $daysInMonth = $month->daysInMonth;

                        if ($daysInMonth <= 0) {
                            return 0;
                        }

                        return
                            (float) $usage->total_usage
                            / $daysInMonth;
                    });

                $maxDailyUsage = (float) (
                    $monthlyDailyRates->max() ?? 0
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Average Lead Time
            |--------------------------------------------------------------------------
            */

            $averageLeadTime = DB::table('procurements')
                ->where('branch_id', $branchId)
                ->where('product_id', $product->id)
                ->whereNotNull('tanggal_pengadaan')
                ->whereNotNull('tanggal_diterima')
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
            | SS = (Max Daily Usage - Avg Daily Usage) × Lead Time
            |
            */

            $safetyStock = null;

            if ($leadTime !== null) {
                $safetyStock = (int) ceil(
                    max(
                        0,
                        ($maxDailyUsage - $avgDailyUsage)
                        * $leadTime
                    )
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Forecast Daily Demand
            |--------------------------------------------------------------------------
            */

            $forecastMonth = Carbon::createFromFormat(
                'Y-m',
                $forecast->periode
            )->startOfMonth();

            $daysInForecastMonth =
                $forecastMonth->daysInMonth;

            $forecastDailyDemand =
                $daysInForecastMonth > 0
                    ? (
                        (float) $forecast->hasil_forecast
                        / $daysInForecastMonth
                    )
                    : 0;

            /*
            |--------------------------------------------------------------------------
            | Reorder Point
            |--------------------------------------------------------------------------
            |
            | ROP = Forecast Daily Demand × Lead Time + Safety Stock
            |
            */

            $reorderPoint = null;

            if (
                $leadTime !== null
                && $safetyStock !== null
            ) {
                $reorderPoint = (int) ceil(
                    ($forecastDailyDemand * $leadTime)
                    + $safetyStock
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Simpan EOQ + SS + ROP
            |--------------------------------------------------------------------------
            */

            EoqCalculation::updateOrCreate(
                [
                    'branch_id' => $branchId,
                    'product_id' => $product->id,
                    'periode' => $forecast->periode,
                ],
                [
                    'forecast_result_id' => $forecast->id,

                    'demand' => $demand,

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

            $calculated++;
            $saved++;
        }

        return [
            'calculated' => $calculated,
            'saved' => $saved,
        ];
    }
}