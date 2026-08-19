<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class PenggunaanImport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            'Penggunaan Barang' => new PenggunaanSheetImport(),
        ];
    }
}