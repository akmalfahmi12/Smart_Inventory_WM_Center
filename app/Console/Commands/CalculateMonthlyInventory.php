<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use App\Services\MonthlyInventoryCalculationService;

class CalculateMonthlyInventory extends Command
{
    protected $signature = 'inventory:calculate-monthly
                            {--period= : Periode forecast target dalam format YYYY-MM}';

    protected $description =
        'Menghitung forecasting dan parameter inventory bulanan untuk seluruh cabang';

    public function handle(
        MonthlyInventoryCalculationService $monthlyService
    ): int {
        $period = $this->option('period')
            ?? Carbon::now('Asia/Jakarta')->format('Y-m');

        $this->info(
            'Monthly inventory calculation started.'
        );

        $this->info(
            "Target period: {$period}"
        );

        $periodInfo =
            $monthlyService->calculate(
                $period
            );

        $this->line(
            'History start: '
            . $periodInfo['history_start']
        );

        $this->line(
            'History end: '
            . $periodInfo['history_end']
        );

        $this->line(
            'Forecast period: '
            . $periodInfo['target_period']
        );

        $this->newLine();

        $this->info(
            'Active branches: '
            . $periodInfo['branch_count']
        );

        foreach ($periodInfo['branch_results'] as $branchResult) {
            $this->line(
                '- '
                . $branchResult['branch_name']
                . ': '
                . $branchResult['forecast_count']
                . ' calculated | '
                . $branchResult['classification_saved']
                . ' classification(s) saved | '
                . $branchResult['forecast_saved']
                . ' forecast(s) saved | '
                . $branchResult['inventory_calculated']
                . ' inventory calculated | '
                . $branchResult['inventory_saved']
                . ' EOQ/SS/ROP saved'
            );
        }

        $this->info(
            'Monthly inventory calculation finished.'
        );

        $this->newLine();

        $this->info(
            'Total classifications saved: '
            . $periodInfo['total_classifications_saved']
        );

        $this->info(
            'Total forecasts saved: '
            . $periodInfo['total_forecasts_saved']
        );

        return self::SUCCESS;
    }
}