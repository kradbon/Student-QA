<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['questions', 'answers'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name): void {
                $table->uuid('submission_key')->nullable();
                $table->boolean('uses_markdown')->default(false);
                $table->unique($name === 'questions' ? ['user_id', 'submission_key'] : ['question_id', 'user_id', 'submission_key'], $name.'_submission');
            });
        }
    }

    public function down(): void
    {
        // InnoDB may replace the implicit user FK index with questions_submission.
        if (Schema::getConnection()->getDriverName() === 'mysql' && ! Schema::hasIndex('questions', ['user_id'])) {
            Schema::table('questions', fn (Blueprint $table) => $table->index('user_id'));
        }
        foreach (['questions', 'answers'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name): void {
                $table->dropUnique($name.'_submission');
                $table->dropColumn(['submission_key', 'uses_markdown']);
            });
        }
    }
};
