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
        Schema::table('financial_institutions', function (Blueprint $table) {

            $table->string('email')->nullable()->after('contact');

            $table->string('website')->nullable()->after('email');

            $table->text('description')->nullable()->after('address');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('financial_institutions', function (Blueprint $table) {
            $table->dropColumn([
                'email',
                'website',
                'description',
            ]);
        });
    }
};
