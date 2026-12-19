<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cloud_accounts', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();

            $table->foreignId('linked_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('provider', 32);
            $table->string('institutional_email', 254);
            $table->string('tenant_id', 64);
            $table->string('drive_id', 255);
            $table->string('root_item_id', 255);
            $table->string('connection_status', 24);
            $table->string('credential_reference', 255);
            $table->dateTime('linked_at');
            $table->dateTime('last_verified_at')->nullable();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE cloud_accounts
            ADD CONSTRAINT chk_cloud_accounts_singleton
            CHECK (id = 1)');
    }

    public function down(): void
    {
        Schema::dropIfExists('cloud_accounts');
    }
};
