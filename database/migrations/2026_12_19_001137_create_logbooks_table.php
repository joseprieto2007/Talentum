<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logbooks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('productive_stage_id')
                ->constrained('productive_stages')
                ->restrictOnDelete();

            $table->unsignedSmallInteger('number');
            $table->date('period_starts_on');
            $table->date('period_ends_on');
            $table->dateTime('due_at');
            $table->timestamps();

            $table->unique(
                ['productive_stage_id', 'number'],
                'uq_logbooks_stage_number'
            );
        });

        DB::statement('ALTER TABLE logbooks
            ADD CONSTRAINT chk_logbooks_number
            CHECK (number >= 1),
            ADD CONSTRAINT chk_logbooks_dates
            CHECK (period_ends_on >= period_starts_on)');
    }

    public function down(): void
    {
        Schema::dropIfExists('logbooks');
    }
};
