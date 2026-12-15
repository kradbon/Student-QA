<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->boolean('restore_closed')->default(false);
            $table->unsignedInteger('revision_number')->default(0);
        });
        Schema::table('answers', fn (Blueprint $table) => $table->unsignedInteger('revision_number')->default(0));
        Schema::create('post_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('answer_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('editor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('changes');
            $table->timestamp('created_at');
            $table->index(['question_id', 'answer_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_revisions');
        Schema::table('answers', fn (Blueprint $table) => $table->dropColumn('revision_number'));
        Schema::table('questions', fn (Blueprint $table) => $table->dropColumn(['restore_closed', 'revision_number']));
    }
};
