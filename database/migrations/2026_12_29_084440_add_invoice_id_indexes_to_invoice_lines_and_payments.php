<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every bill is settled from its lines and its payments. PostgreSQL does
 * not index a foreign key by itself, so each bill read them by scanning
 * the lines and payments of every school.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_lines', function (Blueprint $table) {
            $table->index('invoice_id');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->index('invoice_id');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['invoice_id']);
        });

        Schema::table('invoice_lines', function (Blueprint $table) {
            $table->dropIndex(['invoice_id']);
        });
    }
};
