<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What the school pays the teachers it employs itself (PTA teachers):
 * the salary agreed from a month on, the periods counted for a month
 * when the teacher is paid by the period, and the payments made.
 * Months are kept as "2026-12".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_salaries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignUuid('staff_id')->constrained('users')->cascadeOnDelete();
            $table->string('basis', 20);
            $table->decimal('amount', 10, 2);
            $table->string('starts_month', 7);
            $table->foreignUuid('set_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->unique(['staff_id', 'starts_month']);
        });

        Schema::create('staff_pay_months', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignUuid('staff_id')->constrained('users')->cascadeOnDelete();
            $table->string('month', 7);
            $table->unsignedSmallInteger('periods');
            $table->timestampsTz();

            $table->unique(['staff_id', 'month']);
        });

        Schema::create('staff_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignUuid('staff_id')->constrained('users')->cascadeOnDelete();
            $table->string('month', 7);
            $table->decimal('amount', 10, 2);
            $table->string('method');
            $table->string('reference')->nullable();
            $table->date('paid_on');
            $table->foreignUuid('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('cancelled_at')->nullable();
            $table->foreignUuid('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->index(['staff_id', 'month']);
            $table->index(['school_id', 'month']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE staff_salaries ADD CONSTRAINT staff_salaries_basis_check CHECK (basis IN ('monthly', 'per_period'))");
            DB::statement('ALTER TABLE staff_salaries ADD CONSTRAINT staff_salaries_amount_check CHECK (amount > 0)');
            DB::statement('ALTER TABLE staff_payments ADD CONSTRAINT staff_payments_amount_check CHECK (amount > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_payments');
        Schema::dropIfExists('staff_pay_months');
        Schema::dropIfExists('staff_salaries');
    }
};
