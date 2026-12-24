<?php

namespace App\Models;

use App\Enums\UserType;
use App\Models\Concerns\HasUser;
use App\Models\Concerns\HasMenuState;
use App\Services\Cache\ModelCacheVersion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Models\Concerns\HasNotifyEvents;

class EnergyTest extends Model
{
    use HasUser,
        HasFactory,
        HasMenuState,
        HasNotifyEvents;

    public static function notifyExcept(): array
    {
        return ['mind_score', 'emotion_score', 'physique_score', 'soul_score', 'overall_score', 'answers'];
    }

    public static function notifyFields(): array
    {
        return ['user_id' => 'user', 'month_index' => 'number'];
    }

    protected $fillable = [
        'user_id',
        'mind_score',
        'emotion_score',
        'physique_score',
        'soul_score',
        'overall_score',
        'answers',
        'month_index',
        'completed_at',
    ];

    public function stateParticipants(?string $event = null): array
    {
        return [$this->user_id, $this->getOriginal('user_id')];
    }

    public static function getAverageScoresByDepartment(bool $lastMonth = false): Collection
    {
        return static::query()
            ->when($lastMonth, fn($q) => $q->where('completed_at', '>=', now()->subDays(30)))
            ->join('users', 'energy_tests.user_id', '=', 'users.id')
            ->where('users.type', '!=', UserType::Guest->value)
            ->leftJoin('profiles', 'users.id', '=', 'profiles.user_id')
            ->leftJoin('departments', 'profiles.department_id', '=', 'departments.code')
            ->select(
                DB::raw('COALESCE(NULLIF(departments.description, ""), departments.name, departments.code, "Unknown") as department'),
                DB::raw('ROUND(AVG(energy_tests.overall_score), 2) as average_score')
            )
            ->groupBy('departments.description', 'departments.name', 'departments.code', 'profiles.department_id')
            ->orderBy('department')
            ->pluck('average_score', 'department');
    }

    public static function getAverageScoresForUser(int $userId): array
    {
        return Cache::remember(
            ModelCacheVersion::key(self::class, "user_averages.{$userId}"),
            now()->addHour(),
            function () use ($userId): array {
                $row = static::query()
                    ->where('user_id', $userId)
                    ->selectRaw('
                    COUNT(*) AS records_count,
                    COALESCE(AVG(mind_score),0) AS mind_avg,
                    COALESCE(AVG(emotion_score),0) AS emotion_avg,
                    COALESCE(AVG(physique_score), 0) AS physique_avg,
                    COALESCE(AVG(soul_score),     0) AS soul_avg,
                    COALESCE(AVG(overall_score),  0) AS overall_avg
                ')
                    ->first();

                return [
                    'records_count' => (int)$row->records_count,
                    'overall' => round((float)$row->overall_avg, 1),
                    'categories' => [
                        'physique' => round((float)$row->physique_avg, 1),
                        'emotion' => round((float)$row->emotion_avg, 1),
                        'mind' => round((float)$row->mind_avg, 1),
                        'soul' => round((float)$row->soul_avg, 1),
                    ],
                ];
            }
        );
    }

    public static function canSubmit(int $userId, bool $lock = false): bool
    {
        $query = static::where('user_id', $userId)
            ->where('completed_at', '>=', now()->subDays(25));

        return !($lock ? $query->lockForUpdate() : $query)->exists();
    }


    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'completed_at' => 'datetime',
        ];
    }
}
