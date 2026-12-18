<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A scheme is a teacher's work for a term, so removing its class
     * subject must fail loudly instead of quietly taking the scheme,
     * its items and its events with it.
     */
    public function up(): void
    {
        Schema::table('schemes', function (Blueprint $table) {
            $table->dropForeign(['class_subject_id']);
            $table->foreign('class_subject_id')->references('id')->on('class_subjects')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schemes', function (Blueprint $table) {
            $table->dropForeign(['class_subject_id']);
            $table->foreign('class_subject_id')->references('id')->on('class_subjects')->cascadeOnDelete();
        });
    }
};
