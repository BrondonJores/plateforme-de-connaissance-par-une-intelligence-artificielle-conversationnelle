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
        Schema::create('ai_insights', function (Blueprint $table) {
            $table->id();
            $table->enum('insight_type', ['trending_topic', 'recommendation', 'pattern_detected'])->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->json('related_publications')->nullable();
            $table->timestamp('generated_at')->useCurrent();
            $table->boolean('is_validated')->default(false);

            $table->index('insight_type');
            $table->index('is_validated');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_insights');
    }
};
