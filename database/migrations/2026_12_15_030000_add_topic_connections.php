<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table): void {
            $table->string('content_language', 5)->nullable()->index();
        });
        Schema::create('question_topics', function (Blueprint $table): void {
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->primary(['question_id', 'category_id']);
            $table->index(['category_id', 'question_id']);
        });
        Schema::create('topic_follows', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topic_follows');
        Schema::dropIfExists('question_topics');
        Schema::table('questions', function (Blueprint $table): void {
            $table->dropIndex(['content_language']);
            $table->dropColumn('content_language');
        });
    }
};
