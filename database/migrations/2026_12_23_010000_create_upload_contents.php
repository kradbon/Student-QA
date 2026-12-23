<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Keep the payload out of normal question, answer and leaderboard queries.
        Schema::create('upload_contents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('question_attachment_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('answer_attachment_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->mediumText('base64');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('upload_contents');
    }
};
