<?php

namespace App\Http\Controllers;

use App\Models\ItemRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminItemRequestController extends Controller
{
    public function index()
    {
        // Permintaan manual dari cabang
        $requests = ItemRequest::with([
            'user',
            'product',
            'procurement',
        ])
        ->where('source', 'manual')
        ->latest()
        ->get();


        // Rekomendasi sistem yang sudah pernah ditinjau/dibuat menjadi request
        $systemRequests = ItemRequest::with(['user', 'product'])
            ->where('source', 'system')
            ->latest()
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Ambil periode EOQ terbaru untuk setiap barang pada setiap cabang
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
        | Rekomendasi otomatis dari sistem
        |--------------------------------------------------------------------------
        |
        | KRITIS:
        | stok <= Safety Stock
        |
        | WASPADA:
        | Safety Stock < stok <= ROP
        |
        */
        $systemRecommendations = DB::table('branch_product_stocks as bps')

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
                'p.satuan',

                'ec.periode',
                'ec.eoq_result',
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
            | Hanya barang habis pakai
            |--------------------------------------------------------------------------
            */
            ->where(
                'p.jenis',
                'Barang Habis Pakai'
            )

            ->whereNotNull('ec.eoq_result')
            ->whereNotNull('ec.safety_stock')
            ->whereNotNull('ec.reorder_point')

            /*
            |--------------------------------------------------------------------------
            | Trigger rekomendasi = stok sudah mencapai ROP
            |--------------------------------------------------------------------------
            */
            ->whereColumn(
                'bps.stok',
                '<=',
                'ec.reorder_point'
            )

            /*
            |--------------------------------------------------------------------------
            | Jangan tampilkan rekomendasi periode yang sudah pernah ditinjau
            |--------------------------------------------------------------------------
            */
            ->whereNotExists(function ($query) {

                $query
                    ->select(DB::raw(1))
                    ->from('item_requests as system_ir')

                    ->whereColumn(
                        'system_ir.branch_id',
                        'bps.branch_id'
                    )

                    ->whereColumn(
                        'system_ir.product_id',
                        'bps.product_id'
                    )

                    ->where(
                        'system_ir.source',
                        'system'
                    )

                    ->whereColumn(
                        'system_ir.recommendation_period',
                        'ec.periode'
                    );
            })

            /*
            |--------------------------------------------------------------------------
            | Jangan munculkan rekomendasi ganda
            |--------------------------------------------------------------------------
            |
            | Kalau barang/cabang yang sama sudah punya request:
            | - pending
            | - approved tetapi belum diterima
            |
            | maka rekomendasi otomatis disembunyikan sementara.
            |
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

                    ->where(function ($statusQuery) {

                        $statusQuery
                            ->where(
                                'ir.status',
                                'pending'
                            )

                            ->orWhere(function ($approvedQuery) {

                                $approvedQuery
                                    ->where(
                                        'ir.status',
                                        'approved'
                                    )

                                    ->where(function ($deliveryQuery) {

                                        $deliveryQuery
                                            ->whereNull(
                                                'ir.delivery_status'
                                            )

                                            ->orWhere(
                                                'ir.delivery_status',
                                                '!=',
                                                'diterima'
                                            );
                                    });
                            });
                    });
            })

            /*
            |--------------------------------------------------------------------------
            | Kritis paling atas
            |--------------------------------------------------------------------------
            */
            ->orderByRaw("
                CASE
                    WHEN bps.stok <= ec.safety_stock
                        THEN 0
                    ELSE 1
                END
            ")

            ->orderBy('b.nama_cabang')
            ->orderBy('p.nama_barang')

            ->get();


        return view('requests.index', [
            'requests' => $requests,
            'systemRequests' => $systemRequests,
            'systemRecommendations' => $systemRecommendations,
            'pageTitle' => 'Permintaan Barang',
            'title' => 'Permintaan Barang',
        ]);
    }

    public function escalate(ItemRequest $itemRequest)
    {
        /*
        |--------------------------------------------------------------------------
        | Hanya permintaan manual dari cabang
        |--------------------------------------------------------------------------
        */
        if ($itemRequest->source !== 'manual') {
            return back()->with(
                'error',
                'Hanya permintaan cabang yang dapat diajukan ke Super Admin.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Harus masih pending
        |--------------------------------------------------------------------------
        */
        if ($itemRequest->status !== 'pending') {
            return back()->with(
                'error',
                'Permintaan ini sudah pernah diproses.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Jangan diajukan dua kali
        |--------------------------------------------------------------------------
        */
        if ($itemRequest->escalated_at !== null) {
            return back()->with(
                'error',
                'Permintaan ini sudah diajukan ke Super Admin.'
            );
        }


        $itemRequest->update([
            'escalated_by' => auth()->id(),
            'escalated_at' => now(),
            'catatan_admin' => 'Permintaan telah ditinjau General Affairs dan diajukan ke Super Admin.',
        ]);


        return back()->with(
            'success',
            'Permintaan berhasil diajukan ke Super Admin untuk persetujuan.'
        );
    }

    public function reviewSystem(Request $request)
    {
        $request->validate([
            'branch_id' => 'required|integer|exists:branches,id',
            'product_id' => 'required|integer|exists:products,id',
            'periode' => 'required|string|max:7',
        ]);

        $recommendation = DB::table('branch_product_stocks as bps')
            ->join('branches as b', 'bps.branch_id', '=', 'b.id')
            ->join('products as p', 'bps.product_id', '=', 'p.id')
            ->join('eoq_calculations as ec', function ($join) use ($request) {
                $join
                    ->on('ec.branch_id', '=', 'bps.branch_id')
                    ->on('ec.product_id', '=', 'bps.product_id')
                    ->where('ec.periode', '=', $request->periode);
            })

            ->where('bps.branch_id', $request->branch_id)
            ->where('bps.product_id', $request->product_id)

            ->whereNotNull('ec.eoq_result')
            ->whereNotNull('ec.safety_stock')
            ->whereNotNull('ec.reorder_point')

            ->select(
                'bps.branch_id',
                'bps.product_id',
                'bps.stok',

                'b.nama_cabang',

                'p.sku',
                'p.nama_barang',
                'p.satuan',

                'ec.periode',
                'ec.eoq_result',
                'ec.safety_stock',
                'ec.reorder_point',
                'ec.lead_time',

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

            ->first();


        if (!$recommendation) {
        return redirect('/requests')
            ->with('error', 'Data rekomendasi tidak ditemukan.');
        }


        /*
        |--------------------------------------------------------------------------
        | Validasi ulang kondisi stok
        |--------------------------------------------------------------------------
        |
        | Jangan izinkan rekomendasi diproses jika stok sudah kembali Aman.
        |
        */
        if ($recommendation->stok > $recommendation->reorder_point) {
            return redirect('/requests')
                ->with(
                    'error',
                    'Stok barang sudah kembali Aman sehingga rekomendasi tidak lagi aktif.'
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Cek apakah rekomendasi periode ini sudah pernah ditinjau
        |--------------------------------------------------------------------------
        */
        $alreadyReviewed = ItemRequest::where(
                'branch_id',
                $recommendation->branch_id
            )
            ->where(
                'product_id',
                $recommendation->product_id
            )
            ->where(
                'source',
                'system'
            )
            ->where(
                'recommendation_period',
                $recommendation->periode
            )
            ->exists();


        if ($alreadyReviewed) {
            return redirect('/requests')
                ->with(
                    'error',
                    'Rekomendasi sistem untuk barang dan periode ini sudah pernah ditinjau.'
                );
        }


        return view(
            'requests.system-review',
            [
                'recommendation' => $recommendation,
                'pageTitle' => 'Tinjau Rekomendasi Sistem',
                'title' => 'Tinjau Rekomendasi Sistem',
            ]
        );
    }

    public function processSystemRecommendation(Request $request)
    {
        $request->validate([
            'branch_id' => 'required|integer|exists:branches,id',
            'product_id' => 'required|integer|exists:products,id',
            'periode' => 'required|string|max:7',
            'decision' => 'required|in:approve,reject',
        ]);


        /*
        |--------------------------------------------------------------------------
        | Ambil ulang rekomendasi dari database
        |--------------------------------------------------------------------------
        |
        | Jangan percaya nilai EOQ/Stok dari form.
        |
        */
        $recommendation = DB::table('branch_product_stocks as bps')

            ->join(
                'products as p',
                'bps.product_id',
                '=',
                'p.id'
            )

            ->join(
                'eoq_calculations as ec',
                function ($join) use ($request) {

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
                        ->where(
                            'ec.periode',
                            '=',
                            $request->periode
                        );
                }
            )

            ->where(
                'bps.branch_id',
                $request->branch_id
            )

            ->where(
                'bps.product_id',
                $request->product_id
            )

            ->whereNotNull(
                'ec.eoq_result'
            )

            ->whereNotNull(
                'ec.safety_stock'
            )

            ->whereNotNull(
                'ec.reorder_point'
            )

            ->select(
                'bps.branch_id',
                'bps.product_id',
                'bps.stok',

                'p.nama_barang',

                'ec.periode',
                'ec.eoq_result',
                'ec.safety_stock',
                'ec.reorder_point'
            )

            ->first();


        if (!$recommendation) {

            return redirect('/requests')
                ->with(
                    'error',
                    'Rekomendasi sistem tidak ditemukan.'
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Validasi ulang: stok masih harus Waspada / Kritis
        |--------------------------------------------------------------------------
        */
        if (
            $recommendation->stok >
            $recommendation->reorder_point
        ) {

            return redirect('/requests')
                ->with(
                    'error',
                    'Stok barang sudah kembali Aman. Rekomendasi tidak dapat diproses.'
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Jangan boleh diproses dua kali
        |--------------------------------------------------------------------------
        */
        $alreadyProcessed = ItemRequest::where(
                'branch_id',
                $recommendation->branch_id
            )

            ->where(
                'product_id',
                $recommendation->product_id
            )

            ->where(
                'source',
                'system'
            )

            ->where(
                'recommendation_period',
                $recommendation->periode
            )

            ->exists();


        if ($alreadyProcessed) {

            return redirect('/requests')
                ->with(
                    'error',
                    'Rekomendasi periode ini sudah pernah diproses.'
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Simpan keputusan GA
        |--------------------------------------------------------------------------
        */
        DB::transaction(function () use (
            $request,
            $recommendation
        ) {

            $approved =
                $request->decision === 'approve';


            ItemRequest::create([

                // Sistem adalah sumber rekomendasi,
                // bukan Branch Coordinator.
                'user_id' => null,

                'branch_id' =>
                    $recommendation->branch_id,

                'product_id' =>
                    $recommendation->product_id,

                // Jumlah selalu menggunakan EOQ dari database.
                'jumlah' =>
                    (int) $recommendation->eoq_result,

                'source' =>
                    'system',

                'recommendation_period' =>
                    $recommendation->periode,

                'tanggal_pengajuan' =>
                    now()->toDateString(),

                'status' =>
                    $approved
                        ? 'approved'
                        : 'rejected',

                'keterangan' =>
                    'Rekomendasi otomatis berdasarkan EOQ, Safety Stock, dan Reorder Point.',

                'catatan_admin' =>
                    $approved
                        ? 'Rekomendasi sistem disetujui oleh General Affairs.'
                        : 'Rekomendasi sistem ditolak oleh General Affairs.',

                'approved_by' =>
                    auth()->id(),

                'approved_at' =>
                    now(),
            ]);

        });


        if ($request->decision === 'approve') {

            return redirect('/requests')
                ->with(
                    'success',
                    'Rekomendasi sistem berhasil disetujui.'
                );
        }


        return redirect('/requests')
            ->with(
                'success',
                'Rekomendasi sistem berhasil ditolak.'
            );
    }

    public function approve($itemRequestId)
    {
        $itemRequest = ItemRequest::findOrFail($itemRequestId);

        if ($itemRequest->status !== 'pending') {

            return back()->with(
                'error',
                'Permintaan ini sudah pernah diproses.'
            );
        }


        $itemRequest->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);


        return back()->with(
            'success',
            'Permintaan berhasil disetujui dan siap diproses pada menu Pengadaan.'
        );
    }

    public function reject(Request $request, ItemRequest $itemRequest)
    {
        if ($itemRequest->status !== 'pending') {
            return redirect('/requests')->with('error', 'Permintaan ini sudah diproses.');
        }

        $itemRequest->update([
            'status' => 'rejected',
            'catatan_admin' => $request->catatan_admin,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return redirect('/requests')->with('success', 'Permintaan berhasil ditolak.');
    }

}