<?php

namespace App\Services;

class DemandClassificationService
{
    public function calculate(array $demands): array
    {
        // 1. Hitung total periode
        $totalPeriods = count($demands);

        // 2. Normalisasi demand dan ambil hanya periode dengan demand > 0
        $demands = array_map(
            fn ($value) => max(0, (float) $value),
            $demands
        );

        $nonZeroDemands = array_values(
            array_filter($demands, fn ($value) => $value > 0)
        );

        // 3. Hitung jumlah periode yang memiliki demand
        $demandPeriods = count($nonZeroDemands);

        // Tidak ada histori / tidak ada demand sama sekali
        if ($totalPeriods === 0 || $demandPeriods === 0) {
            return [
                'total_periods' => $totalPeriods,
                'demand_periods' => 0,
                'adi' => 0,
                'cv2' => 0,
                'demand_pattern' => null,
                'forecast_method' => null,
            ];
        }

        // 4. ADI
        $adi = $totalPeriods / $demandPeriods;

        // 5. Mean demand positif
        $mean = array_sum($nonZeroDemands) / $demandPeriods;

        // 6. Variance populasi demand positif
        $variance = 0;

        foreach ($nonZeroDemands as $demand) {
            $variance += pow($demand - $mean, 2);
        }

        $variance /= $demandPeriods;

        // 7. Standar deviasi
        $standardDeviation = sqrt($variance);

        // 8. CV²
        $cv2 = $mean > 0
            ? pow($standardDeviation / $mean, 2)
            : 0;

        /*
        |--------------------------------------------------------------------------
        | Guard data minimum
        |--------------------------------------------------------------------------
        |
        | Satu kejadian demand belum cukup untuk membentuk pola demand
        | yang layak dipakai sebagai dasar forecasting operasional.
        | Nilai ADI/CV² tetap dikembalikan agar dapat dilihat di UI,
        | tetapi pola dan metode tidak dipaksakan.
        |
        */

        if ($demandPeriods < 2) {
            return [
                'total_periods' => $totalPeriods,
                'demand_periods' => $demandPeriods,
                'adi' => round($adi, 4),
                'cv2' => round($cv2, 4),
                'demand_pattern' => null,
                'forecast_method' => null,
            ];
        }

        // 9. Tentukan pola demand dan metode forecasting
        if ($adi < 1.32 && $cv2 < 0.49) {
            $pattern = 'smooth';
            $method = 'SES';
        } elseif ($adi >= 1.32 && $cv2 < 0.49) {
            $pattern = 'intermittent';
            $method = 'SBA';
        } elseif ($adi < 1.32 && $cv2 >= 0.49) {
            $pattern = 'erratic';
            $method = 'SES';
        } else {
            $pattern = 'lumpy';
            $method = 'SBA';
        }

        // 10. Kembalikan hasil
        return [
            'total_periods' => $totalPeriods,
            'demand_periods' => $demandPeriods,
            'adi' => round($adi, 4),
            'cv2' => round($cv2, 4),
            'demand_pattern' => $pattern,
            'forecast_method' => $method,
        ];
    }
}