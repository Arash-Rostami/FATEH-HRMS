<?php

namespace Tests\Feature\Enums;

use App\Enums\FormStatus;
use App\Models\Form;
use Tests\TestCase;

class FormStatusEnumTest extends TestCase
{
    public function test_status_of_a_form_follows_the_first_matching_state(): void
    {
        $live = ['live_id' => 1];

        foreach ([
            [FormStatus::Template, ['is_template' => true] + $live],
            [FormStatus::Draft, ['closed_at' => now()]],
            [FormStatus::Closed, $live + ['closed_at' => now(), 'opens_at' => now()->addDay()]],
            [FormStatus::Scheduled, $live + ['opens_at' => now()->addDay()]],
            [FormStatus::Expired, $live + ['closes_at' => now()->subDay()]],
            [FormStatus::Open, $live + ['opens_at' => now()->subDay(), 'closes_at' => now()->addDay()]],
        ] as [$expected, $attributes]) {
            $this->assertSame($expected, FormStatus::of((new Form)->forceFill($attributes)), $expected->value);
        }
    }
}
