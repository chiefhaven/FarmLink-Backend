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
        //
         Schema::table('produce', function (Blueprint $table) {
            //drop foreign Key first
            $table->dropForeign(['category_id']);

            //create the new ForeignColumn
             $table->uuid('category_id')->change();

             //add the constraint again
             $table->foreign('category_id')->references('id')->on('categories')->cascadeOnDelete();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
         Schema::table('produce', function (Blueprint $table) {
            //drop foreign Key first
            $table->dropForeign(['category_id']);

            //create the new ForeignColumn
             $table->unsignedBigInteger('category_id')->change();

             //add the constraint again
             $table->foreign('category_id')->references('id')->on('categories');
        });
    }
};
