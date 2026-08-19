<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\StockTransactionController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\UserItemRequestController;
use App\Http\Controllers\AdminItemRequestController;
use App\Http\Controllers\UserProductController;
use App\Http\Controllers\UserDashboardController;
use App\Http\Controllers\ImportDataController;
use App\Http\Controllers\StokCabangController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\ProcurementController;
use App\Http\Controllers\ForecastingController;
use App\Http\Controllers\EoqController;

// ROOT
Route::get('/', function () {
    if (!auth()->check()) {
        return redirect()->route('login');
    }

    if (auth()->user()->role === 'admin') {
        return redirect()->route('admin.dashboard');
    }

    if (auth()->user()->role === 'user') {
        return redirect()->route('user.dashboard');
    }

    abort(403);
});

// AUTH
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.process');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');


// ADMIN ONLY
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/dashboard', [DashboardController::class, 'index'])
        ->name('admin.dashboard');

    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/create', [ProductController::class, 'create']);
    Route::post('/products', [ProductController::class, 'store']);
    Route::get('/products/{product}/edit', [ProductController::class, 'edit']);
    Route::put('/products/{product}', [ProductController::class, 'update']);
    Route::delete('/products/{product}', [ProductController::class, 'destroy']);

    Route::get('/stock-transactions', [StockTransactionController::class, 'index']);
    Route::get('/stock-transactions/create', [StockTransactionController::class, 'create']);
    Route::post('/stock-transactions', [StockTransactionController::class, 'store']);

    Route::get('/users', [UserManagementController::class, 'index']);
    Route::get('/users/create', [UserManagementController::class, 'create']);
    Route::post('/users', [UserManagementController::class, 'store']);
    Route::get('/users/{user}/edit', [UserManagementController::class, 'edit']);
    Route::put('/users/{user}', [UserManagementController::class, 'update']);
    Route::delete('/users/{user}', [UserManagementController::class, 'destroy']);

    Route::get('/requests', [AdminItemRequestController::class, 'index']);
    Route::post('/requests/{itemRequest}/approve', [AdminItemRequestController::class, 'approve']);
    Route::post('/requests/{itemRequest}/reject', [AdminItemRequestController::class, 'reject']);
    Route::post('/requests/{itemRequest}/delivery-status', [AdminItemRequestController::class, 'updateDeliveryStatus']);

    Route::get('/import-data', [ImportDataController::class, 'index'])
    ->name('import.index');

    Route::post('/import-data/master', [ImportDataController::class, 'importMaster'])
    ->name('import.master');

    Route::post('/import-data/stok-awal', [ImportDataController::class, 'importStokAwal'])
    ->name('import.stok-awal');

    Route::post('/import-data/pembelian', [ImportDataController::class, 'importPembelian'])
    ->name('import.pembelian');

    Route::post('/import-data/penggunaan', [ImportDataController::class, 'importPenggunaan'])
    ->name('import.penggunaan');

    Route::get('/branch-stocks', [StokCabangController::class, 'index'])
    ->name('branch-stocks.index');

    Route::get('/reports/stock-recap', [LaporanController::class, 'rekapStok'])
    ->name('reports.stock-recap.index');

    Route::get('/reports/stock-recap/export', [LaporanController::class, 'exportRekapStok'])
    ->name('reports.stock-recap.export');

    Route::get('/procurements', [ProcurementController::class, 'index'])
    ->name('procurements.index');

    Route::post('/procurements/{procurement}/status', [ProcurementController::class, 'updateStatus'])
    ->name('procurements.update-status');

    Route::get('/forecasting', [ForecastingController::class, 'index'])
    ->name('forecasting.index');

    Route::get('/eoq', [EoqController::class, 'index'])->name('eoq.index');
});


// USER ONLY
Route::middleware(['auth', 'role:user'])->group(function () {
    Route::get('/user/dashboard', [UserDashboardController::class, 'index'])
        ->name('user.dashboard');

    Route::get('/user/products', [UserProductController::class, 'index']);
    Route::post('/user/products/{product}/use', [UserProductController::class, 'useItem']);

    Route::get('/user/requests', [UserItemRequestController::class, 'create']);
    Route::post('/user/requests', [UserItemRequestController::class, 'store']);
    Route::get('/user/request-status', [UserItemRequestController::class, 'status']);
    Route::post('/user/requests/{itemRequest}/receive', [UserItemRequestController::class, 'receive']);
});

// DEV DATA RESET (Hanya jalan di local environment)
Route::get('/api/reset-inventory-data', function () {
    if (!app()->environment('local')) {
        abort(403);
    }
    \Illuminate\Support\Facades\DB::table('stock_transactions')->truncate();
    \Illuminate\Support\Facades\DB::table('branch_product_stocks')->update(['stok' => 0]);
    \Illuminate\Support\Facades\DB::table('eoq_calculations')->truncate();
    return "Database reset sukses! Stok cabang di-reset ke 0, riwayat transaksi & riwayat perhitungan EOQ telah dikosongkan. Silakan lakukan import ulang sekarang.";
});