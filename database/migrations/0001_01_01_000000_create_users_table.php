<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();

            $table->string('first_names', 100);
            $table->string('last_names', 100);
            $table->string('document_type', 12);
            $table->string('document_number', 32);

            $table->string('email', 254)->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('password', 255);

            $table->string('administrative_status', 24);
            $table->dateTime('disabled_at')->nullable();

            $table->foreignId('disabled_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->rememberToken();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(
                ['document_type', 'document_number'],
                'uq_users_document_type_number'
            );
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
