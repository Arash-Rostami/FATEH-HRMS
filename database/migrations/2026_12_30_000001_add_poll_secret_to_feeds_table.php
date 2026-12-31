<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('feeds', 'poll_secret')) return;

        Schema::table('feeds', function (Blueprint $table) {
            $table->json('poll_secret')->nullable()->after('poll_options');
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('feeds', 'poll_secret')) return;

        Schema::table('feeds', function (Blueprint $table) {
            $table->dropColumn('poll_secret');
        });
    }
};
