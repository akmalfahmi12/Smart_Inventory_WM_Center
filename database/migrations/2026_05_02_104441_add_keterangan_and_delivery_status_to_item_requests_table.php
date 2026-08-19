<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('item_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('item_requests', 'keterangan')) {
                $table->text('keterangan')->nullable()->after('status');
            }

            if (!Schema::hasColumn('item_requests', 'delivery_status')) {
                $table->string('delivery_status')->nullable()->after('keterangan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('item_requests', function (Blueprint $table) {
            if (Schema::hasColumn('item_requests', 'delivery_status')) {
                $table->dropColumn('delivery_status');
            }

            if (Schema::hasColumn('item_requests', 'keterangan')) {
                $table->dropColumn('keterangan');
            }
        });
    }
};