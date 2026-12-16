<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Adding foreign keys to existing SQLite tables rebuilds them and can cascade to child rows.
        foreach (['questions', 'reports'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->unsignedBigInteger('assigned_to')->nullable();
                $table->timestamp('escalated_at')->nullable();
                $table->unsignedInteger('case_version')->default(0);
            });
        }
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('public_profile')->default(false);
            $table->boolean('mention_alerts')->default(false);
            $table->boolean('topic_alerts')->default(false);
            $table->boolean('email_challenge')->default(false);
            $table->timestamp('onboarded_at')->nullable();
        });
        Schema::table('study_items', function (Blueprint $table) {
            $table->string('hint', 500)->nullable();
            $table->boolean('share_card')->default(false);
        });
        Schema::create('retained_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('note');
            $table->timestamp('created_at');
        });
        Schema::table('learning_paths', function (Blueprint $table) {
            $table->unsignedBigInteger('previous_id')->nullable();
            $table->unsignedBigInteger('prerequisite_id')->nullable();
            $table->unsignedInteger('version')->default(1);
        });
        Schema::create('account_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('event', 64);
            $table->timestamp('created_at');
        });
        Schema::create('alert_windows', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->timestamp('sent_at');
            $table->primary(['user_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alert_windows');
        Schema::dropIfExists('account_events');
        Schema::table('learning_paths', function (Blueprint $table) {
            $table->dropColumn('previous_id');
            $table->dropColumn('prerequisite_id');
            $table->dropColumn('version');
        });
        Schema::dropIfExists('retained_notes');
        Schema::table('study_items', fn (Blueprint $t) => $t->dropColumn(['hint', 'share_card']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['public_profile', 'mention_alerts', 'topic_alerts', 'email_challenge', 'onboarded_at']));
        foreach (['questions', 'reports'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn('assigned_to');
                $table->dropColumn(['escalated_at', 'case_version']);
            });
        }
    }
};
