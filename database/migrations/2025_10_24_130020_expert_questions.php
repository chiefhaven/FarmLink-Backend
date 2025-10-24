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
        Schema::create('expert_questions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('question');
            $table->string('category')->nullable();
            $table->string('answered_by')->nullable();
            $table->text('answer')->nullable();
            $table->timestamp('answered_at')->nullable(); // <-- added
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expert_questions', function (Blueprint $table) {
            //
        });
    }
};
