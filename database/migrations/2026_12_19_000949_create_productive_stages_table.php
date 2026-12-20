<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productive_stages', function (Blueprint $table) {
            $table->id();

            $table->foreignId('enrollment_id')
                ->constrained('enrollments')
                ->restrictOnDelete();

            $table->foreignId('option_id')
                ->constrained('productive_stage_options')
                ->restrictOnDelete();

            $table->foreignId('company_id')
                ->nullable()
                ->constrained('companies')
                ->restrictOnDelete();

            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->dateTime('activated_at')->nullable();

            $table->foreignId('activated_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('tutor_name', 200)->nullable();
            $table->string('tutor_email', 254)->nullable();
            $table->string('tutor_phone', 32)->nullable();
            $table->string('bitacoras_folder_item_id', 255)->nullable();
            $table->string('visitas_folder_item_id', 255)->nullable();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE productive_stages
            ADD CONSTRAINT chk_productive_stages_dates
            CHECK (ends_on IS NULL OR starts_on IS NULL OR ends_on >= starts_on)');
    }

    public function down(): void
    {
        Schema::dropIfExists('productive_stages');
    }
};
