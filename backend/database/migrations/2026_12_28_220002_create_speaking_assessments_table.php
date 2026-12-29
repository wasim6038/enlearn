<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('speaking_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('speaking_record_id')->constrained('speaking_records')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 50)->default('unconfigured');
            $table->unsignedTinyInteger('grammar_score')->nullable();
            $table->unsignedTinyInteger('vocabulary_score')->nullable();
            $table->unsignedTinyInteger('pronunciation_score')->nullable();
            $table->json('feedback_json')->nullable();
            $table->json('improved_sentences_json')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('speaking_assessments');
    }
};
