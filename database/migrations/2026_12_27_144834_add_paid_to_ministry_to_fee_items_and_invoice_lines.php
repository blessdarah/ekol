<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Some of what a school bills is paid on the ministry's portal, never
 * at the school. The fee says so, and each bill copies it, so money
 * from one side is never counted against the other's fees.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_items', function (Blueprint $table) {
            $table->boolean('paid_to_ministry')->default(false);
        });

        Schema::table('invoice_lines', function (Blueprint $table) {
            $table->boolean('paid_to_ministry')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('invoice_lines', function (Blueprint $table) {
            $table->dropColumn('paid_to_ministry');
        });

        Schema::table('fee_items', function (Blueprint $table) {
            $table->dropColumn('paid_to_ministry');
        });
    }
};
