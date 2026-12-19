<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productive_stage_options', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->boolean('requires_company');
            $table->boolean('is_active');
            $table->timestamps();
        });

        DB::statement('ALTER TABLE productive_stage_options
            ADD CONSTRAINT chk_productive_stage_options_requires_company
            CHECK (requires_company IN (0, 1)),
            ADD CONSTRAINT chk_productive_stage_options_is_active
            CHECK (is_active IN (0, 1))');
    }

    public function down(): void
    {
        Schema::dropIfExists('productive_stage_options');
    }
};
