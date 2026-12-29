<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Receipts parents bring from the ministry's portal. One becomes a
 * payment only once the bursar has found it on the portal.
 *
 * reference_key is the payment ID without spaces, dashes or case. It is
 * unique across every school, so one receipt cannot be used twice, and
 * it is emptied when a receipt is refused so a corrected one can follow.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ministry_receipts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignUuid('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignUuid('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->string('reference', 60);
            $table->string('reference_key', 60)->nullable()->unique();
            $table->string('national_matricule', 40);
            $table->decimal('amount', 10, 2);
            $table->date('paid_on');
            $table->string('scan_path')->nullable();
            $table->string('status', 20)->default('to_check');
            $table->string('refusal_reason', 150)->nullable();
            $table->foreignUuid('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->decimal('extra_amount', 10, 2)->nullable();
            $table->foreignUuid('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('checked_at')->nullable();
            $table->timestampsTz();

            $table->index(['school_id', 'status']);
            $table->index(['school_id', 'national_matricule']);
        });

        $this->allowMethods("'cash', 'bank_transfer', 'mobile_money', 'cheque', 'ministry_portal'");
    }

    public function down(): void
    {
        Schema::dropIfExists('ministry_receipts');

        $this->allowMethods("'cash', 'bank_transfer', 'mobile_money', 'cheque'");
    }

    private function allowMethods(string $methods): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE payments DROP CONSTRAINT IF EXISTS payments_method_check');
            DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_method_check CHECK (method IN ({$methods}))");
        }
    }
};
