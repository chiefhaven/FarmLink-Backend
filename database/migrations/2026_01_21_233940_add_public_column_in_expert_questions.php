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
        Schema::table('expert_questions', function (Blueprint $table) {
            $table->boolean('public')->default(false)->after('question')->comment('Indicates if the question is public or private');
            $table->boolean('open')->default(true)->after('public')->comment('Indicates if the question is still open for further answers');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expert_questions', function (Blueprint $table) {
            $table->dropColumn('public');
            $table->dropColumn('open');
        });
    }
};
