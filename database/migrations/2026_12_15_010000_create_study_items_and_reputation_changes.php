<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('answer_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('source_key', 48);
            $table->string('folder', 64)->nullable();
            $table->text('note')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->string('prompt', 255)->nullable();
            $table->text('solution')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->unsignedSmallInteger('interval_days')->default(0);
            $table->unsignedInteger('reviews')->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'source_key']);
            $table->index(['user_id', 'folder', 'position']);
            $table->index(['user_id', 'due_at']);
        });

        Schema::create('reputation_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('transaction_id')->constrained('reputation_transactions')->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->integer('previous_points');
            $table->integer('delta');
            $table->timestamp('created_at');
            $table->index(['transaction_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reputation_changes');
        Schema::dropIfExists('study_items');
    }
};
