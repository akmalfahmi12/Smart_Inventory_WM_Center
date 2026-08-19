<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockTransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = \Illuminate\Support\Facades\DB::table('stock_transactions')
            ->join('products', 'stock_transactions.product_id', '=', 'products.id')
            ->leftJoin('branches', 'stock_transactions.branch_id', '=', 'branches.id')
            ->select(
                'stock_transactions.id',
                'stock_transactions.tipe',
                'stock_transactions.jumlah',
                'stock_transactions.tanggal',
                'stock_transactions.keterangan',
                'products.nama_barang',
                'products.sku',
                'products.kategori',
                'branches.nama_cabang'
            );

        if ($request->filled('tanggal_mulai')) {
            $query->whereDate('stock_transactions.tanggal', '>=', $request->tanggal_mulai);
        }

        if ($request->filled('tanggal_selesai')) {
            $query->whereDate('stock_transactions.tanggal', '<=', $request->tanggal_selesai);
        }

        if ($request->filled('tipe')) {
            $query->where('stock_transactions.tipe', $request->tipe);
        }

        if ($request->filled('branch_id')) {
            $query->where('stock_transactions.branch_id', $request->branch_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('products.nama_barang', 'like', '%' . $search . '%')
                    ->orWhere('products.sku', 'like', '%' . $search . '%');
            });
        }

        $transactions = $query
            ->orderByDesc('stock_transactions.tanggal')
            ->orderByDesc('stock_transactions.id')
            ->paginate(25)
            ->withQueryString();

        $branches = \Illuminate\Support\Facades\DB::table('branches')
            ->orderBy('nama_cabang')
            ->get();

        return view('stock-transactions.index', [
            'pageTitle' => 'Transaksi Stok',
            'title' => 'Transaksi Stok',
            'transactions' => $transactions,
            'branches' => $branches,
        ]);
    }

    public function create()
    {
        $products = Product::orderBy('nama_barang')->get();

        return view('stock-transactions.create', [
            'products' => $products,
            'pageTitle' => 'Tambah Transaksi Stok',
            'title' => 'Tambah Transaksi Stok'
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'tipe' => 'required|in:masuk,keluar',
            'jumlah' => 'required|integer|min:1',
            'tanggal' => 'required|date',
            'keterangan' => 'nullable',
        ]);

        $product = Product::findOrFail($request->product_id);

        if ($request->tipe == 'keluar' && $product->stok < $request->jumlah) {
            return back()
                ->withErrors(['jumlah' => 'Stok tidak mencukupi untuk transaksi keluar.'])
                ->withInput();
        }

        DB::transaction(function () use ($request, $product) {
            StockTransaction::create([
                'product_id' => $request->product_id,
                'tipe' => $request->tipe,
                'jumlah' => $request->jumlah,
                'tanggal' => $request->tanggal,
                'keterangan' => $request->keterangan,
            ]);

            if ($request->tipe == 'masuk') {
                $product->stok += $request->jumlah;
            } else {
                $product->stok -= $request->jumlah;
            }

            $product->save();
        });

        return redirect('/stock-transactions')->with('success', 'Transaksi stok berhasil disimpan');
    }
}