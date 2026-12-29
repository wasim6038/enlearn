<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('playlist_episodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('playlist_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sequence_number');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('audio_url');
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->longText('transcript')->nullable();
            $table->longText('hindi_explanation')->nullable();
            $table->enum('difficulty_level', ['beginner', 'intermediate', 'advanced'])->default('intermediate');
            $table->boolean('is_offline_allowed')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['playlist_id', 'sequence_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('playlist_episodes');
    }
};
