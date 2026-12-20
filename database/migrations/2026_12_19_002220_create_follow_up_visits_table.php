<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('follow_up_visits', function (Blueprint $table) {
            $table->id();

            $table->foreignId('productive_stage_id')
                ->constrained('productive_stages')
                ->restrictOnDelete();

            $table->string('visit_type', 16);
            $table->date('due_on');
            $table->dateTime('scheduled_at')->nullable();
            $table->dateTime('carried_out_at')->nullable();

            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('observations')->nullable();

            $table->foreignId('document_id')
                ->nullable()
                ->unique()
                ->constrained('documents')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(
                ['productive_stage_id', 'visit_type'],
                'uq_follow_up_visits_stage_type'
            );
        });

        DB::statement("ALTER TABLE follow_up_visits
            ADD CONSTRAINT chk_follow_up_visits_type
            CHECK (visit_type IN ('INITIAL', 'PARTIAL', 'FINAL'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('follow_up_visits');
    }
};
