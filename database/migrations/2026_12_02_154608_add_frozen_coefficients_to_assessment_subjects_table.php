<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Each mark sheet keeps the coefficient it is weighted with, so
     * editing a subject's coefficient later never rewrites published
     * averages, ranks or report cards. Existing sheets keep the value
     * they are read with today.
     */
    public function up(): void
    {
        Schema::table('assessment_subjects', function (Blueprint $table) {
            $table->decimal('sequence_coeff', 3, 1)->nullable()->after('coefficient_id');
            $table->decimal('exam_coeff', 3, 1)->nullable()->after('sequence_coeff');
        });

        DB::table('assessment_subjects')->update([
            'sequence_coeff' => DB::raw('(SELECT coefficients.sequence_coeff FROM coefficients WHERE coefficients.id = assessment_subjects.coefficient_id)'),
            'exam_coeff' => DB::raw('(SELECT coefficients.exam_coeff FROM coefficients WHERE coefficients.id = assessment_subjects.coefficient_id)'),
        ]);

        Schema::table('assessment_subjects', function (Blueprint $table) {
            $table->decimal('sequence_coeff', 3, 1)->nullable(false)->change();
            $table->decimal('exam_coeff', 3, 1)->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assessment_subjects', function (Blueprint $table) {
            $table->dropColumn(['sequence_coeff', 'exam_coeff']);
        });
    }
};
