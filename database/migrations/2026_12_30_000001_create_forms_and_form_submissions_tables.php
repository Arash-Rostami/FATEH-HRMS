<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('forms')) {
            Schema::create('forms', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('root_id')->nullable();
                $table->unsignedInteger('version')->nullable();
                $table->unsignedBigInteger('live_id')->nullable();
                $table->foreignId('user_id')->constrained()->restrictOnDelete();
                $table->string('title', 200);
                $table->json('definition')->nullable();
                $table->json('audience')->nullable();
                $table->json('settings')->nullable();
                $table->boolean('is_template')->default(false);
                $table->dateTime('opens_at')->nullable();
                $table->dateTime('closes_at')->nullable();
                $table->dateTime('closed_at')->nullable();
                $table->json('history')->nullable();
                $table->json('awaiting')->nullable();
                $table->unsignedInteger('lock_version')->default(0);
                $table->timestamps();
                $table->charset('utf8mb4');
                $table->collation('utf8mb4_unicode_ci');
                $table->unique(['root_id', 'version']);
                $table->unique(['root_id', 'id']);
            });

            Schema::table('forms', function (Blueprint $table) {
                $table->foreign('root_id')->references('id')->on('forms')->restrictOnDelete();
                $table->foreign('live_id')->references('id')->on('forms')->restrictOnDelete();
            });
        } elseif (!Schema::hasColumn('forms', 'awaiting')) {
            Schema::table('forms', function (Blueprint $table) {
                $table->json('awaiting')->nullable()->after('history');
            });
        }

        if (!Schema::hasTable('form_submissions')) {
            Schema::create('form_submissions', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('form_id');
                $table->unsignedBigInteger('revision_id');
                $table->foreignId('user_id')->constrained()->restrictOnDelete();
                $table->string('department_id', 10)->nullable();
                $table->string('status', 12);
                $table->string('slot_key', 70);
                $table->char('series_key', 64)->nullable();
                $table->date('report_date')->nullable();
                $table->json('awaiting')->nullable();
                $table->json('answers')->nullable();
                $table->json('carry_state')->nullable();
                $table->json('history')->nullable();
                $table->unsignedInteger('lock_version')->default(0);
                $table->dateTime('submitted_at')->nullable();
                $table->dateTime('decided_at')->nullable();
                $table->timestamps();
                $table->charset('utf8mb4');
                $table->collation('utf8mb4_unicode_ci');
                $table->foreign(['form_id', 'revision_id'])->references(['root_id', 'id'])->on('forms')->restrictOnDelete();
                $table->unique(['form_id', 'slot_key']);
                $table->index(['user_id', 'updated_at']);
                $table->index(['status', 'submitted_at']);
                $table->index(['form_id', 'status', 'report_date']);
                $table->index(['form_id', 'series_key', 'report_date']);
                $table->index(['form_id', 'user_id', 'status', 'submitted_at']);
            });
        } else {
            if (!Schema::hasColumn('form_submissions', 'carry_state')) {
                Schema::table('form_submissions', function (Blueprint $table) {
                    $table->json('carry_state')->nullable()->after('answers');
                });
            }

            if (!Schema::hasIndex('form_submissions', ['form_id', 'user_id', 'status', 'submitted_at'])) {
                Schema::table('form_submissions', function (Blueprint $table) {
                    $table->index(['form_id', 'user_id', 'status', 'submitted_at']);
                });
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('form_submissions');
        Schema::dropIfExists('forms');
    }
};
