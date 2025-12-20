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
        // Rename the table
        //Schema::rename('subtopic', 'subtopics');

        Schema::table('subtopics', function (Blueprint $table) {

            // Change columns to uuid
            $table->uuid('id')->change();
            $table->uuid('topic_id')->change();
        });
    }

    public function down(): void
    {
        Schema::table('subtopics', function (Blueprint $table) {
            // Optional: reverse uuid back to previous type
            $table->bigIncrements('id')->change();
            $table->unsignedBigInteger('topic_id')->change();
        });

        Schema::rename('subtopics', 'subtopic');
    }
};
