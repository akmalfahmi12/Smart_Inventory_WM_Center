<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class UserDashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user()->load('branch');
        $branch = $user->branch;

        $totalBarangCabang = 0;
        $totalStokCabang = 0;

        $stokAman = 0;
        $stokWaspada = 0;
        $stokKritis = 0;
        $belumDihitung = 0;

        $chartMonthLabels = [];
        $monthlyUsageData = [];
        $monthlyIncomingData = [];
        $topUsedProducts = collect();
        $attentionItems = collect();

        $procurementSummary = [
            'diproses' => 0,
            'dikirim' => 0,
            'selesai' => 0,
        ];

        $latestProcurements = collect();


        if ($branch) {


        /*
        |--------------------------------------------------------------------------
        | Periode grafik Januari - Desember 2026
        |--------------------------------------------------------------------------
        */
        $chartStartMonth = Carbon::create(2026, 1, 1)->startOfMonth();

        $chartEndMonth = Carbon::create(2026, 12, 1)->startOfMonth();

        $chartEndDate = $chartEndMonth
            ->copy()
            ->endOfMonth();



        /*
        |--------------------------------------------------------------------------
        | Pemakaian / barang keluar per bulan
        |--------------------------------------------------------------------------
        */
        $monthlyUsageRaw = DB::table('stock_transactions')
            ->selectRaw("
                DATE_FORMAT(tanggal, '%Y-%m') as periode,
                SUM(jumlah) as total
            ")
            ->where('branch_id', $branch->id)
            ->where('tipe', 'keluar')
            ->whereBetween('tanggal', [
                $chartStartMonth->toDateString(),
                $chartEndDate->toDateString(),
            ])
            ->groupBy('periode')
            ->pluck('total', 'periode');



        /*
        |--------------------------------------------------------------------------
        | Barang masuk per bulan
        |--------------------------------------------------------------------------
        */
        $monthlyIncomingRaw = DB::table('stock_transactions')
            ->selectRaw("
                DATE_FORMAT(tanggal, '%Y-%m') as periode,
                SUM(jumlah) as total
            ")
            ->where('branch_id', $branch->id)
            ->where('tipe', 'masuk')
            ->whereBetween('tanggal', [
                $chartStartMonth->toDateString(),
                $chartEndDate->toDateString(),
            ])
            ->groupBy('periode')
            ->pluck('total', 'periode');



        /*
        |--------------------------------------------------------------------------
        | Isi seluruh 6 bulan, termasuk bulan tanpa transaksi
        |--------------------------------------------------------------------------
        */
        for ($i = 0; $i < 12; $i++) {

            $month = $chartStartMonth
                ->copy()
                ->addMonths($i);

            $key = $month->format('Y-m');


            $chartMonthLabels[] = $month
                ->locale('id')
                ->translatedFormat('M Y');


            $monthlyUsageData[] = (int) (
                $monthlyUsageRaw[$key] ?? 0
            );


            $monthlyIncomingData[] = (int) (
                $monthlyIncomingRaw[$key] ?? 0
            );
        }



        /*
        |--------------------------------------------------------------------------
        | Top 5 barang paling banyak digunakan
        |--------------------------------------------------------------------------
        */
        $topUsedProducts = DB::table('stock_transactions as st')

                    ->join(
                        'products as p',
                        'st.product_id',
                        '=',
                        'p.id'
                    )

                    ->where(
                'st.branch_id',
                $branch->id
            )

            ->where(
                'st.tipe',
                'keluar'
            )

            ->whereBetween(
                'st.tanggal',
                [
                    $chartStartMonth->toDateString(),
                    $chartEndDate->toDateString(),
                ]
            )

            ->select(
                'p.id',
                'p.nama_barang',
                'p.sku',
                DB::raw('SUM(st.jumlah) as total_pemakaian')
            )

            ->groupBy(
                'p.id',
                'p.nama_barang',
                'p.sku'
            )

            ->orderByDesc(
                'total_pemakaian'
            )

            ->limit(5)

            ->get();

            /*
            |--------------------------------------------------------------------------
            | Ringkasan stok cabang
            |--------------------------------------------------------------------------
            */
            $totalBarangCabang = DB::table('branch_product_stocks')
                ->where('branch_id', $branch->id)
                ->count();


            $totalStokCabang = DB::table('branch_product_stocks')
                ->where('branch_id', $branch->id)
                ->sum('stok');


            /*
            |--------------------------------------------------------------------------
            | Ambil periode EOQ terbaru setiap barang
            |--------------------------------------------------------------------------
            */
            $latestEoqPeriods = DB::table('eoq_calculations')
                ->select(
                    'branch_id',
                    'product_id',
                    DB::raw('MAX(periode) as latest_periode')
                )
                ->groupBy(
                    'branch_id',
                    'product_id'
                );


            /*
            |--------------------------------------------------------------------------
            | Ambil stok + SS + ROP terbaru
            |--------------------------------------------------------------------------
            */
            $stockStatuses = DB::table('branch_product_stocks as bps')

                ->leftJoinSub(
                    $latestEoqPeriods,
                    'latest_eoq',
                    function ($join) {

                        $join
                            ->on(
                                'latest_eoq.branch_id',
                                '=',
                                'bps.branch_id'
                            )
                            ->on(
                                'latest_eoq.product_id',
                                '=',
                                'bps.product_id'
                            );
                    }
                )

                ->leftJoin(
                    'eoq_calculations as ec',
                    function ($join) {

                        $join
                            ->on(
                                'ec.branch_id',
                                '=',
                                'bps.branch_id'
                            )
                            ->on(
                                'ec.product_id',
                                '=',
                                'bps.product_id'
                            )
                            ->on(
                                'ec.periode',
                                '=',
                                'latest_eoq.latest_periode'
                            );
                    }
                )

                ->where(
                    'bps.branch_id',
                    $branch->id
                )

                ->select(
                    'bps.stok',
                    'ec.safety_stock',
                    'ec.reorder_point'
                )

                ->get();


            /*
            |--------------------------------------------------------------------------
            | Klasifikasi status stok
            |--------------------------------------------------------------------------
            |
            | stok <= SS              = Kritis
            | SS < stok <= ROP        = Waspada
            | stok > ROP              = Aman
            | SS / ROP belum ada      = Belum Dihitung
            |
            */
            foreach ($stockStatuses as $item) {

                if (
                    $item->safety_stock === null
                    || $item->reorder_point === null
                ) {

                    $belumDihitung++;

                    continue;
                }


                if ($item->stok <= $item->safety_stock) {

                    $stokKritis++;

                } elseif ($item->stok <= $item->reorder_point) {

                    $stokWaspada++;

                } else {

                    $stokAman++;
                }
            }
        }
        
        /*
        |--------------------------------------------------------------------------
        | Barang yang perlu perhatian
        |--------------------------------------------------------------------------
        |
        | Hanya barang:
        | - Kritis  : stok <= Safety Stock
        | - Waspada : Safety Stock < stok <= ROP
        |
        */
                $attentionItems = DB::table('branch_product_stocks as bps')

                    ->join(
                        'products as p',
                        'bps.product_id',
                        '=',
                        'p.id'
                    )

                    ->joinSub(
                        $latestEoqPeriods,
                        'latest_attention_eoq',
                        function ($join) {

                            $join
                                ->on(
                                    'latest_attention_eoq.branch_id',
                                    '=',
                                    'bps.branch_id'
                                )
                                ->on(
                                    'latest_attention_eoq.product_id',
                                    '=',
                                    'bps.product_id'
                                );
                        }
                    )

                    ->join(
                        'eoq_calculations as ec',
                        function ($join) {

                            $join
                                ->on(
                                    'ec.branch_id',
                                    '=',
                                    'bps.branch_id'
                                )
                                ->on(
                                    'ec.product_id',
                                    '=',
                                    'bps.product_id'
                                )
                                ->on(
                                    'ec.periode',
                                    '=',
                                    'latest_attention_eoq.latest_periode'
                                );
                        }
                    )

                    ->where(
                        'bps.branch_id',
                        $branch->id
                    )

                    ->whereNotNull(
                        'ec.safety_stock'
                    )

                    ->whereNotNull(
                        'ec.reorder_point'
                    )

                    // Hanya Waspada + Kritis
                    ->whereColumn(
                        'bps.stok',
                        '<=',
                        'ec.reorder_point'
                    )

                    ->select(
                        'p.nama_barang',
                        'p.sku',
                        'p.satuan',

                        'bps.stok',

                        'ec.safety_stock',
                        'ec.reorder_point',
                        'ec.periode',

                        DB::raw("
                            CASE
                                WHEN bps.stok <= ec.safety_stock
                                    THEN 'Kritis'
                                ELSE 'Waspada'
                            END as status_stok
                        ")
                    )

                    // Kritis tampil paling atas
                    ->orderByRaw("
                        CASE
                            WHEN bps.stok <= ec.safety_stock THEN 1
                            ELSE 2
                        END
                    ")

                    ->orderBy('bps.stok')

                    ->get();

        /*
        |--------------------------------------------------------------------------
        | Ringkasan pengadaan dari permintaan user
        |--------------------------------------------------------------------------
        */
        $procurementSummary = [
            'diproses' => DB::table('procurements')
                ->where('user_id', $user->id)
                ->where('status', 'diproses')
                ->count(),

            'dikirim' => DB::table('procurements')
                ->where('user_id', $user->id)
                ->where('status', 'dikirim')
                ->count(),

            'selesai' => DB::table('procurements')
                ->where('user_id', $user->id)
                ->where('status', 'selesai')
                ->count(),
        ];


        /*
        |--------------------------------------------------------------------------
        | Pengadaan terbaru user
        |--------------------------------------------------------------------------
        */
        $latestProcurements = DB::table('procurements as pr')

            ->join(
                'products as p',
                'pr.product_id',
                '=',
                'p.id'
            )

            ->where(
                'pr.user_id',
                $user->id
            )

            ->select(
                'pr.id',
                'pr.status',
                'pr.jumlah',
                'pr.tanggal_pengadaan',
                'pr.tanggal_dikirim',

                'p.nama_barang',
                'p.satuan'
            )

            ->orderByDesc(
                'pr.created_at'
            )

            ->limit(3)

            ->get();

        /*
        |--------------------------------------------------------------------------
        | Permintaan aktif user
        |--------------------------------------------------------------------------
        */
        $permintaanAktif = DB::table('item_requests')
            ->where('user_id', $user->id)
            ->whereIn(
                'status',
                ['pending', 'approved']
            )
            ->count();


        return view('user.dashboard', [

            'pageTitle' => 'Dashboard Branch',
            'title' => 'Dashboard Branch',

            'user' => $user,
            'branch' => $branch,

            'totalBarangCabang' => $totalBarangCabang,
            'totalStokCabang' => $totalStokCabang,

            'stokAman' => $stokAman,
            'stokWaspada' => $stokWaspada,
            'stokKritis' => $stokKritis,
            'belumDihitung' => $belumDihitung,

            'permintaanAktif' => $permintaanAktif,

            'chartMonthLabels' => $chartMonthLabels,
            'monthlyUsageData' => $monthlyUsageData,
            'monthlyIncomingData' => $monthlyIncomingData,
            'topUsedProducts' => $topUsedProducts,
            'attentionItems' => $attentionItems,

            'procurementSummary' => $procurementSummary,
            'latestProcurements' => $latestProcurements,
        ]);
    }
}