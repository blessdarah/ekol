<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Until now a school could only add secondary and high school
     * levels, so every existing school runs the secondary section.
     */
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->json('sections')->default('["secondary"]');
        });

        $this->allowCycles(['nursery', 'primary', 'secondary', 'high_school']);
    }

    public function down(): void
    {
        if (DB::table('levels')->where('cycle', 'nursery')->exists()) {
            throw new RuntimeException('Some schools have nursery levels. Remove them before undoing this migration.');
        }

        $this->allowCycles(['primary', 'secondary', 'high_school']);

        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('sections');
        });
    }

    /**
     * @param  list<string>  $cycles
     */
    private function allowCycles(array $cycles): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $list = "'".implode("', '", $cycles)."'";

        DB::statement('ALTER TABLE levels DROP CONSTRAINT IF EXISTS levels_cycle_check');
        DB::statement("ALTER TABLE levels ADD CONSTRAINT levels_cycle_check CHECK (cycle IN ({$list}))");
    }
};
