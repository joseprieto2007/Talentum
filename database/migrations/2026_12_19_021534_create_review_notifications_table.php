<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_notifications', function (Blueprint $table) {
            $table->id();

            $table->foreignId('review_id')
                ->constrained('logbook_reviews')
                ->restrictOnDelete();

            $table->foreignId('recipient_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('channel', 32);
            $table->string('status', 24);
            $table->dateTime('sent_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->unique(
                ['review_id', 'recipient_id', 'channel'],
                'uq_review_notifications_review_recipient_channel'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_notifications');
    }
};
