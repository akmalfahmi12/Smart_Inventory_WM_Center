<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\ItemRequest;
use App\Models\Procurement;

class UserItemRequestController extends Controller
{
    public function create()
    {
        $user = Auth::user();

        if (!$user->branch_id) {
            return view('user.requests.create', [
                'pageTitle' => 'Permintaan Barang',
                'title' => 'Permintaan Barang',
                'products' => collect(),
                'errorMessage' => 'Akun user belum terhubung dengan cabang.',
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | Periode EOQ terbaru per barang + cabang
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
        | Produk cabang
        |--------------------------------------------------------------------------
        */

        $products = DB::table('branch_product_stocks')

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

            ->where(
                'branch_product_stocks.branch_id',
                $user->branch_id
            )

            ->where(
                'products.jenis',
                'Barang Habis Pakai'
            )

            ->select(
                'products.id',
                'products.nama_barang',
                'products.sku',
                'products.kategori',
                'products.satuan',

                'branch_product_stocks.stok',

                'ec.periode',
                'ec.eoq_result',
                'ec.safety_stock',
                'ec.reorder_point',

                DB::raw("
                    CASE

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
            )

            ->orderBy('products.nama_barang')

            ->get()

            ->map(function ($product) {

                /*
                |--------------------------------------------------------------------------
                | Rekomendasi pengadaan
                |--------------------------------------------------------------------------
                |
                | EOQ hanya menjadi rekomendasi jumlah pesan jika stok
                | sudah berstatus Waspada atau Kritis.
                |
                | Barang Aman tidak otomatis direkomendasikan untuk membeli.
                |
                */

                if (
                    in_array(
                        $product->status_stok,
                        ['Waspada', 'Kritis']
                    )
                    && (int) $product->eoq_result > 0
                ) {

                    $product->rekomendasi =
                        (int) $product->eoq_result;

                    $product->rekomendasi_tersedia = true;

                } else {

                    $product->rekomendasi = 0;

                    $product->rekomendasi_tersedia = false;
                }

                return $product;
            });


        return view('user.requests', [
            'pageTitle' => 'Permintaan Barang',
            'title' => 'Permintaan Barang',
            'products' => $products,
            'errorMessage' => null,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'mode_jumlah' => 'required|in:manual,rekomendasi',
            'jumlah' => 'nullable|integer|min:1',
            'keterangan' => 'nullable|string|max:255',
        ]);

        $user = Auth::user();

        if (!$user->branch_id) {
            return redirect()
                ->back()
                ->with('error', 'Akun user belum terhubung dengan cabang.');
        }

        $branchStock = DB::table('branch_product_stocks')
            ->where('branch_id', $user->branch_id)
            ->where('product_id', $request->product_id)
            ->first();

        if (!$branchStock) {
            return redirect()
                ->back()
                ->with('error', 'Barang tidak ditemukan pada cabang user.');
        }

        if ($request->mode_jumlah === 'rekomendasi') {

        /*
        |--------------------------------------------------------------------------
        | Ambil hasil EOQ terbaru
        |--------------------------------------------------------------------------
        */

        $eoq = DB::table('eoq_calculations')
            ->where(
                'branch_id',
                $user->branch_id
            )
            ->where(
                'product_id',
                $request->product_id
            )
            ->orderByDesc('periode')
            ->first();


        /*
        |--------------------------------------------------------------------------
        | Belum memiliki hasil perhitungan
        |--------------------------------------------------------------------------
        */

        if (
            !$eoq
            || $eoq->safety_stock === null
            || $eoq->reorder_point === null
            || $eoq->eoq_result === null
        ) {

            return redirect()
                ->back()
                ->with(
                    'error',
                    'Barang belum memiliki hasil EOQ, Safety Stock, dan ROP.'
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Tentukan status stok aktual
        |--------------------------------------------------------------------------
        */

        if (
            $branchStock->stok
            <= $eoq->safety_stock
        ) {

            $statusStok = 'Kritis';

        } elseif (
            $branchStock->stok
            <= $eoq->reorder_point
        ) {

            $statusStok = 'Waspada';

        } else {

            $statusStok = 'Aman';
        }


        /*
        |--------------------------------------------------------------------------
        | Rekomendasi hanya untuk Waspada / Kritis
        |--------------------------------------------------------------------------
        */

        if ($statusStok === 'Aman') {

            return redirect()
                ->back()
                ->with(
                    'error',
                    'Stok barang masih dalam status Aman sehingga belum memerlukan rekomendasi pengadaan.'
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Jumlah rekomendasi = EOQ
        |--------------------------------------------------------------------------
        */

        $jumlah = (int) $eoq->eoq_result;


        if ($jumlah < 1) {

            return redirect()
                ->back()
                ->with(
                    'error',
                    'Nilai EOQ barang belum valid.'
                );
        }

    } else {

        $jumlah = (int) $request->jumlah;
    }

        if ($jumlah < 1) {
            return redirect()
                ->back()
                ->with('error', 'Jumlah permintaan tidak valid.');
        }

        ItemRequest::create([
            'user_id' => $user->id,
            'branch_id' => $user->branch_id,
            'product_id' => $request->product_id,
            'jumlah' => $jumlah,
            'status' => 'pending',
            'tanggal_pengajuan' => now()->toDateString(),
            'keterangan' => $request->keterangan,
        ]);

        return redirect('/user/request-status')
            ->with('success', 'Permintaan barang berhasil dikirim.');
    }

    public function receive(ItemRequest $itemRequest)
    {
        $user = Auth::user();

        $canReceive = false;


        /*
        |--------------------------------------------------------------------------
        | MANUAL REQUEST
        |--------------------------------------------------------------------------
        | Hanya user yang mengajukan.
        */

        if (
            $itemRequest->source === 'manual'
            && $itemRequest->user_id === $user->id
        ) {
            $canReceive = true;
        }


        /*
        |--------------------------------------------------------------------------
        | SYSTEM RECOMMENDATION
        |--------------------------------------------------------------------------
        | Boleh diterima Branch Coordinator cabang tujuan.
        */

        if (
            $itemRequest->source === 'system'
            && $itemRequest->branch_id === $user->branch_id
        ) {
            $canReceive = true;
        }


        if (!$canReceive) {
            abort(403);
        }

        if ($itemRequest->status !== 'approved') {
            return redirect()
                ->back()
                ->with('error', 'Permintaan belum disetujui admin.');
        }

        $procurement = Procurement::where('item_request_id', $itemRequest->id)->first();

        if (!$procurement) {
            return redirect()
                ->back()
                ->with('error', 'Data pengadaan belum tersedia.');
        }

        if ($procurement->status === 'selesai') {
            return redirect()
                ->back()
                ->with('error', 'Barang sudah pernah diterima.');
        }

        if ($procurement->status !== 'dikirim') {
            return redirect()
                ->back()
                ->with(
                    'error',
                    'Barang belum dikirim oleh admin.'
                );
        }

        DB::transaction(function () use ($itemRequest, $procurement) {
            $branchStock = DB::table('branch_product_stocks')
                ->where('branch_id', $itemRequest->branch_id)
                ->where('product_id', $itemRequest->product_id)
                ->first();

            if ($branchStock) {
                DB::table('branch_product_stocks')
                    ->where('id', $branchStock->id)
                    ->update([
                        'stok' => $branchStock->stok + $itemRequest->jumlah,
                        'updated_at' => now(),
                    ]);
            } else {
                DB::table('branch_product_stocks')->insert([
                    'branch_id' => $itemRequest->branch_id,
                    'product_id' => $itemRequest->product_id,
                    'stok' => $itemRequest->jumlah,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('stock_transactions')->insert([
                'product_id' => $itemRequest->product_id,
                'branch_id' => $itemRequest->branch_id,
                'tipe' => 'masuk',
                'jumlah' => $itemRequest->jumlah,
                'tanggal' => now()->toDateString(),
                'keterangan' => 'Barang diterima dari pengadaan permintaan user',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $procurement->update([
                'status' => 'selesai',
                'tanggal_diterima' => now()->toDateString(),
            ]);

            if (\Illuminate\Support\Facades\Schema::hasColumn('item_requests', 'delivery_status')) {
                $itemRequest->update([
                    'delivery_status' => 'diterima',
                ]);
            }
        });

        return redirect()
            ->back()
            ->with('success', 'Barang berhasil diterima dan stok cabang sudah bertambah.');
    }

    public function status()
    {
        $user = Auth::user();

        $requests = DB::table('item_requests')
            ->join('products', 'item_requests.product_id', '=', 'products.id')
            ->leftJoin('branches', 'item_requests.branch_id', '=', 'branches.id')
            ->leftJoin('procurements', 'item_requests.id', '=', 'procurements.item_request_id')
            ->where(function ($query) use ($user) {

            // Permintaan manual milik user
            $query->where(
                'item_requests.user_id',
                $user->id
            )

            // Rekomendasi sistem untuk cabang user
            ->orWhere(function ($systemQuery) use ($user) {

                $systemQuery
                    ->where(
                        'item_requests.source',
                        'system'
                    )
                    ->where(
                        'item_requests.branch_id',
                        $user->branch_id
                    );

            });

        })
            ->select(
                'item_requests.id',
                'item_requests.jumlah',
                'item_requests.status',
                'item_requests.tanggal_pengajuan',
                'item_requests.keterangan',
                'item_requests.delivery_status',
                'products.nama_barang',
                'products.sku',
                'products.satuan',
                'branches.nama_cabang',
                'procurements.status as procurement_status',
                'procurements.tanggal_dikirim',
                'procurements.tanggal_diterima',
                'item_requests.source',
            )
            ->orderByDesc('item_requests.tanggal_pengajuan')
            ->orderByDesc('item_requests.id')
            ->get();

            /*
|--------------------------------------------------------------------------
| Rekomendasi sistem aktif untuk cabang user
|--------------------------------------------------------------------------
|
| Belum menjadi ItemRequest.
| Hanya ditampilkan agar Branch Coordinator tahu bahwa stok
| sudah memicu rekomendasi dan sedang menunggu tinjauan GA.
|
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


$systemRecommendations = DB::table('branch_product_stocks as bps')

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

    ->where(
        'bps.branch_id',
        $user->branch_id
    )

    ->where(
        'p.jenis',
        'Barang Habis Pakai'
    )

    ->whereNotNull('ec.reorder_point')
    ->whereNotNull('ec.safety_stock')
    ->whereNotNull('ec.eoq_result')

    ->whereColumn(
        'bps.stok',
        '<=',
        'ec.reorder_point'
    )

    /*
    |--------------------------------------------------------------------------
    | Jangan tampilkan lagi kalau rekomendasi sudah ditinjau GA
    |--------------------------------------------------------------------------
    */

    ->whereNotExists(function ($query) {

        $query
            ->select(DB::raw(1))
            ->from('item_requests as ir')

            ->whereColumn(
                'ir.branch_id',
                'bps.branch_id'
            )

            ->whereColumn(
                'ir.product_id',
                'bps.product_id'
            )

            ->where(
                'ir.source',
                'system'
            )

            ->whereColumn(
                'ir.recommendation_period',
                'ec.periode'
            );
    })

    ->select(
        'p.id as product_id',
        'p.nama_barang',
        'p.sku',
        'p.satuan',

        'bps.stok',

        'ec.periode',
        'ec.eoq_result',
        'ec.safety_stock',
        'ec.reorder_point',

        DB::raw("
            CASE
                WHEN bps.stok <= ec.safety_stock
                    THEN 'Kritis'
                ELSE 'Waspada'
            END as status_stok
        ")
    )

    ->orderBy('p.nama_barang')

    ->get();

        return view('user.request-status', [
            'pageTitle' => 'Status Permintaan',
            'title' => 'Status Permintaan',
            'requests' => $requests,
            'itemRequests' => $requests,
            'systemRecommendations' => $systemRecommendations,
            
        ]);
    }
}