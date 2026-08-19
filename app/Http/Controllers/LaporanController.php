<?php

namespace App\Http\Controllers;

use App\Exports\LaporanStokExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class LaporanController extends Controller
{
    public function rekapStok(Request $request)
    {
        $tanggalMulai = $request->tanggal_mulai ?? '2025-01-01';
        $tanggalSelesai = $request->tanggal_selesai ?? now()->toDateString();

        $reports = $this->buildRekapStokQuery($request, $tanggalMulai, $tanggalSelesai)
            ->paginate(50)
            ->withQueryString();

        $reports->getCollection()->transform(function ($item) {
            return $this->calculateRow($item);
        });

        $branches = DB::table('branches')
            ->orderBy('nama_cabang')
            ->get();

        $categories = DB::table('products')
            ->select('kategori')
            ->whereNotNull('kategori')
            ->where('kategori', '!=', '')
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori');

        return view('reports.stock_recap', [
            'pageTitle' => 'Laporan Persediaan',
            'title' => 'Laporan Rekap Stok',
            'reports' => $reports,
            'branches' => $branches,
            'categories' => $categories,
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
        ]);
    }

    public function exportRekapStok(Request $request)
    {
        $tanggalMulai = $request->tanggal_mulai ?? '2025-01-01';
        $tanggalSelesai = $request->tanggal_selesai ?? now()->toDateString();

        $rows = $this->buildRekapStokQuery($request, $tanggalMulai, $tanggalSelesai)
            ->get()
            ->map(function ($item) {
                return $this->calculateRow($item);
            });

        $filename = 'laporan_rekap_stok_' . $tanggalMulai . '_sd_' . $tanggalSelesai . '.xlsx';

        return Excel::download(new LaporanStokExport($rows), $filename);
    }

    public function forecastEoq(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | PERIODE FORECAST YANG SUDAH TERSIMPAN
        |--------------------------------------------------------------------------
        */

        $periods = DB::table('forecast_results')
            ->whereNotNull('periode')
            ->where('periode', '!=', '')
            ->distinct()
            ->orderByDesc('periode')
            ->pluck('periode');


        /*
        |--------------------------------------------------------------------------
        | DEFAULT PERIODE = FORECAST TERBARU
        |--------------------------------------------------------------------------
        */

        $selectedPeriod = $request->filled('periode')
            ? $request->periode
            : $periods->first();


        /*
        |--------------------------------------------------------------------------
        | BASE QUERY
        |--------------------------------------------------------------------------
        |
        | classification_id digunakan agar klasifikasi ADI/CV² yang ditampilkan
        | benar-benar klasifikasi yang digunakan saat forecast disimpan.
        |
        | EOQ dipasangkan berdasarkan:
        | - branch_id
        | - product_id
        | - periode
        |
        */

        $baseQuery = DB::table('forecast_results as fr')

            ->join(
                'demand_classifications as dc',
                'fr.classification_id',
                '=',
                'dc.id'
            )

            ->join(
                'branches as b',
                'fr.branch_id',
                '=',
                'b.id'
            )

            ->join(
                'products as p',
                'fr.product_id',
                '=',
                'p.id'
            )

            ->leftJoin(
                'eoq_calculations as ec',
                function ($join) {

                    $join
                        ->on(
                            'ec.branch_id',
                            '=',
                            'fr.branch_id'
                        )

                        ->on(
                            'ec.product_id',
                            '=',
                            'fr.product_id'
                        )

                        ->on(
                            'ec.periode',
                            '=',
                            'fr.periode'
                        );

                }
            );


        /*
        |--------------------------------------------------------------------------
        | FILTER
        |--------------------------------------------------------------------------
        */

        if ($selectedPeriod) {

            $baseQuery->where(
                'fr.periode',
                $selectedPeriod
            );

        }


        if ($request->filled('branch_id')) {

            $baseQuery->where(
                'fr.branch_id',
                $request->branch_id
            );

        }


        if ($request->filled('product_id')) {

            $baseQuery->where(
                'fr.product_id',
                $request->product_id
            );

        }


        /*
        |--------------------------------------------------------------------------
        | SUMMARY
        |--------------------------------------------------------------------------
        */

        $summary = (clone $baseQuery)

            ->selectRaw("
                COUNT(*) as total_data,

                SUM(
                    CASE
                        WHEN UPPER(fr.metode) = 'SES'
                        THEN 1
                        ELSE 0
                    END
                ) as total_ses,

                SUM(
                    CASE
                        WHEN UPPER(fr.metode) = 'SBA'
                        THEN 1
                        ELSE 0
                    END
                ) as total_sba,

                AVG(fr.mase) as avg_mase
            ")

            ->first();


        /*
        |--------------------------------------------------------------------------
        | DATA LAPORAN
        |--------------------------------------------------------------------------
        */

        $reports = (clone $baseQuery)

            ->select(

                /*
                |--------------------------------------------------------------------------
                | FORECAST
                |--------------------------------------------------------------------------
                */

                'fr.branch_id',
                'fr.product_id',
                'fr.periode',
                'fr.metode',
                'fr.alpha',
                'fr.hasil_forecast',
                'fr.mase',


                /*
                |--------------------------------------------------------------------------
                | CLASSIFICATION
                |--------------------------------------------------------------------------
                */

                'dc.period_start as classification_period_start',
                'dc.period_end as classification_period_end',
                'dc.adi',
                'dc.cv2',
                'dc.demand_pattern',
                'dc.forecast_method',


                /*
                |--------------------------------------------------------------------------
                | BRANCH + PRODUCT
                |--------------------------------------------------------------------------
                */

                'b.nama_cabang',

                'p.sku',
                'p.nama_barang',
                'p.kategori',
                'p.jenis',
                'p.satuan',


                /*
                |--------------------------------------------------------------------------
                | EOQ
                |--------------------------------------------------------------------------
                */

                'ec.eoq_result',
                'ec.lead_time',
                'ec.safety_stock',
                'ec.reorder_point'

            )

            ->orderBy('b.nama_cabang')
            ->orderBy('p.nama_barang')

            ->paginate(25)

            ->withQueryString();


        /*
        |--------------------------------------------------------------------------
        | FILTER CABANG
        |--------------------------------------------------------------------------
        */

        $branches = DB::table('forecast_results as fr')

            ->join(
                'branches as b',
                'fr.branch_id',
                '=',
                'b.id'
            )

            ->select(
                'b.id',
                'b.nama_cabang'
            )

            ->distinct()

            ->orderBy('b.nama_cabang')

            ->get();


        /*
        |--------------------------------------------------------------------------
        | FILTER BARANG
        |--------------------------------------------------------------------------
        */

        $products = DB::table('forecast_results as fr')

            ->join(
                'products as p',
                'fr.product_id',
                '=',
                'p.id'
            )

            ->select(
                'p.id',
                'p.sku',
                'p.nama_barang'
            )

            ->distinct()

            ->orderBy('p.nama_barang')

            ->get();


        /*
        |--------------------------------------------------------------------------
        | VIEW
        |--------------------------------------------------------------------------
        */

        return view(
            'reports.forecast_eoq',
            [

                'pageTitle' =>
                    'Laporan Persediaan',

                'title' =>
                    'Laporan Forecasting & EOQ',

                'reports' =>
                    $reports,

                'branches' =>
                    $branches,

                'products' =>
                    $products,

                'periods' =>
                    $periods,

                'selectedPeriod' =>
                    $selectedPeriod,

                'summary' =>
                    $summary,

            ]
        );
    }

    private function buildRekapStokQuery(Request $request, $tanggalMulai, $tanggalSelesai)
    {
        $stokAwalKeyword = '%stok awal%';

        $query = DB::table('branch_product_stocks as bps')
            ->join('branches as b', 'bps.branch_id', '=', 'b.id')
            ->join('products as p', 'bps.product_id', '=', 'p.id')
            ->leftJoin('stock_transactions as st', function ($join) {
                $join->on('st.branch_id', '=', 'b.id')
                    ->on('st.product_id', '=', 'p.id');
            })
            ->select(
                'b.id as branch_id',
                'b.nama_cabang',
                'p.id as product_id',
                'p.sku',
                'p.nama_barang',
                'p.jenis',
                'p.kategori',
                'p.satuan',
                'bps.stok as stok_saat_ini'
            )
            ->selectRaw(
                "COALESCE(SUM(CASE 
                    WHEN st.tipe = 'masuk'
                    AND (
                        st.tanggal < ?
                        OR (
                            COALESCE(LOWER(st.keterangan), '') LIKE ?
                            AND st.tanggal <= ?
                        )
                    )
                    THEN st.jumlah ELSE 0 END), 0) as stok_awal_masuk",
                [$tanggalMulai, $stokAwalKeyword, $tanggalMulai]
            )
            ->selectRaw(
                "COALESCE(SUM(CASE 
                    WHEN st.tipe = 'keluar'
                    AND st.tanggal < ?
                    THEN st.jumlah ELSE 0 END), 0) as stok_awal_keluar",
                [$tanggalMulai]
            )
            ->selectRaw(
                "COALESCE(SUM(CASE 
                    WHEN st.tipe = 'masuk'
                    AND st.tanggal BETWEEN ? AND ?
                    AND COALESCE(LOWER(st.keterangan), '') NOT LIKE ?
                    THEN st.jumlah ELSE 0 END), 0) as stok_masuk",
                [$tanggalMulai, $tanggalSelesai, $stokAwalKeyword]
            )
            ->selectRaw(
                "COALESCE(SUM(CASE 
                    WHEN st.tipe = 'keluar'
                    AND st.tanggal BETWEEN ? AND ?
                    THEN st.jumlah ELSE 0 END), 0) as stok_keluar",
                [$tanggalMulai, $tanggalSelesai]
            );

        if ($request->filled('branch_id')) {
            $query->where('b.id', $request->branch_id);
        }

        if ($request->filled('jenis')) {
            $query->where('p.jenis', $request->jenis);
        }

        if ($request->filled('kategori')) {
            $query->where('p.kategori', $request->kategori);
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('p.nama_barang', 'like', '%' . $search . '%')
                    ->orWhere('p.sku', 'like', '%' . $search . '%');
            });
        }

        return $query
            ->groupBy(
                'bps.id',
                'b.id',
                'b.nama_cabang',
                'p.id',
                'p.sku',
                'p.nama_barang',
                'p.jenis',
                'p.kategori',
                'p.satuan',
                'bps.stok'
            )
            ->orderBy('b.nama_cabang')
            ->orderBy('p.nama_barang');
    }

    private function calculateRow($item)
    {
        $stokAwal = (int) $item->stok_awal_masuk - (int) $item->stok_awal_keluar;
        $stokMasuk = (int) $item->stok_masuk;
        $stokKeluar = (int) $item->stok_keluar;
        $stokAkhir = $stokAwal + $stokMasuk - $stokKeluar;

        $item->stok_awal = $stokAwal;
        $item->stok_masuk = $stokMasuk;
        $item->stok_keluar = $stokKeluar;
        $item->stok_akhir = $stokAkhir;

        return $item;
    }
}