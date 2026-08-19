<?php

namespace App\Imports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class PembelianSheetImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {

            /*
            |--------------------------------------------------------------------------
            | Ambil data dari Excel
            |--------------------------------------------------------------------------
            */

            $idPembelian = $this->value($row, [
                'id_pembelian'
            ]);

            $sku = $this->value($row, [
                'sku'
            ]);

            $namaCabang = $this->value($row, [
                'nama_cabang',
                'cabang'
            ]);

            $jumlah = $this->value($row, [
                'jumlah_satuan',
                'jumlah',
                'qty',
                'quantity',
                'kuantitas'
            ]);

            $tanggalOrderRaw = $this->value($row, [
                'tanggal_order',
                'tanggal',
                'tanggal_pembelian'
            ]);

            $tanggalTerimaRaw = $this->value($row, [
                'tanggal_terima'
            ]);

            $hargaBeli = $this->value($row, [
                'harga_satuan',
                'harga',
                'harga_pembelian',
                'harga_beli'
            ]);

            $biayaPemesanan = $this->value($row, [
                'biaya_pemesanan'
            ]);

            $nominal = $this->value($row, [
                'nominal'
            ]);

            $supplier = $this->value($row, [
                'supplier'
            ]);

            $leadTimeRaw = $this->value($row, [
                'lead_time_hari'
            ]);

            $statusPengadaan = $this->value($row, [
                'status_pengadaan'
            ]);


            /*
            |--------------------------------------------------------------------------
            | Validasi data utama
            |--------------------------------------------------------------------------
            */

            if (
                !$idPembelian
                || !$sku
                || !$namaCabang
                || $jumlah === null
                || $jumlah === ''
                || !$tanggalOrderRaw
            ) {
                continue;
            }


            $jumlah = $this->cleanNumber($jumlah);

            if ($jumlah <= 0) {
                continue;
            }


            /*
            |--------------------------------------------------------------------------
            | Format tanggal
            |--------------------------------------------------------------------------
            */

            $tanggalOrder = $this->formatTanggal(
                $tanggalOrderRaw
            );

            $tanggalTerima = $tanggalTerimaRaw
                ? $this->formatTanggal($tanggalTerimaRaw)
                : null;


            /*
            |--------------------------------------------------------------------------
            | Cari Product & Branch
            |--------------------------------------------------------------------------
            */

            $product = DB::table('products')
                ->where('sku', $sku)
                ->first();

            $branch = DB::table('branches')
                ->where('nama_cabang', $namaCabang)
                ->first();

            if (!$product || !$branch) {
                continue;
            }


            /*
            |--------------------------------------------------------------------------
            | Lead Time
            |--------------------------------------------------------------------------
            */

            $leadTimeHari = null;

            if (
                $leadTimeRaw !== null
                && $leadTimeRaw !== ''
            ) {

                $leadTimeHari = max(
                    0,
                    (int) $this->cleanNumber($leadTimeRaw)
                );

            } elseif (
                $tanggalOrder
                && $tanggalTerima
            ) {

                $leadTimeHari = Carbon::parse($tanggalOrder)
                    ->diffInDays(
                        Carbon::parse($tanggalTerima)
                    );
            }


            /*
            |--------------------------------------------------------------------------
            | Update harga + biaya produk
            |--------------------------------------------------------------------------
            */

            if ($nominal !== null && $nominal !== '') {

                $nominalCleaned =
                    (float) $this->cleanNumber($nominal);

                $jumlahCleaned =
                    (float) $jumlah;

                if ($jumlahCleaned > 0) {

                    $hargaSatuan =
                        $nominalCleaned / $jumlahCleaned;

                    /*
                     * Kalau Excel punya biaya_pemesanan,
                     * gunakan nilai Excel.
                     * Kalau tidak, fallback ke 5% nominal.
                     */

                    if (
                        $biayaPemesanan !== null
                        && $biayaPemesanan !== ''
                    ) {
                        $orderingCost =
                            (float) $this->cleanNumber(
                                $biayaPemesanan
                            );
                    } else {
                        $orderingCost =
                            $nominalCleaned * 0.05;
                    }


                    DB::table('products')
                        ->where('id', $product->id)
                        ->update([
                            'harga' =>
                                $hargaSatuan,

                            'biaya_penyimpanan' =>
                                $hargaSatuan * 0.15,

                            'biaya_pemesanan' =>
                                $orderingCost,

                            'updated_at' => now(),
                        ]);
                }

            } elseif (
                $hargaBeli !== null
                && $hargaBeli !== ''
            ) {

                $hargaBeliCleaned =
                    (float) $this->cleanNumber(
                        $hargaBeli
                    );

                if ($hargaBeliCleaned > 0) {

                    DB::table('products')
                        ->where('id', $product->id)
                        ->update([
                            'harga' =>
                                $hargaBeliCleaned,

                            'biaya_penyimpanan' =>
                                $hargaBeliCleaned * 0.15,

                            'updated_at' => now(),
                        ]);
                }
            }


            /*
            |--------------------------------------------------------------------------
            | Cegah stok masuk dobel ketika file di-import ulang
            |--------------------------------------------------------------------------
            */

            $existingTransaction = DB::table(
                'stock_transactions'
            )
                ->where(
                    'product_id',
                    $product->id
                )
                ->where(
                    'branch_id',
                    $branch->id
                )
                ->where(
                    'tipe',
                    'masuk'
                )
                ->where(
                    'jumlah',
                    $jumlah
                )
                ->whereDate(
                    'tanggal',
                    $tanggalOrder
                )
                ->exists();


            /*
            |--------------------------------------------------------------------------
            | Update stok hanya jika transaksi belum ada
            |--------------------------------------------------------------------------
            */

            if (!$existingTransaction) {

                $existingStock = DB::table(
                    'branch_product_stocks'
                )
                    ->where(
                        'branch_id',
                        $branch->id
                    )
                    ->where(
                        'product_id',
                        $product->id
                    )
                    ->first();


                if ($existingStock) {

                    DB::table(
                        'branch_product_stocks'
                    )
                        ->where(
                            'id',
                            $existingStock->id
                        )
                        ->update([
                            'stok' =>
                                $existingStock->stok
                                + $jumlah,

                            'updated_at' => now(),
                        ]);

                } else {

                    DB::table(
                        'branch_product_stocks'
                    )->insert([
                        'branch_id' =>
                            $branch->id,

                        'product_id' =>
                            $product->id,

                        'stok' =>
                            $jumlah,

                        'created_at' =>
                            now(),

                        'updated_at' =>
                            now(),
                    ]);
                }


                DB::table(
                    'stock_transactions'
                )->insert([
                    'product_id' =>
                        $product->id,

                    'branch_id' =>
                        $branch->id,

                    'tipe' =>
                        'masuk',

                    'jumlah' =>
                        $jumlah,

                    'tanggal' =>
                        $tanggalOrder,

                    'keterangan' =>
                        'Import pembelian '
                        . $idPembelian,

                    'created_at' =>
                        now(),

                    'updated_at' =>
                        now(),
                ]);
            }


            /*
            |--------------------------------------------------------------------------
            | Simpan histori Procurement
            |--------------------------------------------------------------------------
            |
            | tanggal_order  -> tanggal_pengadaan
            | tanggal_terima -> tanggal_diterima
            |
            */

            $statusDatabase =
                $tanggalTerima !== null
                    ? 'selesai'
                    : 'diproses';


            DB::table('procurements')
                ->updateOrInsert(
                    [
                        /*
                         * ID pembelian Excel dipakai sebagai
                         * identitas import agar tidak duplikat.
                         */
                        'sumber' =>
                            'import_pembelian:'
                            . $idPembelian,
                    ],
                    [
                        'item_request_id' =>
                            null,

                        'user_id' =>
                            null,

                        'branch_id' =>
                            $branch->id,

                        'product_id' =>
                            $product->id,

                        'jumlah' =>
                            $jumlah,

                        'status' =>
                            $statusDatabase,

                        'tanggal_pengadaan' =>
                            $tanggalOrder,

                        'tanggal_dikirim' =>
                            null,

                        'tanggal_diterima' =>
                            $tanggalTerima,

                        'lead_time_hari' =>
                            $leadTimeHari,

                        'keterangan' =>
                            'Import dataset. '
                            . 'Supplier: '
                            . ($supplier ?? '-')
                            . '. Status dataset: '
                            . ($statusPengadaan ?? '-'),

                        'created_at' =>
                            now(),

                        'updated_at' =>
                            now(),
                    ]
                );
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Helper ambil value
    |--------------------------------------------------------------------------
    */

    private function value($row, array $keys)
    {
        foreach ($keys as $key) {

            if (
                isset($row[$key])
                && $row[$key] !== null
                && $row[$key] !== ''
            ) {
                return trim(
                    (string) $row[$key]
                );
            }
        }

        return null;
    }


    /*
    |--------------------------------------------------------------------------
    | Helper angka
    |--------------------------------------------------------------------------
    */

    private function cleanNumber($value)
    {
        $value = trim((string) $value);

        $value = str_replace(',', '', $value);

        $value = str_replace('.', '', $value);

        return (int) $value;
    }


    /*
    |--------------------------------------------------------------------------
    | Helper tanggal
    |--------------------------------------------------------------------------
    */

    private function formatTanggal($value)
    {
        if (!$value) {
            return null;
        }

        if (is_numeric($value)) {

            return ExcelDate::excelToDateTimeObject(
                $value
            )->format('Y-m-d');
        }

        try {

            return Carbon::parse($value)
                ->format('Y-m-d');

        } catch (\Throwable $e) {

            return null;
        }
    }
}