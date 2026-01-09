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
        // Schema::rename('buyers', 'buyers_suppliers');

        Schema::create('purchase_supplies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_supplier_id')
                  ->constrained('buyers_suppliers')
                  ->nullable() // your buyers/suppliers table
                  ->onDelete('cascade');
            $table->string('item_name');
            $table->integer('quantity')->default(1);
            $table->string('unit_of_measure')->nullable();
            $table->decimal('unit_price', 12, 2)->nullable();
            $table->decimal('total_price', 12, 2)->nullable();
            $table->date('purchase_date')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_supplies');
    }
};
