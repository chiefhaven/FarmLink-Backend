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
        Schema::rename('buyers', 'buyers_suppliers'); // Rename table to reflect both buyers and suppliers

        Schema::table('buyers_suppliers', function (Blueprint $table) {
            $table->string('type')->default('buyer')->after('name'); // 'buyer' or 'supplier'
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::rename('buyers_suppliers', 'buyers'); // Rename back to original

        Schema::table('buyers', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
