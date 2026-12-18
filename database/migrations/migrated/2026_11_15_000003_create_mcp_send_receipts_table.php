<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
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
    }

    public function down(): void
    {
        Schema::dropIfExists('mcp_send_receipts');
    }
};
