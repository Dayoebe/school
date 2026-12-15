<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pl_session_notification_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learning_session_id')->constrained('pl_learning_sessions')->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->string('event', 40);
            $table->string('deduplication_key', 190)->unique();
            $table->timestamp('sent_at');
            $table->timestamps();
            $table->index(['learning_session_id', 'event'], 'pl_session_delivery_event_index');
            $table->index(['recipient_id', 'sent_at'], 'pl_session_delivery_recipient_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pl_session_notification_deliveries');
    }
};
