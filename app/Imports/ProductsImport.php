<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ProductsImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $rows)
    {
        
        foreach ($rows as $row) {

            /*
            |--------------------------------------------------------------------------
            | Ambil data utama
            |--------------------------------------------------------------------------
            */

            $sku = isset($row['sku'])
                ? trim((string) $row['sku'])
                : null;

            $namaBarang = isset($row['nama_barang'])
                ? trim((string) $row['nama_barang'])
                : null;


            if (!$sku || !$namaBarang) {
                continue;
            }


            /*
            |--------------------------------------------------------------------------
            | Harga
            |--------------------------------------------------------------------------
            */

            $harga = $this->toNumber(
                $row['harga'] ?? 0
            );


            /*
            |--------------------------------------------------------------------------
            | Biaya Pemesanan (S)
            |--------------------------------------------------------------------------
            |
            | Nilai langsung dari kolom biaya_pemesanan sheet Produk.
            |
            */

            $biayaPemesanan = $this->toNumber(
                $row['biaya_pemesanan'] ?? 0
            );


            /*
            |--------------------------------------------------------------------------
            | Biaya Penyimpanan (H)
            |--------------------------------------------------------------------------
            |
            | Utamakan nilai dari Excel.
            | Fallback 15% harga hanya jika Excel kosong.
            |
            */

            $biayaPenyimpananRaw =
                $row['biaya_penyimpanan'] ?? null;


            if (
                $biayaPenyimpananRaw !== null
                && $biayaPenyimpananRaw !== ''
            ) {

                $biayaPenyimpanan =
                    $this->toNumber(
                        $biayaPenyimpananRaw
                    );

            } else {

                $biayaPenyimpanan =
                    $harga * 0.15;
            }


            /*
            |--------------------------------------------------------------------------
            | Cek produk lama
            |--------------------------------------------------------------------------
            */

            $existingProduct = DB::table('products')
                ->where('sku', $sku)
                ->first();


            /*
            |--------------------------------------------------------------------------
            | Update produk
            |--------------------------------------------------------------------------
            */

            if ($existingProduct) {

                DB::table('products')
                    ->where('id', $existingProduct->id)
                    ->update([
                        'nama_barang' =>
                            $namaBarang,

                        'jenis' =>
                            trim(
                                (string) (
                                    $row['jenis']
                                    ?? 'Barang Habis Pakai'
                                )
                            ),

                        'kategori' =>
                            trim(
                                (string) (
                                    $row['kategori']
                                    ?? 'Lainnya'
                                )
                            ),

                        'satuan' =>
                            trim(
                                (string) (
                                    $row['satuan']
                                    ?? 'pcs'
                                )
                            ),

                        'harga' =>
                            $harga,

                        'biaya_pemesanan' =>
                            $biayaPemesanan,

                        'biaya_penyimpanan' =>
                            $biayaPenyimpanan,

                        'updated_at' =>
                            now(),
                    ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Insert produk baru
            |--------------------------------------------------------------------------
            */

            else {

                DB::table('products')
                    ->insert([
                        'nama_barang' =>
                            $namaBarang,

                        'sku' =>
                            $sku,

                        'jenis' =>
                            trim(
                                (string) (
                                    $row['jenis']
                                    ?? 'Barang Habis Pakai'
                                )
                            ),

                        'kategori' =>
                            trim(
                                (string) (
                                    $row['kategori']
                                    ?? 'Lainnya'
                                )
                            ),

                        'satuan' =>
                            trim(
                                (string) (
                                    $row['satuan']
                                    ?? 'pcs'
                                )
                            ),

                        'stok' =>
                            0,

                        'harga' =>
                            $harga,

                        'biaya_pemesanan' =>
                            $biayaPemesanan,

                        'biaya_penyimpanan' =>
                            $biayaPenyimpanan,

                        'created_at' =>
                            now(),

                        'updated_at' =>
                            now(),
                    ]);
            }
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Helper konversi angka
    |--------------------------------------------------------------------------
    */

    private function toNumber($value): float
    {
        if ($value === null || $value === '') {
            return 0;
        }

        /*
         * Kalau Excel sudah memberi numeric asli,
         * langsung pakai nilainya.
         */
        if (is_numeric($value)) {
            return (float) $value;
        }


        /*
         * Fallback kalau format berupa string rupiah.
         */
        $value = trim((string) $value);

        $value = str_replace(
            ['Rp', ' ', '.'],
            '',
            $value
        );

        $value = str_replace(
            ',',
            '.',
            $value
        );


        return is_numeric($value)
            ? (float) $value
            : 0;
    }
}