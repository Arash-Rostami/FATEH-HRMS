<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('feeds', 'lottery')) return;

        Schema::table('feeds', function (Blueprint $table) {
            $table->json('lottery')->nullable()->after('poll_options');
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('feeds', 'lottery')) return;

        Schema::table('feeds', function (Blueprint $table) {
            $table->dropColumn('lottery');
        });
    }
};
