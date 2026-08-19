<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\BranchProductStock;
use App\Models\StockTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserProductController extends Controller
{
    public function index()
    {
        $branchId = auth()->user()->branch_id;

        if (!$branchId) {
            return view('user.products', [
                'products' => collect(),
                'pageTitle' => 'Lihat Barang',
                'title' => 'Lihat Barang',
                'errorMessage' => 'Akun kamu belum memiliki cabang.',
            ]);
        }

        $products = Product::with([
            'branchStocks' => function ($query) use ($branchId) {
                $query->where('branch_id', $branchId);
            }
        ])->latest()->get();

        return view('user.products', [
            'products' => $products,
            'pageTitle' => 'Lihat Barang',
            'title' => 'Lihat Barang',
            'errorMessage' => null,
        ]);
    }

    public function useItem(Request $request, Product $product)
    {
        $request->validate([
            'jumlah' => 'required|integer|min:1',
        ]);

        $branchId = auth()->user()->branch_id;

        if (!$branchId) {
            return redirect('/user/products')
                ->with('error', 'Akun kamu belum memiliki cabang.');
        }


        /*
        |--------------------------------------------------------------------------
        | Ambil stok cabang
        |--------------------------------------------------------------------------
        */

        $branchStock = BranchProductStock::where('branch_id', $branchId)
            ->where('product_id', $product->id)
            ->first();

        if (
            !$branchStock
            || $branchStock->stok < $request->jumlah
        ) {
            return redirect('/user/products')
                ->with(
                    'error',
                    'Stok barang di cabang kamu tidak mencukupi.'
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Ambil EOQ / Safety Stock / ROP periode terbaru
        |--------------------------------------------------------------------------
        */

        $eoq = DB::table('eoq_calculations')
            ->where('branch_id', $branchId)
            ->where('product_id', $product->id)
            ->orderByDesc('periode')
            ->first();


        /*
        |--------------------------------------------------------------------------
        | Stok sebelum & sesudah transaksi
        |--------------------------------------------------------------------------
        */

        $stokSebelum = (int) $branchStock->stok;

        $stokSesudah =
            $stokSebelum - (int) $request->jumlah;


        /*
        |--------------------------------------------------------------------------
        | Deteksi apakah transaksi INI baru menembus ROP
        |--------------------------------------------------------------------------
        |
        | Contoh:
        |
        | ROP = 6
        | stok 8 -> 6  = popup
        |
        | stok 6 -> 5  = tidak popup lagi
        |
        */

        $crossedRop = false;

        if (
            $eoq
            && $eoq->reorder_point !== null
        ) {

            $crossedRop =
                $stokSebelum > $eoq->reorder_point
                && $stokSesudah <= $eoq->reorder_point;
        }


        /*
        |--------------------------------------------------------------------------
        | Simpan transaksi pemakaian
        |--------------------------------------------------------------------------
        */

        DB::transaction(function () use (
            $request,
            $product,
            $branchStock,
            $branchId,
            $stokSesudah
        ) {

            $branchStock->stok = $stokSesudah;
            $branchStock->save();


            StockTransaction::create([
                'product_id' => $product->id,
                'branch_id' => $branchId,
                'tipe' => 'keluar',
                'jumlah' => $request->jumlah,
                'tanggal' => now()->toDateString(),
                'keterangan' =>
                    'Barang digunakan oleh user: '
                    . auth()->user()->name,
            ]);

        });


        /*
        |--------------------------------------------------------------------------
        | Redirect + notifikasi
        |--------------------------------------------------------------------------
        */

        $redirect = redirect('/user/products')
            ->with(
                'success',
                'Barang berhasil digunakan dan stok cabang sudah berkurang.'
            );


        /*
        |--------------------------------------------------------------------------
        | Toast khusus ketika stok baru mencapai ROP
        |--------------------------------------------------------------------------
        */

        if ($crossedRop) {

            $statusStok =
                $eoq->safety_stock !== null
                && $stokSesudah <= $eoq->safety_stock
                    ? 'Kritis'
                    : 'Waspada';


            $redirect->with('inventory_alert', [
                'product_name' => $product->nama_barang,
                'stock' => $stokSesudah,
                'unit' => $product->satuan,
                'rop' => (int) $eoq->reorder_point,
                'safety_stock' => (int) $eoq->safety_stock,
                'status' => $statusStok,
            ]);
        }


        return $redirect;
    }
    }