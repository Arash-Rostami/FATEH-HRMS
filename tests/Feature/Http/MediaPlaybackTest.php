<?php

namespace Tests\Feature\Http;

use App\Http\Controllers\MediaNoteController;
use App\Http\Controllers\MediaProgressController;
use App\Models\Department;
use App\Models\KnowledgeProgress;
use App\Models\Media;
use App\Models\MediaNote;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class MediaPlaybackTest extends TestCase
{
    private User $viewer;

    private Media $episode;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useMysql();
        DB::beginTransaction();
        DB::connection()->setTransactionManager(new class extends DatabaseTransactionsManager {
            public function afterCommitCallbacksShouldBeExecuted($level)
            {
                return $level <= 1;
            }
        });

        Department::firstOrCreate(['code' => 'KMDA'], ['name' => 'KMDA', 'description' => '']);
        Department::firstOrCreate(['code' => 'KMDB'], ['name' => 'KMDB', 'description' => '']);
        $this->viewer = User::factory()->create(['status' => 'active', 'role' => 'user']);
        Profile::factory()->create(['user_id' => $this->viewer->id, 'department_id' => 'KMDA']);

        $series = Media::factory()->series()->create(['departments' => null, 'active' => true]);
        $this->episode = Media::factory()->create([
            'parent_id' => $series->id,
            'user_id' => $series->user_id,
            'duration_seconds' => 100,
            'active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    private function useMysql(): void
    {
        $env = base_path('.env');
        if (is_file($env)) {
            $vals = [];
            foreach (explode("\n", (string) file_get_contents($env)) as $line) {
                if (preg_match('/^\s*(DB_HOST|DB_PORT|DB_DATABASE|DB_USERNAME|DB_PASSWORD)\s*=\s*(.*)$/', $line, $m)) {
                    $vals[$m[1]] = trim(preg_replace('/\s+#.*$/', '', trim($m[2])), "\"' \t");
                }
            }
            $map = ['DB_HOST' => 'host', 'DB_PORT' => 'port', 'DB_DATABASE' => 'database', 'DB_USERNAME' => 'username', 'DB_PASSWORD' => 'password'];
            foreach ($map as $envKey => $cfgKey) {
                if (isset($vals[$envKey])) {
                    config(['database.connections.mysql.' . $cfgKey => $vals[$envKey]]);
                }
            }
        }
        DB::purge('mysql');
        config(['database.default' => 'mysql']);
    }

    public function test_a_non_string_token_is_a_419_on_both_controllers(): void
    {
        foreach ([MediaProgressController::class => '/media/progress', MediaNoteController::class => '/media/notes'] as $controller => $uri) {
            foreach ([['x'], null, 123, ''] as $token) {
                $request = Request::create($uri, 'POST', ['_token' => $token, 'items' => [], 'action' => 'delete', 'id' => 1]);
                $request->headers->set('Accept', 'application/json');
                $session = $this->app['session.store'];
                $session->start();
                $request->setLaravelSession($session);
                $request->setUserResolver(fn () => $this->viewer);

                $this->assertSame(419, $this->app->make($controller)($request)->getStatusCode());
            }
        }
    }

    public function test_note_delete_needs_a_positive_integer_id(): void
    {
        $note = MediaNote::create(['user_id' => $this->viewer->id, 'media_id' => $this->episode->id, 'position' => 1, 'body' => 'x']);

        foreach ([['action' => 'delete'], ['action' => 'delete', 'id' => 0], ['action' => 'delete', 'id' => -3], ['action' => 'delete', 'id' => 'abc'], ['action' => 'delete', 'id' => [1]]] as $payload) {
            $response = $this->invoke(MediaNoteController::class, '/media/notes', $payload, $this->viewer, true);
            $this->assertSame(422, $response->getStatusCode());
            $this->assertSame('invalid', json_decode($response->getContent(), true)['reason']);
        }

        $this->assertNotNull(MediaNote::find($note->id));
        $this->assertSame(204, $this->invoke(MediaNoteController::class, '/media/notes', ['action' => 'delete', 'id' => 999999999], $this->viewer, true)->getStatusCode());
        $this->assertSame(204, $this->invoke(MediaNoteController::class, '/media/notes', ['action' => 'delete', 'id' => $note->id], $this->viewer, true)->getStatusCode());
        $this->assertNull(MediaNote::find($note->id));
    }

    public function test_progress_controller_answers_json_and_never_redirects(): void
    {
        $this->assertSame(401, $this->invoke(MediaProgressController::class, '/media/progress', ['items' => []], null, true)->getStatusCode());
        $this->assertSame(419, $this->invoke(MediaProgressController::class, '/media/progress', ['items' => []], $this->viewer, false)->getStatusCode());
        $this->assertSame(422, $this->invoke(MediaProgressController::class, '/media/progress', ['items' => 'bad'], $this->viewer, true)->getStatusCode());

        $ok = $this->invoke(MediaProgressController::class, '/media/progress', [
            'items' => [$this->item(8, 8)],
        ], $this->viewer, true);

        $this->assertSame(204, $ok->getStatusCode());
        $this->assertFalse($ok->isRedirection());
        $this->assertSame(8, $this->progress()->position);
    }

    public function test_notes_controller_returns_the_created_note_as_json(): void
    {
        $created = $this->invoke(MediaNoteController::class, '/media/notes', [
            'action' => 'add',
            'media_id' => $this->episode->id,
            'position' => 4,
            'body' => 'لحظه',
        ], $this->viewer, true);

        $this->assertSame(201, $created->getStatusCode());
        $this->assertFalse($created->isRedirection());
        $payload = json_decode($created->getContent(), true);
        $this->assertSame('لحظه', $payload['body']);
        $this->assertSame(4, $payload['position']);
        $this->assertArrayNotHasKey('file_path', $payload);

        $deleted = $this->invoke(MediaNoteController::class, '/media/notes', [
            'action' => 'delete',
            'id' => $payload['id'],
        ], $this->viewer, true);

        $this->assertSame(204, $deleted->getStatusCode());
    }

    public function test_notes_controller_tells_cap_from_invalid_refusals(): void
    {
        config(['media.notes_max' => 1]);
        $payload = ['action' => 'add', 'media_id' => $this->episode->id, 'position' => 1, 'body' => 'اول'];

        $this->assertSame(201, $this->invoke(MediaNoteController::class, '/media/notes', $payload, $this->viewer, true)->getStatusCode());

        $capped = $this->invoke(MediaNoteController::class, '/media/notes', $payload, $this->viewer, true);
        $this->assertSame(422, $capped->getStatusCode());
        $this->assertSame('cap', json_decode($capped->getContent(), true)['reason']);
        $this->assertSame(1, MediaNote::query()->where('user_id', $this->viewer->id)->where('media_id', $this->episode->id)->count());

        $invalid = $this->invoke(MediaNoteController::class, '/media/notes', ['body' => ''] + $payload, $this->viewer, true);
        $this->assertSame(422, $invalid->getStatusCode());
        $this->assertSame('invalid', json_decode($invalid->getContent(), true)['reason']);

        $hidden = Media::factory()->series()->create(['departments' => ['KMDB'], 'active' => true]);
        $secret = Media::factory()->create(['parent_id' => $hidden->id, 'user_id' => $hidden->user_id]);
        MediaNote::create(['user_id' => $this->viewer->id, 'media_id' => $secret->id, 'position' => 1, 'body' => 'x']);

        foreach ([
            ['media_id' => $secret->id] + $payload,
            ['media_id' => $hidden->id] + $payload,
            ['body' => str_repeat('م', 501)] + $payload,
            ['body' => ['x']] + $payload,
        ] as $refused) {
            $response = $this->invoke(MediaNoteController::class, '/media/notes', $refused, $this->viewer, true);
            $this->assertSame(422, $response->getStatusCode());
            $this->assertSame('invalid', json_decode($response->getContent(), true)['reason']);
        }
    }

    private function item(int $position, int $last, bool $completed = false, ?int $duration = 100): array
    {
        return [
            'type' => 'media',
            'id' => $this->episode->id,
            'position' => $position,
            'last_position' => $last,
            'completed' => $completed,
            'duration' => $duration,
        ];
    }

    private function progress(): KnowledgeProgress
    {
        return KnowledgeProgress::query()->where('user_id', $this->viewer->id)->where('media_id', $this->episode->id)->firstOrFail();
    }

    private function invoke(string $controller, string $uri, array $payload, ?User $user, bool $withToken): Response
    {
        $request = Request::create($uri, 'POST', $payload);
        $request->headers->set('Accept', 'application/json');
        $session = $this->app['session.store'];
        $session->start();
        $request->setLaravelSession($session);

        if ($withToken) {
            $request->request->set('_token', $session->token());
        }

        $request->setUserResolver(fn () => $user);

        return $this->app->make($controller)($request);
    }
}
