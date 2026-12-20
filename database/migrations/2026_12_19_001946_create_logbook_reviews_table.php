<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logbook_reviews', function (Blueprint $table) {
            $table->id();

            $table->foreignId('submission_id')
                ->unique()
                ->constrained('logbook_submissions')
                ->restrictOnDelete();

            $table->foreignId('reviewed_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('decision', 32);
            $table->text('observations')->nullable();
            $table->dateTime('reviewed_at');
            $table->timestamps();
        });

        DB::statement("ALTER TABLE logbook_reviews
            ADD CONSTRAINT chk_logbook_reviews_decision
            CHECK (decision IN ('APPROVED', 'CORRECTION_REQUIRED'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('logbook_reviews');
    }
};
