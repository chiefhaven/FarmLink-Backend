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
        Schema::create('produce_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produce_id')->constrained('produce')->onDelete('cascade'); // Link to produce
            $table->string('market'); // Market location
            $table->decimal('price', 10, 2); // Price
            $table->date('price_date'); // Date of this price
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('produce_prices');
    }
};
