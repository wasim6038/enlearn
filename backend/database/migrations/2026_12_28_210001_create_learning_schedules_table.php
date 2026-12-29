<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('slot_type', ['morning', 'evening', 'custom']);
            $table->string('title');
            $table->time('start_time');
            $table->string('learning_category', 100);
            $table->foreignId('preferred_playlist_id')->nullable()->constrained('playlists')->nullOnDelete();
            $table->unsignedSmallInteger('target_duration_minutes')->default(20);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'slot_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_schedules');
    }
};
