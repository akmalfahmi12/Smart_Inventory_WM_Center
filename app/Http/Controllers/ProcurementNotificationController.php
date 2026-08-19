<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class ProcurementNotificationController extends Controller
{
    public function index()
    {
        /*
        |--------------------------------------------------------------------------
        | Ambil periode EOQ terbaru per cabang + produk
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
        | Notifikasi rekomendasi pengadaan
        |--------------------------------------------------------------------------
        |
        | Hanya menampilkan barang habis pakai yang:
        |
        | WASPADA
        | Safety Stock < stok <= ROP
        |
        | KRITIS
        | stok <= Safety Stock
        |
        | Barang Aman tidak ditampilkan.
        |
        */

        $notifications = DB::table(
                'branch_product_stocks as bps'
            )

            ->join(
                'branches as b',
                'bps.branch_id',
                '=',
                'b.id'
            )

            ->join(
                'products as p',
                'bps.product_id',
                '=',
                'p.id'
            )

            ->joinSub(
                $latestEoqPeriods,
                'latest_eoq',
                function ($join) {

                    $join
                        ->on(
                            'bps.branch_id',
                            '=',
                            'latest_eoq.branch_id'
                        )
                        ->on(
                            'bps.product_id',
                            '=',
                            'latest_eoq.product_id'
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
                            'latest_eoq.latest_periode'
                        );
                }
            )

            ->select(
                'bps.branch_id',
                'bps.product_id',
                'bps.stok',

                'b.nama_cabang',

                'p.sku',
                'p.nama_barang',
                'p.kategori',
                'p.satuan',

                'ec.periode',
                'ec.eoq_result',
                'ec.lead_time',
                'ec.safety_stock',
                'ec.reorder_point',

                DB::raw("
                    CASE

                        WHEN bps.stok <= ec.safety_stock
                            THEN 'Kritis'

                        WHEN bps.stok <= ec.reorder_point
                            THEN 'Waspada'

                        ELSE 'Aman'

                    END as status_stok
                ")
            )

            /*
            |--------------------------------------------------------------------------
            | Barang Habis Pakai saja
            |--------------------------------------------------------------------------
            */

            ->where(
                'p.jenis',
                'Barang Habis Pakai'
            )
            /*
            |--------------------------------------------------------------------------
            | Harus sudah memiliki SS dan ROP
            |--------------------------------------------------------------------------
            */

            ->whereNotNull(
                'ec.safety_stock'
            )

            ->whereNotNull(
                'ec.reorder_point'
            )

            /*
            |--------------------------------------------------------------------------
            | Trigger notifikasi
            |--------------------------------------------------------------------------
            |
            | stok <= ROP
            |
            */

            ->whereColumn(
                'bps.stok',
                '<=',
                'ec.reorder_point'
            )

            /*
            |--------------------------------------------------------------------------
            | Kritis ditampilkan paling atas
            |--------------------------------------------------------------------------
            */

            ->orderByRaw("
                CASE

                    WHEN bps.stok <= ec.safety_stock
                        THEN 0

                    ELSE 1

                END
            ")

            ->orderBy(
                'b.nama_cabang'
            )

            ->orderBy(
                'p.nama_barang'
            )

            ->get();


        /*
        |--------------------------------------------------------------------------
        | Ringkasan notifikasi
        |--------------------------------------------------------------------------
        */

        $totalKritis = $notifications
            ->where(
                'status_stok',
                'Kritis'
            )
            ->count();


        $totalWaspada = $notifications
            ->where(
                'status_stok',
                'Waspada'
            )
            ->count();


        $totalNotifikasi =
            $notifications->count();


        /*
        |--------------------------------------------------------------------------
        | View
        |--------------------------------------------------------------------------
        */

        return view(
            'procurement_notifications.index',
            [
                'pageTitle' =>
                    'Notifikasi Pengadaan',

                'title' =>
                    'Notifikasi Pengadaan',

                'notifications' =>
                    $notifications,

                'totalNotifikasi' =>
                    $totalNotifikasi,

                'totalWaspada' =>
                    $totalWaspada,

                'totalKritis' =>
                    $totalKritis,
            ]
        );
    }
}