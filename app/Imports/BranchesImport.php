<?php

namespace App\Imports;

use App\Models\Branch;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class BranchesImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            $namaCabang = $row['nama_cabang'] ?? null;

            if (!$namaCabang) {
                continue;
            }

            Branch::updateOrCreate(
                [
                    'nama_cabang' => trim($namaCabang),
                ],
                [
                    'nama_cabang' => trim($namaCabang),
                    'alamat' => '-',
                    'status' => 'aktif',
                ]
            );
        }
    }
}