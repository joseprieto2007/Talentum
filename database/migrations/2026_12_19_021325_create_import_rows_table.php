<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_rows', function (Blueprint $table) {
            $table->id();

            $table->foreignId('import_id')
                ->constrained('imports')
                ->restrictOnDelete();

            $table->string('sheet_name', 128);
            $table->unsignedInteger('row_number');
            $table->string('status', 24);
            $table->json('validation_errors')->nullable();
            $table->dateTime('processed_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['import_id', 'sheet_name', 'row_number'],
                'uq_import_rows_import_sheet_row'
            );
        });

        DB::statement('ALTER TABLE import_rows
            ADD CONSTRAINT chk_import_rows_number
            CHECK (`row_number` >= 1)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('import_rows');
    }
};
