<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The teaching log as teachers write it: one entry per lesson taught,
 * kept as a draft until it is submitted, the scheme of work sub-topics
 * it covered (fully or in part), and dated corrections added after it
 * is submitted, since a submitted log is never rewritten.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teaching_logs', function (Blueprint $table): void {
            $table->text('topic')->nullable()->change();
            $table->timestampTz('submitted_at')->nullable();
            $table->unique(['timetable_slot_id', 'date']);
            $table->index(['staff_id', 'date']);
        });

        Schema::create('teaching_log_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('teaching_log_id')->constrained('teaching_logs')->cascadeOnDelete();
            $table->foreignUuid('scheme_item_id')->constrained('scheme_items')->cascadeOnDelete();
            $table->string('coverage', 10)->default('full');
            $table->timestampsTz();

            $table->unique(['teaching_log_id', 'scheme_item_id']);
        });

        Schema::create('teaching_log_corrections', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('teaching_log_id')->constrained('teaching_logs')->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note');
            $table->timestampTz('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teaching_log_corrections');
        Schema::dropIfExists('teaching_log_items');

        Schema::table('teaching_logs', function (Blueprint $table): void {
            $table->dropIndex(['staff_id', 'date']);
            $table->dropUnique(['timetable_slot_id', 'date']);
            $table->dropColumn('submitted_at');
        });
    }
};
