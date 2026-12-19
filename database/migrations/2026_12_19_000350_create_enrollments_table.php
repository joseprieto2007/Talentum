<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('training_group_id')
                ->constrained('training_groups')
                ->restrictOnDelete();

            $table->foreignId('apprentice_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->dateTime('enrolled_at');
            $table->dateTime('ended_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['training_group_id', 'apprentice_id'],
                'uq_enrollments_group_apprentice'
            );
        });
        DB::statement('ALTER TABLE enrollments
                ADD CONSTRAINT chk_enrollments_dates
                CHECK (ended_at IS NULL OR ended_at >= enrolled_at)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
