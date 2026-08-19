<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class StokAwalSheetImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            $sku = $this->value($row, ['sku']);
            $namaCabang = $this->value($row, ['cabang', 'nama_cabang']);
            $jumlah = $this->value($row, ['jumlah', 'stok_awal', 'stok']);
            $tanggal = $this->value($row, ['tanggal']) ?? '2025-01-01';

            if (!$sku || !$namaCabang || $jumlah === null || $jumlah === '') {
                continue;
            }

            $jumlah = $this->cleanNumber($jumlah);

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

            if ($existingStock) {
                DB::table('branch_product_stocks')
                    ->where('id', $existingStock->id)
                    ->update([
                        'stok' => $jumlah,
                        'updated_at' => now(),
                    ]);
            } else {
                DB::table('branch_product_stocks')->insert([
                    'branch_id' => $branch->id,
                    'product_id' => $product->id,
                    'stok' => $jumlah,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $this->insertStockTransaction($product->id, $branch->id, $jumlah, $tanggal);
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

    private function insertStockTransaction($productId, $branchId, $jumlah, $tanggal)
    {
        if (!Schema::hasTable('stock_transactions')) {
            return;
        }

        $columns = Schema::getColumnListing('stock_transactions');

        $data = [];

        $this->put($data, $columns, 'product_id', $productId);
        $this->put($data, $columns, 'branch_id', $branchId);

        $this->put($data, $columns, 'jenis_transaksi', 'stok_awal');
        $this->put($data, $columns, 'jenis', 'stok_awal');
        $this->put($data, $columns, 'type', 'stok_awal');
        $this->put($data, $columns, 'tipe', 'stok_awal');

        $this->put($data, $columns, 'jumlah', $jumlah);
        $this->put($data, $columns, 'qty', $jumlah);
        $this->put($data, $columns, 'quantity', $jumlah);

        $this->put($data, $columns, 'tanggal', $tanggal);
        $this->put($data, $columns, 'transaction_date', $tanggal);

        $this->put($data, $columns, 'keterangan', 'Import stok awal');
        $this->put($data, $columns, 'description', 'Import stok awal');

        $this->put($data, $columns, 'created_at', now());
        $this->put($data, $columns, 'updated_at', now());

        try {
            DB::table('stock_transactions')->insert($data);
        } catch (\Throwable $e) {
            // Kalau struktur tabel transaksi beda, stok cabang tetap masuk.
        }
    }

    private function put(&$data, $columns, $key, $value)
    {
        if (in_array($key, $columns)) {
            $data[$key] = $value;
        }
    }
}