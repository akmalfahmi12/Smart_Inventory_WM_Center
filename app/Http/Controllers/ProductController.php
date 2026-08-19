<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $stockTotals = DB::table('branch_product_stocks')
            ->select(
                'product_id',
                DB::raw('COALESCE(SUM(stok), 0) as total_stok')
            )
            ->groupBy('product_id');

        $products = Product::query()
            ->leftJoinSub($stockTotals, 'stock_totals', function ($join) {
                $join->on('products.id', '=', 'stock_totals.product_id');
            })
            ->select(
                'products.*',
                DB::raw('COALESCE(stock_totals.total_stok, 0) as total_stok')
            )
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('products.nama_barang', 'like', "%{$search}%")
                        ->orWhere('products.sku', 'like', "%{$search}%");
                });
            })
            ->when($request->jenis, function ($query, $jenis) {
                $query->where('products.jenis', $jenis);
            })
            ->when($request->kategori, function ($query, $kategori) {
                $query->where('products.kategori', $kategori);
            })
            ->orderBy('products.nama_barang')
            ->paginate(25)
            ->withQueryString();

        $categories = Product::select('kategori')
            ->whereNotNull('kategori')
            ->where('kategori', '!=', '')
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori');

        return view('products.index', [
            'products' => $products,
            'categories' => $categories,
            'pageTitle' => 'Data Barang',
            'title' => 'Data Barang'
        ]);
    }

    public function create()
    {
        return view('products.create', [
            'pageTitle' => 'Tambah Barang',
            'title' => 'Tambah Barang'
        ]);
    }

    public function store(Request $request)
    {
        $request->validate(
            [
                'nama_barang' => 'required|string|max:150',
                'sku' => 'required|string|max:50|unique:products,sku',
                'jenis' => 'required|in:Barang Habis Pakai,Barang Tidak Habis Pakai',
                'kategori' => 'required|string|max:50',
                'satuan' => 'required|string|max:20',
                'harga' => 'required|numeric|min:0',
                'biaya_pemesanan' => 'required|numeric|min:0',
                'biaya_penyimpanan' => 'required|numeric|min:0',
            ],
            [
                'nama_barang.required' => 'Nama barang wajib diisi.',
                'sku.required' => 'SKU wajib diisi.',
                'sku.unique' => 'Kode barang sudah terdaftar.',
                'jenis.required' => 'Jenis barang wajib dipilih.',
                'jenis.in' => 'Jenis barang tidak valid.',
                'kategori.required' => 'Kategori barang wajib diisi.',
                'satuan.required' => 'Satuan barang wajib dipilih.',
                'harga.required' => 'Harga barang wajib diisi.',
                'biaya_pemesanan.required' => 'Biaya pemesanan wajib diisi.',
                'biaya_penyimpanan.required' => 'Biaya penyimpanan wajib diisi.',
            ]
        );

        Product::create([
            'nama_barang' => $request->nama_barang,
            'sku' => $request->sku,
            'jenis' => $request->jenis,
            'kategori' => $request->kategori,

            /*
            |--------------------------------------------------------------------------
            | Legacy compatibility
            |--------------------------------------------------------------------------
            | Stok aktual menggunakan branch_product_stocks.
            | Field stok pada products tidak lagi diinput pengguna.
            */
            'stok' => 0,

            'satuan' => $request->satuan,
            'harga' => (float) $request->harga,
            'biaya_pemesanan' => (float) $request->biaya_pemesanan,
            'biaya_penyimpanan' => (float) $request->biaya_penyimpanan,
        ]);

        return redirect('/products')
            ->with('success', 'Barang berhasil ditambahkan');
    }

    public function edit(Product $product)
    {
        return view('products.edit', [
            'product' => $product,
            'pageTitle' => 'Edit Barang',
            'title' => 'Edit Barang'
        ]);
    }

    public function editBranches(Product $product)
    {
        $branches = DB::table('branches')
            ->orderBy('nama_cabang')
            ->get();

        $assignedBranchIds = DB::table('branch_product_stocks')
            ->where('product_id', $product->id)
            ->pluck('branch_id')
            ->toArray();

        return view('products.branches', [
            'product' => $product,
            'branches' => $branches,
            'assignedBranchIds' => $assignedBranchIds,
            'pageTitle' => 'Atur Cabang Barang',
            'title' => 'Atur Cabang Barang',
        ]);
    }

    public function updateBranches(Request $request, Product $product)
    {
        $request->validate([
            'branch_ids' => 'nullable|array',
            'branch_ids.*' => 'integer|exists:branches,id',
        ]);

        $selectedBranchIds = collect($request->input('branch_ids', []))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $existingBranchIds = DB::table('branch_product_stocks')
            ->where('product_id', $product->id)
            ->pluck('branch_id')
            ->map(fn ($id) => (int) $id);

        /*
        |--------------------------------------------------------------------------
        | CABANG BARU YANG DIPILIH
        |--------------------------------------------------------------------------
        */

        $branchesToAdd = $selectedBranchIds->diff($existingBranchIds);

        foreach ($branchesToAdd as $branchId) {
            DB::table('branch_product_stocks')->insert([
                'branch_id' => $branchId,
                'product_id' => $product->id,
                'stok' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | CABANG YANG DIBATALKAN
        |--------------------------------------------------------------------------
        |
        | Assignment hanya boleh dihapus apabila benar-benar belum digunakan.
        |
        */

        $branchesToRemove = $existingBranchIds->diff($selectedBranchIds);

        $cannotRemove = [];

        foreach ($branchesToRemove as $branchId) {

            $branchStock = DB::table('branch_product_stocks')
                ->where('branch_id', $branchId)
                ->where('product_id', $product->id)
                ->first();

            $hasStock = $branchStock && (int) $branchStock->stok !== 0;

            $hasStockTransactions = DB::table('stock_transactions')
                ->where('branch_id', $branchId)
                ->where('product_id', $product->id)
                ->exists();

            $hasRequests = DB::table('item_requests')
                ->where('branch_id', $branchId)
                ->where('product_id', $product->id)
                ->exists();

            $hasClassification = DB::table('demand_classifications')
                ->where('branch_id', $branchId)
                ->where('product_id', $product->id)
                ->exists();

            $hasForecast = DB::table('forecast_results')
                ->where('branch_id', $branchId)
                ->where('product_id', $product->id)
                ->exists();

            $hasEoq = DB::table('eoq_calculations')
                ->where('branch_id', $branchId)
                ->where('product_id', $product->id)
                ->exists();

            if (
                $hasStock ||
                $hasStockTransactions ||
                $hasRequests ||
                $hasClassification ||
                $hasForecast ||
                $hasEoq
            ) {
                $branchName = DB::table('branches')
                    ->where('id', $branchId)
                    ->value('nama_cabang');

                $cannotRemove[] = $branchName ?? 'Cabang #' . $branchId;

                continue;
            }

            DB::table('branch_product_stocks')
                ->where('branch_id', $branchId)
                ->where('product_id', $product->id)
                ->delete();
        }

        if (!empty($cannotRemove)) {
            return redirect()
                ->route('products.branches.edit', $product->id)
                ->with(
                    'warning',
                    'Beberapa cabang tidak dapat dilepas karena barang sudah memiliki stok, transaksi, permintaan, atau hasil perhitungan: '
                    . implode(', ', $cannotRemove)
                );
        }

        return redirect('/products')
            ->with('success', 'Cabang barang berhasil diperbarui.');
    }

    public function update(Request $request, Product $product)
    {
        $request->validate(
            [
                'nama_barang' => 'required|string|max:150',

                'sku' => [
                    'required',
                    'string',
                    'max:50',
                    Rule::unique('products', 'sku')->ignore($product->id),
                ],

                'jenis' => 'required|in:Barang Habis Pakai,Barang Tidak Habis Pakai',

                'kategori' => 'required|string|max:50',

                'satuan' => 'required|string|max:20',

                'harga' => 'required|numeric|min:0',

                'biaya_pemesanan' => 'required|numeric|min:0',

                'biaya_penyimpanan' => 'required|numeric|min:0',
            ],
            [
                'nama_barang.required' => 'Nama barang wajib diisi.',

                'sku.required' => 'SKU wajib diisi.',

                'sku.unique' => 'Kode barang sudah terdaftar.',

                'jenis.required' => 'Jenis barang wajib dipilih.',

                'jenis.in' => 'Jenis barang tidak valid.',

                'kategori.required' => 'Kategori barang wajib diisi.',

                'satuan.required' => 'Satuan barang wajib dipilih.',

                'harga.required' => 'Harga barang wajib diisi.',

                'biaya_pemesanan.required' => 'Biaya pemesanan wajib diisi.',

                'biaya_penyimpanan.required' => 'Biaya penyimpanan wajib diisi.',
            ]
        );

        $product->update([
            'nama_barang' => $request->nama_barang,

            'sku' => $request->sku,

            'jenis' => $request->jenis,

            'kategori' => $request->kategori,

            'satuan' => $request->satuan,

            'harga' => (float) $request->harga,

            'biaya_pemesanan' => (float) $request->biaya_pemesanan,

            'biaya_penyimpanan' => (float) $request->biaya_penyimpanan,
        ]);

        return redirect('/products')
            ->with('success', 'Barang berhasil diperbarui');
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return redirect('/products')->with('success', 'Barang berhasil dihapus');
    }
}