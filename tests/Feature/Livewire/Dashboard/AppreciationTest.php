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
        $form->sticker = 'teamwork';

        app(SendAppreciationAction::class)->execute($sender, $recipient->id, $form);

        $note = Appreciation::sole();
        $this->assertSame(AppreciationSticker::Teamwork, $note->sticker);
        $this->assertSame('', $note->message);
        $note->update(['message' => 'متن قدیمی']);

        Livewire::actingAs($viewer)->test(Appreciations::class, ['ownerId' => $recipient->id])
            ->assertSee($sender->name)
            ->assertSee(AppreciationSticker::Teamwork->label())
            ->assertDontSee('متن قدیمی');

        Livewire::actingAs($sender)->test(Appreciations::class)
            ->assertDontSee($recipient->name)
            ->call('chooseDirection', 'sent')
            ->assertSee($recipient->name)
            ->assertSee(AppreciationSticker::Teamwork->label())
            ->assertDontSee('متن قدیمی');
    }

    public function test_invalid_sticker_is_rejected(): void
    {
        [$sender, $recipient] = User::factory()->count(2)->create(['type' => 'employee']);
        $form = new AppreciationForm(new Status(), 'appreciationForm');
        $form->sticker = 'invalid';

        try {
            app(SendAppreciationAction::class)->execute($sender, $recipient->id, $form);
            $this->fail('Invalid appreciation passed validation.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('appreciationForm.sticker', $exception->errors());
        }

        $this->assertDatabaseCount('appreciations', 0);
    }

    public function test_leaderboard_counts_received_and_sent_cards_separately(): void
    {
        [$sender, $recipient, $other] = User::factory()->count(3)->create(['type' => 'employee']);
        $form = new AppreciationForm(new Status(), 'appreciationForm');
        $form->sticker = 'care';

        $action = app(SendAppreciationAction::class);
        $action->execute($sender, $recipient->id, $form);
        $action->execute($sender, $other->id, $form);
        $action->execute($other, $recipient->id, $form);

        $status = new Status();
        $this->assertSame($recipient->id, $status->appreciationRanking()->first()->id);
        $this->assertEquals(2, $status->appreciationRanking()->first()->total);

        $status->rankAppreciations(false);
        $this->assertSame($sender->id, $status->appreciationRanking()->first()->id);
        $this->assertEquals(2, $status->appreciationRanking()->first()->total);
    }

    public function test_users_cannot_send_appreciation_to_themselves(): void
    {
        $sender = User::factory()->create(['type' => 'employee']);
        $form = new AppreciationForm(new Status(), 'appreciationForm');
        $form->sticker = 'care';

        $this->expectException(HttpException::class);

        app(SendAppreciationAction::class)->execute($sender, $sender->id, $form);
    }
}
