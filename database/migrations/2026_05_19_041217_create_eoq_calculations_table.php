<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eoq_calculations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->integer('demand')->comment('Permintaan dari hasil forecast SBA');
            $table->decimal('ordering_cost', 15, 2)->comment('Biaya Pemesanan (S)');
            $table->decimal('holding_cost', 15, 2)->comment('Biaya Penyimpanan (H)');
            $table->integer('eoq_result')->comment('Hasil perhitungan EOQ');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eoq_calculations');
    }
};
