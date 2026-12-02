<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Money a parent paid by mobile money is always recorded, but when it
 * lands on an invoice that was settled meanwhile (cash at the office,
 * a second request) the part above the balance is kept here, so the
 * bursar can see it and refund it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mobile_payments', function (Blueprint $table) {
            $table->decimal('overpaid_amount', 10, 2)->nullable()->after('payment_id');
        });
    }

    public function down(): void
    {
        Schema::table('mobile_payments', function (Blueprint $table) {
            $table->dropColumn('overpaid_amount');
        });
    }
};
