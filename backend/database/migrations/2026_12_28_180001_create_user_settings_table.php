<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('timezone', 64)->default('Asia/Kolkata');
            $table->time('morning_session_time')->default('09:30:00');
            $table->time('evening_session_time')->default('18:40:00');
            $table->unsignedTinyInteger('morning_reminder_offset_min')->default(5);
            $table->unsignedTinyInteger('evening_reminder_offset_min')->default(5);
            $table->unsignedSmallInteger('daily_vocab_target')->default(10);
            $table->unsignedSmallInteger('daily_listening_minutes')->default(20);
            $table->unsignedSmallInteger('daily_speaking_minutes')->default(5);
            $table->enum('difficulty_level', ['beginner', 'intermediate', 'advanced'])->default('intermediate');
            $table->json('preferred_topics')->nullable();
            $table->enum('theme', ['light', 'dark', 'system'])->default('system');
            $table->enum('explanation_language', ['hi_en', 'en'])->default('hi_en');
            $table->boolean('notifications_enabled')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_settings');
    }
};
