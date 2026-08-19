<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class PembelianImport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            'Pembelian Barang' => new PembelianSheetImport(),
        ];
    }   
}