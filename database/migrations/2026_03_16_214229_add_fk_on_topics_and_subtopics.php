<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
public function up(): void
{
    Schema::table('sub_topics', function (Blueprint $table) {
        // 1. Ensure the existing UUID column is nullable
        $table->uuid('topic_id')->nullable()->change();

        // 2. Add the constraint
        $table->foreign('topic_id')
              ->references('id')
              ->on('topics')
              ->onDelete('set null');
    });
}

public function down(): void
{
    Schema::table('sub_topics', function (Blueprint $table) {
        // 1. Drop the constraint first
        $table->dropForeign(['topic_id']);

        // 2. Optional: Revert the column to NOT NULL if that was the original state
        $table->uuid('topic_id')->nullable(false)->change();
    });
}


};
