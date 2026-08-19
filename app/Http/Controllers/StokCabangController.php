<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StokCabangController extends Controller
{
    public function index(Request $request)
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
        | Query stok cabang
        |--------------------------------------------------------------------------
        */

        $query = DB::table('branch_product_stocks')

            ->join(
                'branches',
                'branch_product_stocks.branch_id',
                '=',
                'branches.id'
            )

            ->join(
                'products',
                'branch_product_stocks.product_id',
                '=',
                'products.id'
            )

            ->leftJoinSub(
                $latestEoqPeriods,
                'latest_eoq',
                function ($join) {

                    $join
                        ->on(
                            'branch_product_stocks.branch_id',
                            '=',
                            'latest_eoq.branch_id'
                        )
                        ->on(
                            'branch_product_stocks.product_id',
                            '=',
                            'latest_eoq.product_id'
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
                            'branch_product_stocks.branch_id'
                        )
                        ->on(
                            'ec.product_id',
                            '=',
                            'branch_product_stocks.product_id'
                        )
                        ->on(
                            'ec.periode',
                            '=',
                            'latest_eoq.latest_periode'
                        );
                }
            )

            ->select(

                'branch_product_stocks.id',
                'branch_product_stocks.branch_id',
                'branch_product_stocks.product_id',
                'branch_product_stocks.stok',

                'branches.nama_cabang',

                'products.nama_barang',
                'products.sku',
                'products.jenis',
                'products.kategori',
                'products.satuan',

                /*
                |--------------------------------------------------------------------------
                | Hasil inventory terbaru
                |--------------------------------------------------------------------------
                */

                'ec.periode',
                'ec.eoq_result',
                'ec.lead_time',
                'ec.safety_stock',
                'ec.reorder_point',


                /*
                |--------------------------------------------------------------------------
                | Status stok baru
                |--------------------------------------------------------------------------
                |
                | Barang Habis Pakai:
                |
                | AMAN
                | stok > ROP
                |
                | WASPADA
                | SS < stok <= ROP
                |
                | KRITIS
                | stok <= SS
                |
                | BELUM DIHITUNG
                | belum tersedia SS / ROP
                |
                | Barang Tidak Habis Pakai:
                | ASET
                |
                */

                DB::raw("
                    CASE

                        WHEN products.jenis = 'Barang Tidak Habis Pakai'
                            THEN 'Aset'

                        WHEN ec.id IS NULL
                            THEN 'Belum Dihitung'

                        WHEN ec.safety_stock IS NULL
                            OR ec.reorder_point IS NULL
                            THEN 'Belum Dihitung'

                        WHEN branch_product_stocks.stok <= ec.safety_stock
                            THEN 'Kritis'

                        WHEN branch_product_stocks.stok <= ec.reorder_point
                            THEN 'Waspada'

                        ELSE 'Aman'

                    END as status_stok
                ")
            );


        /*
        |--------------------------------------------------------------------------
        | Filter Cabang
        |--------------------------------------------------------------------------
        */

        if ($request->filled('branch_id')) {

            $query->where(
                'branches.id',
                $request->branch_id
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Filter Jenis
        |--------------------------------------------------------------------------
        */

        if ($request->filled('jenis')) {

            $query->where(
                'products.jenis',
                $request->jenis
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Filter Kategori
        |--------------------------------------------------------------------------
        */

        if ($request->filled('kategori')) {

            $query->where(
                'products.kategori',
                $request->kategori
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Search
        |--------------------------------------------------------------------------
        */

        if ($request->filled('search')) {

            $search = $request->search;

            $query->where(function ($q) use ($search) {

                $q
                    ->where(
                        'products.nama_barang',
                        'like',
                        '%' . $search . '%'
                    )
                    ->orWhere(
                        'products.sku',
                        'like',
                        '%' . $search . '%'
                    );
            });
        }


        /*
        |--------------------------------------------------------------------------
        | Filter Status
        |--------------------------------------------------------------------------
        */

        if ($request->filled('status')) {

            /*
            |--------------------------------------------------------------------------
            | AMAN
            |--------------------------------------------------------------------------
            */

            if ($request->status === 'aman') {

                $query
                    ->where(
                        'products.jenis',
                        'Barang Habis Pakai'
                    )
                    ->whereNotNull(
                        'ec.reorder_point'
                    )
                    ->whereColumn(
                        'branch_product_stocks.stok',
                        '>',
                        'ec.reorder_point'
                    );
            }


            /*
            |--------------------------------------------------------------------------
            | WASPADA
            |--------------------------------------------------------------------------
            */

            if (
                $request->status === 'waspada'
                || $request->status === 'menipis'
            ) {

                $query
                    ->where(
                        'products.jenis',
                        'Barang Habis Pakai'
                    )
                    ->whereNotNull(
                        'ec.safety_stock'
                    )
                    ->whereNotNull(
                        'ec.reorder_point'
                    )
                    ->whereColumn(
                        'branch_product_stocks.stok',
                        '>',
                        'ec.safety_stock'
                    )
                    ->whereColumn(
                        'branch_product_stocks.stok',
                        '<=',
                        'ec.reorder_point'
                    );
            }


            /*
            |--------------------------------------------------------------------------
            | KRITIS
            |--------------------------------------------------------------------------
            */

            if ($request->status === 'kritis') {

                $query
                    ->where(
                        'products.jenis',
                        'Barang Habis Pakai'
                    )
                    ->whereNotNull(
                        'ec.safety_stock'
                    )
                    ->whereColumn(
                        'branch_product_stocks.stok',
                        '<=',
                        'ec.safety_stock'
                    );
            }


            /*
            |--------------------------------------------------------------------------
            | Habis
            |--------------------------------------------------------------------------
            |
            | Dipertahankan sementara untuk compatibility Blade/filter lama.
            | Secara status inventory, stok habis termasuk KRITIS.
            |
            */

            if ($request->status === 'habis') {

                $query
                    ->where(
                        'products.jenis',
                        'Barang Habis Pakai'
                    )
                    ->where(
                        'branch_product_stocks.stok',
                        '<=',
                        0
                    );
            }


            /*
            |--------------------------------------------------------------------------
            | Belum dihitung
            |--------------------------------------------------------------------------
            */

            if ($request->status === 'belum_dihitung') {

                $query
                    ->where(
                        'products.jenis',
                        'Barang Habis Pakai'
                    )
                    ->where(function ($q) {

                        $q
                            ->whereNull('ec.id')
                            ->orWhereNull('ec.safety_stock')
                            ->orWhereNull('ec.reorder_point');
                    });
            }


            /*
            |--------------------------------------------------------------------------
            | Aset
            |--------------------------------------------------------------------------
            */

            if ($request->status === 'aset') {

                $query->where(
                    'products.jenis',
                    'Barang Tidak Habis Pakai'
                );
            }
        }


        /*
        |--------------------------------------------------------------------------
        | Pagination
        |--------------------------------------------------------------------------
        */

        $stocks = $query
            ->orderBy('branches.nama_cabang')
            ->orderBy('products.nama_barang')
            ->paginate(50)
            ->withQueryString();


        /*
        |--------------------------------------------------------------------------
        | Data filter
        |--------------------------------------------------------------------------
        */

        $branches = DB::table('branches')
            ->orderBy('nama_cabang')
            ->get();


        $categories = DB::table('products')
            ->select('kategori')
            ->whereNotNull('kategori')
            ->where(
                'kategori',
                '!=',
                ''
            )
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori');


        /*
        |--------------------------------------------------------------------------
        | View
        |--------------------------------------------------------------------------
        */

        return view('branch_stocks.index', [

            'pageTitle' => 'Stok Cabang',

            'title' => 'Stok Cabang',

            'stocks' => $stocks,

            'branches' => $branches,

            'categories' => $categories,

        ]);
    }
}