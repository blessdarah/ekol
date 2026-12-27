<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What the school tells its teachers, and which of them opened it. An
 * announcement without a publishing time is a draft; one with a time
 * still to come is scheduled, and shows by itself once that time comes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignUuid('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kind', 20);
            $table->string('title', 120);
            $table->text('body')->nullable();
            $table->string('title_fr', 120)->nullable();
            $table->text('body_fr')->nullable();
            $table->timestampTz('publish_at')->nullable();
            $table->timestampTz('edited_at')->nullable();
            $table->timestampsTz();

            $table->index(['school_id', 'publish_at']);
        });

        Schema::create('announcement_reads', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignUuid('announcement_id')->constrained('announcements')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestampTz('read_at');

            $table->unique(['announcement_id', 'user_id']);
            $table->index('user_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE announcements ADD CONSTRAINT announcements_kind_check CHECK (kind IN ('general', 'meeting', 'event', 'exam', 'fees', 'urgent'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_reads');
        Schema::dropIfExists('announcements');
    }
};
