<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('schedule_id')->nullable()->constrained('learning_schedules')->nullOnDelete();
            $table->date('session_date');
            $table->enum('slot_type', ['morning', 'evening', 'custom']);
            $table->string('title');
            $table->foreignId('assigned_playlist_id')->nullable()->constrained('playlists')->nullOnDelete();
            $table->foreignId('assigned_episode_id')->nullable()->constrained('playlist_episodes')->nullOnDelete();
            $table->enum('status', ['pending', 'in_progress', 'completed', 'missed', 'rescheduled'])->default('pending');
            $table->timestamp('scheduled_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'session_date', 'slot_type']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_sessions');
    }
};
