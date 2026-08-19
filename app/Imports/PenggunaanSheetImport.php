<?php

namespace App\Imports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class PenggunaanSheetImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            $sku = $this->value($row, ['sku']);
            $namaCabang = $this->value($row, ['cabang', 'nama_cabang']);
            $jumlah = $this->value($row, [
                'jumlah_satuan',
                'jumlah',
                'qty',
                'quantity'
            ]);

            $tanggal = $this->formatTanggal(
                $this->value($row, [
                    'tanggal_penggunaan',
                    'tanggal'
                ])
            );

            if (!$sku || !$namaCabang || $jumlah === null || $jumlah === '') {
                continue;
            }

            $jumlah = $this->cleanNumber($jumlah);

            if ($jumlah <= 0) {
                continue;
            }

            $product = DB::table('products')
                ->where('sku', $sku)
                ->first();

            $branch = DB::table('branches')
                ->where('nama_cabang', $namaCabang)
                ->first();

            if (!$product || !$branch) {
                continue;
            }

            $existingStock = DB::table('branch_product_stocks')
                ->where('branch_id', $branch->id)
                ->where('product_id', $product->id)
                ->first();

            if (!$existingStock) {
                continue;
            }

            $stokBaru = max(0, $existingStock->stok - $jumlah);

            DB::table('branch_product_stocks')
                ->where('id', $existingStock->id)
                ->update([
                    'stok' => $stokBaru,
                    'updated_at' => now(),
                ]);

            DB::table('stock_transactions')->insert([
                'product_id' => $product->id,
                'branch_id' => $branch->id,
                'tipe' => 'keluar',
                'jumlah' => $jumlah,
                'tanggal' => $tanggal,
                'keterangan' => 'Import penggunaan / stok keluar',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function value($row, array $keys)
    {
        foreach ($keys as $key) {
            if (isset($row[$key]) && $row[$key] !== null && $row[$key] !== '') {
                return trim((string) $row[$key]);
            }
        }

        return null;
    }

    private function cleanNumber($value)
    {
        $value = trim((string) $value);
        $value = str_replace(',', '', $value);
        $value = str_replace('.', '', $value);

        return (int) $value;
    }

    private function formatTanggal($value)
    {
        if (!$value) {
            return now()->toDateString();
        }

        if (is_numeric($value)) {
            return ExcelDate::excelToDateTimeObject($value)->format('Y-m-d');
        }

        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable $e) {
            return now()->toDateString();
        }
    }
}