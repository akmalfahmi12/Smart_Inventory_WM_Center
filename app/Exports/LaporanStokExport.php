<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class LaporanStokExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    protected $rows;

    public function __construct(Collection $rows)
    {
        $this->rows = $rows;
    }

    public function collection()
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return [
            'Cabang',
            'SKU',
            'Nama Barang',
            'Jenis',
            'Kategori',
            'Satuan',
            'Stok Awal',
            'Stok Masuk',
            'Stok Keluar',
            'Stok Akhir',
        ];
    }

    public function map($row): array
    {
        return [
            $row->nama_cabang,
            $row->sku,
            $row->nama_barang,
            $row->jenis,
            $row->kategori,
            $row->satuan,
            $row->stok_awal,
            $row->stok_masuk,
            $row->stok_keluar,
            $row->stok_akhir,
        ];
    }
}