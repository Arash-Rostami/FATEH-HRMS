<?php

namespace Tests\Feature\Livewire\Dashboard;

use App\Enums\AppreciationSticker;
use App\Livewire\Dashboard\Profile\Appreciations;
use App\Livewire\Dashboard\Tab\Actions\SendAppreciationAction;
use App\Livewire\Dashboard\Tab\Forms\AppreciationForm;
use App\Livewire\Dashboard\Tab\Status;
use App\Models\Appreciation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AppreciationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        (require database_path('migrations/migrated/2026_09_19_000001_create_users_table.php'))->up();
        (require database_path('migrations/migrated/2026_09_19_000031_create_profiles_table.php'))->up();
        (require database_path('migrations/2026_12_05_000001_create_appreciations_table.php'))->up();
    }

    public function test_appreciation_is_visible_from_both_public_profile_histories(): void
    {
        [$sender, $recipient, $viewer] = User::factory()->count(3)->create(['type' => 'employee']);
        $form = new AppreciationForm(new Status(), 'appreciationForm');
        $form->message = '  ممنون برای همراهی  ';
        $form->sticker = 'teamwork';

        app(SendAppreciationAction::class)->execute($sender, $recipient->id, $form);

        $note = Appreciation::sole();
        $this->assertSame(AppreciationSticker::Teamwork, $note->sticker);
        $this->assertSame('ممنون برای همراهی', $note->message);

        Livewire::actingAs($viewer)->test(Appreciations::class, ['ownerId' => $recipient->id])
            ->assertSee($sender->name)
            ->call('openNote', $note->id)
            ->assertSee($note->message)
            ->assertSee($recipient->name);

        Livewire::actingAs($sender)->test(Appreciations::class)
            ->assertDontSee($recipient->name)
            ->call('chooseDirection', 'sent')
            ->assertSee($recipient->name)
            ->call('openNote', $note->id)
            ->assertSee($note->message);

        Livewire::actingAs($viewer)->test(Appreciations::class)
            ->call('openNote', $note->id)
            ->assertDontSee($note->message);
    }

    public function test_sticker_and_non_blank_message_are_required(): void
    {
        [$sender, $recipient] = User::factory()->count(2)->create(['type' => 'employee']);
        $form = new AppreciationForm(new Status(), 'appreciationForm');
        $form->message = '   ';
        $form->sticker = 'invalid';

        try {
            app(SendAppreciationAction::class)->execute($sender, $recipient->id, $form);
            $this->fail('Invalid appreciation passed validation.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('appreciationForm.message', $exception->errors());
            $this->assertArrayHasKey('appreciationForm.sticker', $exception->errors());
        }

        $this->assertDatabaseCount('appreciations', 0);
    }

    public function test_users_cannot_send_appreciation_to_themselves(): void
    {
        $sender = User::factory()->create(['type' => 'employee']);
        $form = new AppreciationForm(new Status(), 'appreciationForm');
        $form->message = 'مرسی';
        $form->sticker = 'care';

        $this->expectException(HttpException::class);

        app(SendAppreciationAction::class)->execute($sender, $sender->id, $form);
    }
}
