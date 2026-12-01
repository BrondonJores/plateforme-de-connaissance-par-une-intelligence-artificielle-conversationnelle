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
        Schema::create('publication_analytics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publication_id')->constrained('publications')->onDelete('cascade');
            $table->date('date');
            $table->integer('views')->default(0);
            $table->integer('shares')->default(0);
            $table->integer('average_read_time')->default(0);
            $table->timestamps();

            $table->unique(['publication_id', 'date']);
            $table->index('publication_id');
            $table->index('date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('publication_analytics');
    }
};
