<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vocabulary_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_vocabulary_id')->constrained('user_vocabulary')->cascadeOnDelete();
            $table->unsignedTinyInteger('quality_rating');
            $table->unsignedInteger('response_time_ms')->nullable();
            $table->text('user_sentence')->nullable();
            $table->timestamp('reviewed_at');
            $table->timestamps();

            $table->index(['user_id', 'reviewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vocabulary_reviews');
    }
};
