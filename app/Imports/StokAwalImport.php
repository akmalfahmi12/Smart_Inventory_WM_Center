<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class StokAwalImport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            'stok_awal' => new StokAwalSheetImport(),
        ];
    }
}