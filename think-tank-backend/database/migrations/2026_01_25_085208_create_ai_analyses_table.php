<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ai_analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publication_id')->nullable()->constrained('publications')->onDelete('set null');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->enum('analysis_type', [
                'sentiment',
                'summary',
                'keyword_extraction',
                'topic_extraction',
                'summarization',
                'trend_analysis',
                'comparative_analysis',
                'topic_modeling',
                'similarity',
                'plagiarism',
                'tag_suggestion',
                'text_improvement',
                'moderation'
            ]);
            $table->json('input_data')->nullable();
            $table->json('ai_response')->nullable();
            $table->text('summary')->nullable();
            $table->decimal('confidence_score', 5, 2)->nullable();
            $table->timestamps();

            $table->index('publication_id');
            $table->index('user_id');
            $table->index('analysis_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_analyses');
    }
};
