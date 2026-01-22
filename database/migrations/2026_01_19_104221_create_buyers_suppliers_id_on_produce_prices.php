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
        Schema::table('produce_prices', function (Blueprint $table) {
           //dropForeignKey(distributors_id)
           $table->dropForeign(['distributor_id']);
           //renameColumn(distributors_id, buyers_suppliers_id)
           $table->renameColumn('distributor_id', 'buyers_suppliers_id');
           //create a newFk
           $table->foreign('buyers_suppliers_id')->references('id')->on('buyers_suppliers');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('produce_prices', function (Blueprint $table) {
            //
            //dropForeignKey(buyers_suppliers_id)
            $table->dropForeign(['buyers_suppliers_id']);
            //renameColumn(buyers_suppliers_id, distributors_id)
            $table->renameColumn('buyers_suppliers_id', 'distributor_id');
            //create a newFk
            $table->foreign('distributor_id')->references('id')->on('distributors');
        });
    }
};
