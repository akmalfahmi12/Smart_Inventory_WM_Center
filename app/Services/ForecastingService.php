<?php

namespace App\Services;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

class ForecastingService
{
    public const VALIDATION_PERIODS = 3;

    protected DemandClassificationService $demandClassificationService;

    public function __construct(
        DemandClassificationService $demandClassificationService
    ) {
        $this->demandClassificationService = $demandClassificationService;
    }
    public function splitHistoryForValidation(array $actualData): array
    {
        $totalPeriods = count($actualData);

        if ($totalPeriods < 3) {
            return [
                'training_data' => $actualData,
                'validation_data' => [],
                'training_periods' => $totalPeriods,
                'validation_periods' => 0,
                'training_period_start' => $actualData[0]['periode'] ?? null,
                'training_period_end' => $actualData[$totalPeriods - 1]['periode'] ?? null,
                'validation_period_start' => null,
                'validation_period_end' => null,
            ];
        }

        $validationPeriods = min(
            self::VALIDATION_PERIODS,
            max(1, $totalPeriods - 2)
        );

        $trainingCount =
            $totalPeriods - $validationPeriods;

        $trainingData =
            array_slice(
                $actualData,
                0,
                $trainingCount
            );

        $validationData =
            array_slice(
                $actualData,
                $trainingCount
            );

        return [
            'training_data' => $trainingData,
            'validation_data' => $validationData,
            'training_periods' => count($trainingData),
            'validation_periods' => count($validationData),
            'training_period_start' => $trainingData[0]['periode'] ?? null,
            'training_period_end' => $trainingData[count($trainingData) - 1]['periode'] ?? null,
            'validation_period_start' => $validationData[0]['periode'] ?? null,
            'validation_period_end' => $validationData[count($validationData) - 1]['periode'] ?? null,
        ];
    }


    public function buildSummaryForecast($branchId, $tanggalMulai, $tanggalSelesai)
    {
        $products = DB::table('branch_product_stocks')
            ->join('products', 'branch_product_stocks.product_id', '=', 'products.id')
            ->where('branch_product_stocks.branch_id', $branchId)
            ->where('products.jenis', 'Barang Habis Pakai')
            ->select(
                'products.id',
                'products.sku',
                'products.nama_barang',
                'products.kategori',
                'products.satuan',
                'products.biaya_pemesanan',
                'products.biaya_penyimpanan'
            )
            ->orderBy('products.nama_barang')
            ->get();

        $productIds = $products->pluck('id')->toArray();

        if (empty($productIds)) {
            return collect();
        }

        $usageRows = DB::table('stock_transactions')
            ->select(
                'product_id',
                DB::raw("DATE_FORMAT(tanggal, '%Y-%m') as periode"),
                DB::raw('SUM(jumlah) as total_penggunaan')
            )
            ->where('tipe', 'keluar')
            ->where('branch_id', $branchId)
            ->whereIn('product_id', $productIds)
            ->whereDate('tanggal', '>=', $tanggalMulai)
            ->whereDate('tanggal', '<=', $tanggalSelesai)
            ->groupBy('product_id', DB::raw("DATE_FORMAT(tanggal, '%Y-%m')"))
            ->get();

        $usageByProduct = [];

        foreach ($usageRows as $row) {
            $usageByProduct[$row->product_id][$row->periode] = (int) $row->total_penggunaan;
        }

        $summaryRows = collect();

        foreach ($products as $product) {
            $actualData = $this->buildActualDataFromUsage(
                $tanggalMulai,
                $tanggalSelesai,
                $usageByProduct[$product->id] ?? []
            );

            $totalPenggunaan = collect($actualData)->sum('aktual');

            $activeMonths = collect($actualData)
                ->where('aktual', '>', 0)
                ->count();

            // Barang tanpa penggunaan tidak perlu ditampilkan
            if ($totalPenggunaan <= 0) {
                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Split TRAINING / VALIDATION
            |--------------------------------------------------------------------------
            |
            | ADI, CV², pola demand, metode, dan alpha TIDAK boleh melihat
            | tiga periode validation.
            |
            */

            $historySplit =
                $this->splitHistoryForValidation(
                    $actualData
                );

            $trainingData =
                $historySplit['training_data'];

            // Klasifikasi hanya memakai demand TRAINING
            $trainingDemands =
                collect($trainingData)
                    ->pluck('aktual')
                    ->map(fn ($value) => (int) $value)
                    ->toArray();

            $classification =
                $this->demandClassificationService
                    ->calculate(
                        $trainingDemands
                    );

            // Kalau data training belum cukup, jangan dipaksakan
            if ($classification['demand_pattern'] === null) {
                continue;
            }

            $forecastMethod =
                $classification['forecast_method'];

            $calibration = $this->findBestAlpha(
                $actualData,
                $tanggalSelesai,
                $forecastMethod
            );

            // Kalau MASE tidak bisa dihitung,
            // jangan dipaksakan menghasilkan forecast final
            if ($calibration['result'] === null) {
                continue;
            }

            $result = $calibration['result'];

            $bestAlpha = $calibration['alpha'];

            $summaryRows->push((object) [
                'product_id' => $product->id,
                'sku' => $product->sku,
                'nama_barang' => $product->nama_barang,
                'kategori' => $product->kategori,
                'satuan' => $product->satuan,
                'total_penggunaan' => $totalPenggunaan,
                'bulan_aktif' => $activeMonths,
                'total_periods' => $classification['total_periods'],
                'demand_periods' => $classification['demand_periods'],
                'adi' => $classification['adi'],
                'cv2' => $classification['cv2'],
                'demand_pattern' => $classification['demand_pattern'],

                'training_periods' =>
                    $historySplit['training_periods'],

                'validation_periods' =>
                    $historySplit['validation_periods'],

                'classification_period_start' =>
                    $historySplit['training_period_start'],

                'classification_period_end' =>
                    $historySplit['training_period_end'],

                'validation_period_start' =>
                    $historySplit['validation_period_start'],

                'validation_period_end' =>
                    $historySplit['validation_period_end'],

                'alpha' => $bestAlpha,
                'forecast_method' => $forecastMethod,
                'next_forecast' => $result['next_forecast'],
                'next_forecast_rounded' => $result['next_forecast_rounded'],
                'mase' => $result['mase'],
                'biaya_pemesanan' => $product->biaya_pemesanan,
                'biaya_penyimpanan' => $product->biaya_penyimpanan,
                'status_akurasi' => $this->getMaseStatus($result['mase']),
            ]);
        }

        return $summaryRows
            ->sortByDesc(function ($row) {
                return $row->next_forecast ?? 0;
            })
            ->values();
    }

    public function getActualDataForProduct($branchId, $productId, $tanggalMulai, $tanggalSelesai)
    {
        $monthlyUsage = DB::table('stock_transactions')
            ->select(
                DB::raw("DATE_FORMAT(tanggal, '%Y-%m') as periode"),
                DB::raw('SUM(jumlah) as total_penggunaan')
            )
            ->where('tipe', 'keluar')
            ->where('branch_id', $branchId)
            ->where('product_id', $productId)
            ->whereDate('tanggal', '>=', $tanggalMulai)
            ->whereDate('tanggal', '<=', $tanggalSelesai)
            ->groupBy(DB::raw("DATE_FORMAT(tanggal, '%Y-%m')"))
            ->orderBy('periode')
            ->pluck('total_penggunaan', 'periode')
            ->toArray();

        return $this->buildActualDataFromUsage($tanggalMulai, $tanggalSelesai, $monthlyUsage);
    }

    public function buildActualDataFromUsage($tanggalMulai, $tanggalSelesai, array $monthlyUsage)
    {
        $start = Carbon::parse($tanggalMulai)->startOfMonth();
        $end = Carbon::parse($tanggalSelesai)->startOfMonth();

        $periods = CarbonPeriod::create($start, '1 month', $end);

        $actualData = [];

        foreach ($periods as $period) {
            $key = $period->format('Y-m');

            $actualData[] = [
                'periode' => $key,
                'nama_periode' => $period->translatedFormat('F Y'),
                'aktual' => (int) ($monthlyUsage[$key] ?? 0),
            ];
        }

        return $actualData;
    }

    public function calculateSba(
        array $actualData,
        float $alpha,
        string $tanggalSelesai,
        int $periodeMape = 3
    ) {
        $rows = collect();

        $initialized = false;
        $demandEstimate = null;
        $intervalEstimate = null;
        $lastForecast = null;
        $periodsSinceLastDemand = 0;

        $absoluteErrors = [];

        foreach ($actualData as $data) {
            $actual = (float) $data['aktual'];

            /*
            |--------------------------------------------------------------------------
            | Forecast periode sekarang
            |--------------------------------------------------------------------------
            |
            | Perhitungan internal memakai presisi penuh.
            | Pembulatan hanya dilakukan untuk tampilan row.
            |
            */

            $forecastRaw =
                $initialized && $lastForecast !== null
                    ? $lastForecast
                    : null;

            $forecast =
                $forecastRaw !== null
                    ? round($forecastRaw, 2)
                    : null;

            $error = null;

            if ($forecastRaw !== null) {
                $errorRaw = $actual - $forecastRaw;

                $error = round($errorRaw, 2);

                // MASE menggunakan error presisi penuh
                $absoluteErrors[] = abs($errorRaw);
            }

            if ($actual > 0) {
                if (!$initialized) {
                    // Inisialisasi pertama saat demand pertama muncul
                    $demandEstimate = $actual;
                    $intervalEstimate = 1;
                    $initialized = true;
                } else {
                    // Interval = jarak sejak demand terakhir
                    $interval = max(
                        1,
                        $periodsSinceLastDemand + 1
                    );

                    $demandEstimate =
                        ($alpha * $actual)
                        + ((1 - $alpha) * $demandEstimate);

                    $intervalEstimate =
                        ($alpha * $interval)
                        + ((1 - $alpha) * $intervalEstimate);
                }

                $periodsSinceLastDemand = 0;

                // SBA = (1 - alpha/2) × demand estimate / interval estimate
                $lastForecast =
                    (1 - ($alpha / 2))
                    * (
                        $demandEstimate
                        / max($intervalEstimate, 0.000001)
                    );

            } elseif ($initialized) {
                $periodsSinceLastDemand++;
            }

            $rows->push((object) [
                'periode' => $data['periode'],
                'nama_periode' => $data['nama_periode'],
                'aktual' => (int) $actual,
                'forecast' => $forecast,

                // Presisi penuh untuk evaluasi internal
                'forecast_raw' => $forecastRaw,

                'error' => $error,
                'demand_estimate' =>
                    $demandEstimate !== null
                        ? round($demandEstimate, 2)
                        : null,
                'interval_estimate' =>
                    $intervalEstimate !== null
                        ? round($intervalEstimate, 2)
                        : null,
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | MASE default
        |--------------------------------------------------------------------------
        |
        | Nilai ini dipakai ketika metode dijalankan langsung.
        | Pada findBestAlpha(), MASE final akan diganti dengan MASE validation.
        |
        */

        $mase = $this->calculateMase(
            $actualData,
            $absoluteErrors
        );

        $nextForecast =
            $initialized && $lastForecast !== null
                ? round($lastForecast, 2)
                : null;

        $nextForecastRounded =
            $nextForecast !== null
                ? (int) ceil($nextForecast)
                : null;

        $nextPeriod = Carbon::parse($tanggalSelesai)
            ->startOfMonth()
            ->addMonth()
            ->translatedFormat('F Y');

        return [
            'rows' => $rows,
            'mase' => $mase,
            'next_forecast' => $nextForecast,
            'next_forecast_rounded' => $nextForecastRounded,
            'next_period' => $nextPeriod,
        ];
    }

    public function calculateSes(
        array $actualData,
        float $alpha,
        string $tanggalSelesai,
        int $periodeMape = 3
    ) {
        $rows = collect();

        $level = null;

        $absoluteErrors = [];

        foreach ($actualData as $data) {
            $actual = (float) $data['aktual'];

            /*
            |--------------------------------------------------------------------------
            | Forecast periode sekarang
            |--------------------------------------------------------------------------
            |
            | Gunakan level periode sebelumnya dengan presisi penuh.
            | Pembulatan hanya untuk tampilan row.
            |
            */

            $forecastRaw =
                $level !== null
                    ? $level
                    : null;

            $forecast =
                $forecastRaw !== null
                    ? round($forecastRaw, 2)
                    : null;

            $error = null;

            if ($forecastRaw !== null) {
                $errorRaw = $actual - $forecastRaw;

                $error = round($errorRaw, 2);

                // MASE menggunakan error presisi penuh
                $absoluteErrors[] = abs($errorRaw);
            }

            // Inisialisasi: aktual pertama menjadi level awal
            if ($level === null) {
                $level = $actual;
            } else {
                // SES: F(t+1) = alpha*A(t) + (1-alpha)*F(t)
                $level =
                    ($alpha * $actual)
                    + ((1 - $alpha) * $level);
            }

            $rows->push((object) [
                'periode' => $data['periode'],
                'nama_periode' => $data['nama_periode'],
                'aktual' => (int) $actual,
                'forecast' => $forecast,

                // Presisi penuh untuk evaluasi internal
                'forecast_raw' => $forecastRaw,

                'error' => $error,
                'demand_estimate' => round($level, 2),
                'interval_estimate' => null,
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | MASE default
        |--------------------------------------------------------------------------
        |
        | Nilai ini dipakai ketika metode dijalankan langsung.
        | Pada findBestAlpha(), MASE final akan diganti dengan MASE validation.
        |
        */

        $mase = $this->calculateMase(
            $actualData,
            $absoluteErrors
        );

        $nextForecast =
            $level !== null
                ? round($level, 2)
                : null;

        $nextForecastRounded =
            $nextForecast !== null
                ? (int) ceil($nextForecast)
                : null;

        $nextPeriod = Carbon::parse($tanggalSelesai)
            ->startOfMonth()
            ->addMonth()
            ->translatedFormat('F Y');

        return [
            'rows' => $rows,
            'mase' => $mase,
            'next_forecast' => $nextForecast,
            'next_forecast_rounded' => $nextForecastRounded,
            'next_period' => $nextPeriod,
        ];
    }

    public function calculateMase(array $actualData, array $absoluteErrors)
    {
        /*
        * MASE membutuhkan:
        * 1. MAE dari metode forecasting
        * 2. MAE dari naive forecast
        */

        if (count($actualData) < 2 || count($absoluteErrors) === 0) {
            return null;
        }

        // Pembilang:
        // rata-rata absolute error metode forecasting
        $forecastMae = array_sum($absoluteErrors)
            / count($absoluteErrors);

        // Penyebut:
        // rata-rata absolute error naive
        // naive = aktual periode sebelumnya
        $naiveErrors = [];

        for ($i = 1; $i < count($actualData); $i++) {

            $currentActual = (float) $actualData[$i]['aktual'];
            $previousActual = (float) $actualData[$i - 1]['aktual'];

            $naiveErrors[] = abs(
                $currentActual - $previousActual
            );
        }

        if (count($naiveErrors) === 0) {
            return null;
        }

        $naiveMae = array_sum($naiveErrors)
            / count($naiveErrors);

        /*
        * Jika semua nilai aktual sama,
        * error naive = 0 sehingga MASE
        * secara matematis tidak dapat dihitung.
        */
        if ($naiveMae == 0) {
            return null;
        }

        return round(
            $forecastMae / $naiveMae,
            4
        );
    }


    /*
    |--------------------------------------------------------------------------
    | MASE VALIDATION
    |--------------------------------------------------------------------------
    |
    | Pembilang:
    | MAE one-step-ahead pada periode validation.
    |
    | Penyebut:
    | MAE naive dari data training.
    |
    | Ini memisahkan proses kalibrasi alpha dari evaluasi final,
    | sehingga MASE yang dilaporkan bukan MASE data training yang sama.
    |
    */

    public function calculateValidationMase(
        array $trainingData,
        $fullRows,
        int $validationPeriods
    ) {
        if (
            count($trainingData) < 2
            || $validationPeriods < 1
        ) {
            return null;
        }

        /*
        |--------------------------------------------------------------------------
        | 1. Scaling denominator dari TRAINING
        |--------------------------------------------------------------------------
        */

        $naiveErrors = [];

        for ($i = 1; $i < count($trainingData); $i++) {
            $currentActual =
                (float) $trainingData[$i]['aktual'];

            $previousActual =
                (float) $trainingData[$i - 1]['aktual'];

            $naiveErrors[] =
                abs($currentActual - $previousActual);
        }

        if (count($naiveErrors) === 0) {
            return null;
        }

        $naiveMae =
            array_sum($naiveErrors)
            / count($naiveErrors);

        if ($naiveMae == 0) {
            return null;
        }

        /*
        |--------------------------------------------------------------------------
        | 2. Forecast error dari VALIDATION
        |--------------------------------------------------------------------------
        */

        $validationRows =
            collect($fullRows)
                ->take(-$validationPeriods)
                ->values();

        // Semua periode validation harus sudah memiliki forecast.
        if (
            $validationRows->count() < $validationPeriods
            || $validationRows->contains(
                fn ($row) => $row->forecast === null
            )
        ) {
            return null;
        }

        $validationAbsoluteErrors =
            $validationRows
                ->map(function ($row) {

                    $forecastValue =
                        property_exists(
                            $row,
                            'forecast_raw'
                        )
                            ? $row->forecast_raw
                            : $row->forecast;

                    return abs(
                        (float) $row->aktual
                        - (float) $forecastValue
                    );
                })
                ->values();

        if ($validationAbsoluteErrors->isEmpty()) {
            return null;
        }

        $validationMae =
            $validationAbsoluteErrors->avg();

        return round(
            $validationMae / $naiveMae,
            4
        );
    }


    public function findBestAlpha(
        array $actualData,
        string $tanggalSelesai,
        string $forecastMethod
    ) {
        $alphaCandidates = [0.1, 0.2, 0.3, 0.4, 0.5];

        /*
        |--------------------------------------------------------------------------
        | Split TRAINING / VALIDATION
        |--------------------------------------------------------------------------
        |
        | Default 3 periode terakhir menjadi validation.
        | Minimal 2 periode harus tersisa sebagai training.
        |
        */

        $historySplit =
            $this->splitHistoryForValidation(
                $actualData
            );

        $trainingData =
            $historySplit['training_data'];

        $validationPeriods =
            $historySplit['validation_periods'];

        if (
            count($trainingData) < 2
            || $validationPeriods < 1
        ) {
            return [
                'alpha' => null,
                'mase' => null,
                'training_mase' => null,
                'validation_mase' => null,
                'validation_periods' => $validationPeriods,
                'result' => null,
                'calibration_results' => [],
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Guard training minimum untuk SBA
        |--------------------------------------------------------------------------
        |
        | Kalau metode SBA tetapi training belum memiliki demand positif,
        | model belum bisa diinisialisasi secara layak.
        |
        */

        if ($forecastMethod === 'SBA') {
            $trainingDemandPeriods =
                collect($trainingData)
                    ->where('aktual', '>', 0)
                    ->count();

            if ($trainingDemandPeriods < 1) {
                return [
                    'alpha' => null,
                    'mase' => null,
                    'training_mase' => null,
                    'validation_mase' => null,
                    'validation_periods' => $validationPeriods,
                    'result' => null,
                    'calibration_results' => [],
                ];
            }
        }

        $bestAlpha = null;
        $bestTrainingMase = null;

        $calibrationResults = [];

        /*
        |--------------------------------------------------------------------------
        | A. CALIBRATION — hanya data TRAINING
        |--------------------------------------------------------------------------
        */

        foreach ($alphaCandidates as $candidateAlpha) {

            if ($forecastMethod === 'SES') {

                $trainingResult =
                    $this->calculateSes(
                        $trainingData,
                        $candidateAlpha,
                        $tanggalSelesai
                    );

            } elseif ($forecastMethod === 'SBA') {

                $trainingResult =
                    $this->calculateSba(
                        $trainingData,
                        $candidateAlpha,
                        $tanggalSelesai
                    );

            } else {
                continue;
            }

            $trainingMase =
                $trainingResult['mase'];

            $calibrationResults[] = [
                'alpha' => $candidateAlpha,
                'mase' => $trainingMase,
                'training_mase' => $trainingMase,
            ];

            if ($trainingMase === null) {
                continue;
            }

            if (
                $bestTrainingMase === null
                || $trainingMase < $bestTrainingMase
            ) {
                $bestTrainingMase =
                    $trainingMase;

                $bestAlpha =
                    $candidateAlpha;
            }
        }

        if ($bestAlpha === null) {
            return [
                'alpha' => null,
                'mase' => null,
                'training_mase' => null,
                'validation_mase' => null,
                'validation_periods' => $validationPeriods,
                'result' => null,
                'calibration_results' => $calibrationResults,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | B. FINAL RUN — seluruh histori dengan alpha hasil calibration
        |--------------------------------------------------------------------------
        */

        if ($forecastMethod === 'SES') {

            $bestResult =
                $this->calculateSes(
                    $actualData,
                    $bestAlpha,
                    $tanggalSelesai
                );

        } else {

            $bestResult =
                $this->calculateSba(
                    $actualData,
                    $bestAlpha,
                    $tanggalSelesai
                );
        }

        /*
        |--------------------------------------------------------------------------
        | C. VALIDATION MASE — 3 periode terakhir
        |--------------------------------------------------------------------------
        */

        $validationMase =
            $this->calculateValidationMase(
                $trainingData,
                $bestResult['rows'],
                $validationPeriods
            );

        /*
        |--------------------------------------------------------------------------
        | MASE yang dipakai UI/dashboard adalah VALIDATION MASE
        |--------------------------------------------------------------------------
        */

        $bestResult['training_mase'] =
            $bestTrainingMase;

        $bestResult['validation_mase'] =
            $validationMase;

        $bestResult['validation_periods'] =
            $validationPeriods;

        $bestResult['mase'] =
            $validationMase;

        return [
            'alpha' => $bestAlpha,
            'mase' => $validationMase,
            'training_mase' => $bestTrainingMase,
            'validation_mase' => $validationMase,
            'validation_periods' => $validationPeriods,
            'result' => $bestResult,
            'calibration_results' => $calibrationResults,
        ];
    }

    public function normalizeAlpha($alpha)
    {
        $alpha = (float) $alpha;

        // Alpha harus di antara 0 dan 1
        if ($alpha <= 0 || $alpha >= 1) {
            return 0.1;
        }

        return round($alpha, 2);
    }

    public function getMaseStatus($mase)
    {
        if ($mase === null) {
            return 'Data belum cukup';
        }

        if ($mase < 1) {
            return 'Lebih Baik dari Naive';
        }

        if ($mase == 1) {
            return 'Setara dengan Naive';
        }

        return 'Lebih Buruk dari Naive';
    }
}