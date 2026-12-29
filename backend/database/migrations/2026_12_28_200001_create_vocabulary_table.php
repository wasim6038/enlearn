<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vocabulary', function (Blueprint $table) {
            $table->id();
            $table->string('word', 120)->index();
            $table->string('hindi_meaning');
            $table->string('pronunciation_ipa', 120)->nullable();
            $table->string('pronunciation_audio_url')->nullable();
            $table->string('part_of_speech', 40);
            $table->text('example_sentence');
            $table->text('hindi_translation');
            $table->json('synonyms')->nullable();
            $table->json('antonyms')->nullable();
            $table->text('office_usage')->nullable();
            $table->string('category', 80)->index();
            $table->enum('difficulty_level', ['beginner', 'intermediate', 'advanced'])->default('intermediate');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['word', 'part_of_speech']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vocabulary');
    }
};
