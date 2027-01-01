<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const COLUMNS = ['form_id', 'user_id', 'status', 'submitted_at'];

    public function up(): void
    {
        if (!Schema::hasIndex('form_submissions', self::COLUMNS)) {
            Schema::table('form_submissions', fn(Blueprint $table) => $table->index(self::COLUMNS));
        }
    }
};
