<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('messages', 'reactions')) {
            Schema::table('messages', function (Blueprint $table) {
                $table->json('reactions')->nullable()->after('attachments');
            });
        }

        if (!Schema::hasColumn('messages', 'client_id')) {
            Schema::table('messages', function (Blueprint $table) {
                $table->string('client_id', 64)->nullable()->collation('utf8mb4_bin');
            });
        }

        if (!Schema::hasIndex('messages', 'messages_sender_client_unique')) {
            Schema::table('messages', function (Blueprint $table) {
                $table->unique(['sender_id', 'client_id'], 'messages_sender_client_unique');
            });
        }

        if (!Schema::hasColumn('channel_messages', 'client_id')) {
            Schema::table('channel_messages', function (Blueprint $table) {
                $table->string('client_id', 64)->nullable()->collation('utf8mb4_bin');
            });
        }

        if (!Schema::hasIndex('channel_messages', 'channel_messages_sender_client_unique')) {
            Schema::table('channel_messages', function (Blueprint $table) {
                $table->unique(['sender_id', 'client_id'], 'channel_messages_sender_client_unique');
            });
        }

        if (!Schema::hasTable('message_pins')) {
            Schema::create('message_pins', function (Blueprint $table) {
                $table->unsignedBigInteger('user_low_id');
                $table->unsignedBigInteger('user_high_id');
                $table->unsignedBigInteger('message_id');
                $table->primary(['user_low_id', 'user_high_id']);
                $table->foreign('message_id')->references('id')->on('messages')->cascadeOnDelete();
                $table->foreign('user_low_id')->references('id')->on('users')->cascadeOnDelete();
                $table->foreign('user_high_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }

        if (!Schema::hasColumn('channel_members', 'role')) {
            Schema::table('channel_members', function (Blueprint $table) {
                $table->string('role', 20)->default('member')->after('user_id');
            });
        }

        if (!Schema::hasTable('launchpads')) {
            Schema::create('launchpads', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->restrictOnDelete();
                $table->string('department_id', 10)->charset('utf8mb4')->collation('utf8mb4_unicode_ci');
                $table->foreign('department_id')->references('code')->on('departments')->cascadeOnUpdate();
                $table->string('kind', 10)->default('static');
                $table->string('title', 150);
                $table->string('description', 500)->nullable();
                $table->char('folder', 26)->nullable();
                $table->boolean('active')->default(true);
                $table->json('audience')->nullable();
                $table->json('seen_by')->nullable();
                $table->date('accessible_from')->nullable();
                $table->date('accessible_to')->nullable();
                $table->date('expire_at')->nullable();
                $table->json('settings')->nullable();
                $table->text('source')->nullable();
                $table->timestamp('refresh_due_at')->nullable()->index();
                $table->string('title_key', 150)->nullable()->virtualAs('IF(deleted_at IS NULL, title, NULL)');
                $table->softDeletes();
                $table->timestamps();
                $table->unique(['department_id', 'title_key'], 'launchpads_department_title_unique');
            });
        }

        if (!Schema::hasTable('mcp_send_receipts')) {
            Schema::create('mcp_send_receipts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('request_id', 64)->collation('utf8mb4_bin');
                $table->char('fp', 40);
                $table->unsignedBigInteger('message_id')->nullable();
                $table->timestamp('message_created_at')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->unique(['user_id', 'request_id'], 'mcp_send_receipts_user_request_unique');
            });
        }

        if (!Schema::hasTable('personal_access_tokens')) {
            Schema::create('personal_access_tokens', function (Blueprint $table) {
                $table->id();
                $table->morphs('tokenable');
                $table->text('name');
                $table->string('token', 64)->unique();
                $table->text('abilities')->nullable();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('expires_at')->nullable()->index();
                $table->timestamps();
            });
        } else {
            if (!Schema::hasIndex('personal_access_tokens', ['id'], 'primary')) {
                DB::statement('ALTER TABLE personal_access_tokens MODIFY id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY');
            } elseif (!collect(Schema::getColumns('personal_access_tokens'))->firstWhere('name', 'id')['auto_increment']) {
                DB::statement('ALTER TABLE personal_access_tokens MODIFY id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
            }

            if (!Schema::hasColumn('personal_access_tokens', 'expires_at')) {
                Schema::table('personal_access_tokens', function (Blueprint $table) {
                    $table->timestamp('expires_at')->nullable();
                });
            }

            Schema::table('personal_access_tokens', function (Blueprint $table) {
                if (!Schema::hasIndex('personal_access_tokens', ['token'], 'unique')) {
                    $table->unique('token', 'personal_access_tokens_token_unique');
                }

                if (!Schema::hasIndex('personal_access_tokens', ['tokenable_type', 'tokenable_id'])) {
                    $table->index(['tokenable_type', 'tokenable_id'], 'personal_access_tokens_tokenable_type_tokenable_id_index');
                }

                if (!Schema::hasIndex('personal_access_tokens', ['expires_at'])) {
                    $table->index('expires_at', 'personal_access_tokens_expires_at_index');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mcp_send_receipts');
        Schema::dropIfExists('launchpads');

        if (Schema::hasColumn('channel_members', 'role')) {
            Schema::table('channel_members', function (Blueprint $table) {
                $table->dropColumn('role');
            });
        }

        Schema::dropIfExists('message_pins');

        if (Schema::hasIndex('channel_messages', 'channel_messages_sender_client_unique')) {
            Schema::table('channel_messages', function (Blueprint $table) {
                $table->dropUnique('channel_messages_sender_client_unique');
            });
        }

        if (Schema::hasColumn('channel_messages', 'client_id')) {
            Schema::table('channel_messages', function (Blueprint $table) {
                $table->dropColumn('client_id');
            });
        }

        if (Schema::hasIndex('messages', 'messages_sender_client_unique')) {
            Schema::table('messages', function (Blueprint $table) {
                $table->dropUnique('messages_sender_client_unique');
            });
        }

        if (Schema::hasColumn('messages', 'client_id')) {
            Schema::table('messages', function (Blueprint $table) {
                $table->dropColumn('client_id');
            });
        }

        if (Schema::hasColumn('messages', 'reactions')) {
            Schema::table('messages', function (Blueprint $table) {
                $table->dropColumn('reactions');
            });
        }
    }
};
