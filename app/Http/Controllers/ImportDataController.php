<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\MasterDataImport;
use App\Imports\StokAwalImport;
use App\Imports\PembelianImport;
use App\Imports\PenggunaanImport;

class ImportDataController extends Controller
{
    public function index()
    {
        return view('admin.import.index', [
            'pageTitle' => 'Import Data',
            'title' => 'Import Data',
        ]);
    }

    public function importMaster(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        $import = new MasterDataImport();

        Excel::import($import, $request->file('file'));

        return redirect()
            ->back()
            ->with('success', 'Import selesai. Cek database untuk memastikan data masuk.');
    }

    public function importStokAwal(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        Excel::import(new StokAwalImport, $request->file('file'));

        return redirect()
            ->back()
            ->with('success', 'Stok awal berhasil diimport.');
    }

    public function importPembelian(Request $request)
    {
        set_time_limit(600);
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        Excel::import(new PembelianImport, $request->file('file'));

        return redirect()
            ->back()
            ->with('success', 'Data pembelian / stok masuk berhasil diimport.');
    }

    public function importPenggunaan(Request $request)
    {
        set_time_limit(600);
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        Excel::import(new PenggunaanImport, $request->file('file'));

        return redirect()
            ->back()
            ->with('success', 'Data penggunaan / stok keluar berhasil diimport.');
    }
}