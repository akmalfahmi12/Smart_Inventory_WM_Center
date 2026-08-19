<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        Branch::updateOrCreate(
            ['nama_cabang' => 'WM Center Kuningan'],
            [
                'alamat' => 'Jl. H. R. Rasuna Said, Kuningan Timur, Jakarta Selatan',
                'status' => 'aktif',
            ]
        );

        Branch::updateOrCreate(
            ['nama_cabang' => 'WM Center Kemang'],
            [
                'alamat' => 'Kemang',
                'status' => 'aktif',
            ]
        );

        Branch::updateOrCreate(
            ['nama_cabang' => 'WM Center Pemuda'],
            [
                'alamat' => 'Pemuda',
                'status' => 'aktif',
            ]
        );
    }
}