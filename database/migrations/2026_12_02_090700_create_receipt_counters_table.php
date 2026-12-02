<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Receipt numbers are handed out from one counter row per school and
 * year, locked while a payment is written, instead of MAX + 1 over the
 * year's receipts. A school's receipt number is unique, so a duplicate
 * fails loudly instead of being printed twice.
 */
return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('payments')
            ->select('school_id', 'receipt_no')
            ->whereNotNull('receipt_no')
            ->groupBy('school_id', 'receipt_no')
            ->havingRaw('count(*) > 1')
            ->get();

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException('Payments share a receipt number within a school; renumber them before migrating: '
                .$duplicates->map(fn (object $row) => "{$row->school_id} {$row->receipt_no}")->implode(', '));
        }

        Schema::create('receipt_counters', function (Blueprint $table) {
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('year', 2);
            $table->unsignedInteger('last_number');
            $table->primary(['school_id', 'year']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->unique(['school_id', 'receipt_no']);
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['school_id', 'receipt_no']);
        });

        Schema::dropIfExists('receipt_counters');
    }
};
