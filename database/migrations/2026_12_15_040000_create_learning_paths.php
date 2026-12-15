<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->json('muted_events')->nullable();
        });
        Schema::create('learning_paths', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('editor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 120);
            $table->unsignedTinyInteger('length');
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });
        Schema::create('path_steps', function (Blueprint $table): void {
            $table->foreignId('learning_path_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->primary(['learning_path_id', 'position']);
            $table->unique(['learning_path_id', 'question_id']);
        });
        Schema::create('path_progress', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learning_path_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('completed');
            $table->timestamp('updated_at');
            $table->primary(['user_id', 'learning_path_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('path_progress');
        Schema::dropIfExists('path_steps');
        Schema::dropIfExists('learning_paths');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('muted_events'));
    }
};
