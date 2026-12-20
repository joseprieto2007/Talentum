<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logbook_submissions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('logbook_id')
                ->constrained('logbooks')
                ->restrictOnDelete();

            $table->foreignId('submitted_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('document_id')
                ->unique()
                ->constrained('documents')
                ->restrictOnDelete();

            $table->unsignedSmallInteger('version_number');
            $table->dateTime('submitted_at');
            $table->date('reported_starts_on')->nullable();
            $table->date('reported_ends_on')->nullable();
            $table->timestamps();

            $table->unique(
                ['logbook_id', 'version_number'],
                'uq_logbook_submissions_logbook_version'
            );
        });

        DB::statement('ALTER TABLE logbook_submissions
            ADD CONSTRAINT chk_logbook_submissions_version
            CHECK (version_number >= 1)');
    }

    public function down(): void
    {
        Schema::dropIfExists('logbook_submissions');
    }
};
