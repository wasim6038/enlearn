<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sentence_exercises', function (Blueprint $table) {
            $table->id();
            $table->enum('exercise_type', [
                'hi_to_en',
                'arrange_words',
                'fix_grammar',
                'fill_blank',
                'use_vocab',
                'upgrade_professional',
            ])->index();
            $table->enum('difficulty_level', ['beginner', 'intermediate', 'advanced'])->default('intermediate');
            $table->text('prompt_text');
            $table->text('original_sentence')->nullable();
            $table->json('word_bank')->nullable();
            $table->text('correct_sentence');
            $table->text('hindi_explanation');
            $table->text('grammar_explanation');
            $table->json('alternative_expressions')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sentence_exercises');
    }
};
