<?php

namespace App\Http\Controllers;

use App\Models\Procurement;
use App\Models\ItemRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProcurementController extends Controller
{
    public function index(Request $request)
    {
        $query = Procurement::query()
            ->leftJoin('users', 'procurements.user_id', '=', 'users.id')
            ->join('branches', 'procurements.branch_id', '=', 'branches.id')
            ->join('products', 'procurements.product_id', '=', 'products.id')
            ->select(
                'procurements.*',
                'users.name as user_name',
                'branches.nama_cabang',
                'products.nama_barang',
                'products.sku',
                'products.kategori',
                'products.satuan'
            );

        if ($request->filled('status')) {
            $query->where('procurements.status', $request->status);
        }

        if ($request->filled('branch_id')) {
            $query->where('procurements.branch_id', $request->branch_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('products.nama_barang', 'like', '%' . $search . '%')
                    ->orWhere('products.sku', 'like', '%' . $search . '%')
                    ->orWhere('users.name', 'like', '%' . $search . '%');
            });
        }

        $procurements = $query
            ->orderByDesc('procurements.created_at')
            ->paginate(25)
            ->withQueryString();

        $branches = DB::table('branches')
            ->orderBy('nama_cabang')
            ->get();

            /*
            |--------------------------------------------------------------------------
            | Permintaan yang sudah disetujui dan siap dibuat menjadi pengadaan
            |--------------------------------------------------------------------------
            |
            | Hanya request:
            | - status approved
            | - belum memiliki procurement
            |
            */
            $readyRequests = ItemRequest::with([
                    'product',
                    'user',
                    'branch',

                ])

                ->where(
                    'status',
                    'approved'
                )

                ->whereDoesntHave(
                    'procurement'
                )

                ->orderBy(
                    'tanggal_pengajuan'
                )

                ->get();

        return view('procurements.index', [
            'pageTitle' => 'Pengadaan',
            'title' => 'Pengadaan',
            'procurements' => $procurements,
            'branches' => $branches,
            'readyRequests' => $readyRequests,
        ]);
    }

    public function process(ItemRequest $itemRequest)
    {
        if ($itemRequest->status !== 'approved') {
            return redirect()
                ->back()
                ->with('error', 'Permintaan belum disetujui.');
        }

        if ($itemRequest->procurement()->exists()) {
            return redirect()
                ->back()
                ->with('error', 'Permintaan ini sudah diproses menjadi pengadaan.');
        }

        DB::transaction(function () use ($itemRequest) {

            Procurement::create([
                'item_request_id' => $itemRequest->id,
                'user_id' => $itemRequest->user_id,
                'branch_id' => $itemRequest->branch_id,
                'product_id' => $itemRequest->product_id,
                'jumlah' => $itemRequest->jumlah,
                'status' => 'diproses',

                'sumber' => $itemRequest->source === 'system'
                    ? 'rekomendasi_sistem'
                    : 'permintaan_user',

                'tanggal_pengadaan' => now()->toDateString(),

                'keterangan' => $itemRequest->source === 'system'
                    ? 'Pengadaan dari rekomendasi sistem yang telah disetujui General Affairs.'
                    : 'Pengadaan dari permintaan cabang yang telah disetujui.',
            ]);

        });
    
        return redirect()
            ->back()
            ->with('success', 'Permintaan berhasil diproses menjadi pengadaan.');
    }

    public function updateStatus(
    Request $request,
    Procurement $procurement
) {
    $request->validate([
        'status' => 'required|in:dikirim,dibatalkan',
    ]);


    /*
    |--------------------------------------------------------------------------
    | Hanya procurement Diproses yang masih boleh diubah GA
    |--------------------------------------------------------------------------
    */

    if ($procurement->status !== 'diproses') {

        return redirect()
            ->back()
            ->with(
                'error',
                'Status pengadaan ini sudah tidak dapat diubah oleh General Affairs.'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Tandai barang dikirim
    |--------------------------------------------------------------------------
    */

    if ($request->status === 'dikirim') {

        $procurement->update([
            'status' => 'dikirim',
            'tanggal_dikirim' => now()->toDateString(),
        ]);

        return redirect()
            ->back()
            ->with(
                'success',
                'Barang berhasil ditandai sebagai dikirim ke cabang.'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Batalkan sebelum barang dikirim
    |--------------------------------------------------------------------------
    */

    $procurement->update([
        'status' => 'dibatalkan',
    ]);

    return redirect()
        ->back()
        ->with(
            'success',
            'Pengadaan berhasil dibatalkan.'
        );
}

}