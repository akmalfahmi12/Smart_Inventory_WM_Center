<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
        {
            View::composer('layouts.app', function ($view) {

        $gaAttentionCount = 0;

        if (
            auth()->check()
            && auth()->user()->role === 'admin'
        ) {

            /*
            |--------------------------------------------------------------------------
            | Latest EOQ per cabang + barang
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
            | Rekomendasi Sistem Aktif
            |--------------------------------------------------------------------------
            */

            $systemRecommendationCount =
                DB::table('branch_product_stocks as bps')

                    ->join(
                        'products as p',
                        'bps.product_id',
                        '=',
                        'p.id'
                    )

                    ->joinSub(
                        $latestEoqPeriods,
                        'latest_badge_eoq',
                        function ($join) {

                            $join
                                ->on(
                                    'bps.branch_id',
                                    '=',
                                    'latest_badge_eoq.branch_id'
                                )
                                ->on(
                                    'bps.product_id',
                                    '=',
                                    'latest_badge_eoq.product_id'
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
                                    'latest_badge_eoq.latest_periode'
                                );

                        }
                    )

                    ->where(
                        'p.jenis',
                        'Barang Habis Pakai'
                    )

                    ->whereNotNull('ec.eoq_result')
                    ->whereNotNull('ec.safety_stock')
                    ->whereNotNull('ec.reorder_point')

                    ->whereColumn(
                        'bps.stok',
                        '<=',
                        'ec.reorder_point'
                    )

                    /*
                    * Sudah pernah ditinjau pada periode ini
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
                    * Masih mempunyai request aktif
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

                    ->count();


            /*
            |--------------------------------------------------------------------------
            | Permintaan Manual Aktif
            |--------------------------------------------------------------------------
            */

            $manualRequestCount =
                DB::table('item_requests')
                    ->where(
                        'source',
                        'manual'
                    )
                    ->where(
                        'status',
                        'pending'
                    )
                    ->count();


            $gaAttentionCount =
                $systemRecommendationCount
                + $manualRequestCount;
        }


        $view->with(
            'gaAttentionCount',
            $gaAttentionCount
        );
    });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
