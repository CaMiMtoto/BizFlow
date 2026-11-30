<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('product_supplier_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->constrained('unit_of_measures')->restrictOnDelete();
            $table->string('supplier_product_code', 100)->nullable();
            $table->decimal('last_purchase_price', 20, 4)->nullable();
            $table->decimal('expected_purchase_price', 20, 4)->nullable();
            $table->char('currency_code', 3)->default('RWF');
            $table->smallInteger('lead_time_days')->nullable();
            $table->boolean('is_preferred')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_supplier_prices');
    }
};
