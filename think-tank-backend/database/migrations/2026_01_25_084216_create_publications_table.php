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
        Schema::create('publications', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('abstract')->nullable();
            $table->longText('content');
            $table->foreignId('author_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('category_id')->nullable()->constrained('categories')->onDelete('set null');
            $table->enum('status', ['draft', 'under_review', 'published', 'archived'])->default('draft');
            $table->timestamp('publish_date')->nullable();
            $table->string('cover_image')->nullable();
            $table->string('file_attachment')->nullable();
            $table->integer('views_count')->default(0);
            $table->text('ai_summary')->nullable();
            $table->json('ai_keywords')->nullable();
            $table->timestamps();

            $table->index('author_id');
            $table->index('category_id');
            $table->index('status');
            $table->index('slug');
            $table->index('publish_date');

            if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                $table->fullText(['title', 'abstract', 'content']);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('publications');
    }
};