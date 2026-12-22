<?php

namespace Tests;

use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Table::configureUsing(fn (Table $table) => $table->deferLoading(false));

        config(['locks.disabled' => true]);
    }

    protected function assertQueryBudget(array $budget, array $steps): void
    {
        $counts = [];

        foreach ($steps as $name => $step) {
            if (str_starts_with($name, '_')) {
                $step();
                continue;
            }

            DB::flushQueryLog();
            DB::enableQueryLog();
            $step();
            $counts[$name] = count(DB::getQueryLog());
            DB::disableQueryLog();
        }

        $over = array_keys(array_filter($counts, fn (int $n, string $name) => $n > ($budget[$name] ?? 0), ARRAY_FILTER_USE_BOTH));

        $this->assertSame([], $over, 'queries per step: ' . json_encode($counts));
    }
}
