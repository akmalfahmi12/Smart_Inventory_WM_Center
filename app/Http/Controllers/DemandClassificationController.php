<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Product;
use App\Services\DemandClassificationService;
use App\Models\DemandClassification;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DemandClassificationController extends Controller
{
    protected DemandClassificationService $classificationService;

    public function __construct(DemandClassificationService $classificationService)
    {
        $this->classificationService = $classificationService;
    }

    public function index(Request $request)
    {
        $branches = Branch::orderBy('nama_cabang')->get();

        $branchId = $request->input('branch_id');
        $productId = $request->input('product_id');

        $firstUsageDate = DB::table('stock_transactions')
            ->where('tipe', 'keluar')
            ->min('tanggal');

        $lastUsageDate = DB::table('stock_transactions')
            ->where('tipe', 'keluar')
            ->max('tanggal');

        $tanggalMulai = $request->tanggal_mulai
            ?? ($firstUsageDate
                ? Carbon::parse($firstUsageDate)->startOfMonth()->toDateString()
                : now()->subMonths(11)->startOfMonth()->toDateString());

        $tanggalSelesai = $request->tanggal_selesai
            ?? ($lastUsageDate
                ? Carbon::parse($lastUsageDate)->endOfMonth()->toDateString()
                : now()->endOfMonth()->toDateString());

        $products = collect();
        $result = null;
        $monthlyData = collect();

        if ($branchId) {
            $products = Product::query()
                ->join(
                    'stock_transactions',
                    'products.id',
                    '=',
                    'stock_transactions.product_id'
                )
                ->where(
                    'stock_transactions.branch_id',
                    $branchId
                )
                ->where(
                    'stock_transactions.tipe',
                    'keluar'
                )
                ->select(
                    'products.id',
                    'products.nama_barang',
                    'products.sku',
                    'products.satuan'
                )
                ->distinct()
                ->orderBy('products.nama_barang')
                ->get();
        }

        if ($branchId && $productId) {

            // Ambil total penggunaan per bulan
            $usage = DB::table('stock_transactions')
                ->select(
                    DB::raw("DATE_FORMAT(tanggal, '%Y-%m') as periode"),
                    DB::raw('SUM(jumlah) as total_penggunaan')
                )
                ->where('branch_id', $branchId)
                ->where('product_id', $productId)
                ->where('tipe', 'keluar')
                ->whereDate('tanggal', '>=', $tanggalMulai)
                ->whereDate('tanggal', '<=', $tanggalSelesai)
                ->groupBy(
                    DB::raw("DATE_FORMAT(tanggal, '%Y-%m')")
                )
                ->orderBy('periode')
                ->pluck(
                    'total_penggunaan',
                    'periode'
                )
                ->toArray();

            // Buat semua periode bulan,
            // termasuk bulan yang demand-nya 0
            $start = Carbon::parse($tanggalMulai)
                ->startOfMonth();

            $end = Carbon::parse($tanggalSelesai)
                ->startOfMonth();

            $periods = CarbonPeriod::create(
                $start,
                '1 month',
                $end
            );

            $demands = [];

            foreach ($periods as $period) {
                $key = $period->format('Y-m');

                $jumlah = (int) ($usage[$key] ?? 0);

                $demands[] = $jumlah;

                $monthlyData->push([
                    'periode' => $key,
                    'nama_periode' => $period->translatedFormat('F Y'),
                    'demand' => $jumlah,
                ]);
            }

            // Kirim array demand ke Service
            $result = $this->classificationService
                ->calculate($demands);
            // Simpan hasil klasifikasi ke database
            if ($result['demand_pattern'] !== null) {

                DemandClassification::updateOrCreate(
                    [
                        'branch_id' => $branchId,
                        'product_id' => $productId,
                        'period_start' => Carbon::parse($tanggalMulai)
                            ->startOfMonth()
                            ->toDateString(),
                        'period_end' => Carbon::parse($tanggalSelesai)
                            ->endOfMonth()
                            ->toDateString(),
                    ],
                    [
                        'total_periods' => $result['total_periods'],
                        'demand_periods' => $result['demand_periods'],
                        'adi' => $result['adi'],
                        'cv2' => $result['cv2'],
                        'demand_pattern' => $result['demand_pattern'],
                        'forecast_method' => $result['forecast_method'],
                    ]
                );
            }
        }
        
        return view('demand-classification.index', [
            'branches' => $branches,
            'products' => $products,
            'branchId' => $branchId,
            'productId' => $productId,
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
            'result' => $result,
            'monthlyData' => $monthlyData,
        ]);
    }
}