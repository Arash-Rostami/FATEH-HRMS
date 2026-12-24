<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use App\Models\Concerns\HasDepartmentHelpers;
use App\Models\Concerns\HasDmsAudience;
use App\Models\Concerns\HasDmsCountHelpers;
use App\Models\Concerns\HasMenuState;
use App\Models\Concerns\Hooks\HasDmsHooks;
use App\Models\Concerns\HasReminders;
use App\Models\Concerns\HasUserHelpers;
use App\Services\Dms\DmsKeyGrouper;
use App\Support\FileNamer;
use App\Traits\CleansAttachedFiles;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use App\Models\Concerns\HasNotifyEvents;


class DMS extends Model
{
    use HasFactory,
        HasNotifyEvents,
        HasUserHelpers,
        HasDepartmentHelpers,
        HasDmsAudience,
        HasDmsCountHelpers,
        HasMenuState,
        CleansAttachedFiles,
        HasReminders,
        HasDmsHooks;


    private static $statusMapping = [
        'live' => 'فعال',
        'under_review' => 'در حال بررسی',
        'obsolete' => 'منسوخ شده',
    ];
    private static $statusColorMapping = [
        'live' => 'text-green-500',
        'under_review' => 'text-yellow-500',
        'obsolete' => 'text-red-500',
    ];

    protected $table = 'dms';
    protected $fillable = [
        'file',
        'code',
        'version',
        'title',
        'status',
        'type',
        'owners',
        'users',
        'revision',
        'combined_read_count',
        'extra',
        'extra_files',
        'tags',
    ];

    public function departments(): Collection
    {
        if (empty($this->owners)) return new Collection();

        return Department::getCachedModels()
            ->filter(fn($model, $code) => in_array($code, $this->owners, true))
            ->values();
    }

    public function getStatusIcon()
    {
        $status = DocumentStatus::tryFrom($this->status);

        if (!$status) {
            return e($this->status);
        }

        $color = self::$statusColorMapping[$this->status] ?? 'text-gray-500';

        return '<span class="material-symbols-rounded ' . $color . '">' . $status->getMaterialIcon() . '</span>';
    }

    public function getStatusInFarsi()
    {
        return self::$statusMapping[$this->status] ?? $this->status;
    }

    public function reads(): HasMany
    {
        return $this->hasMany(Read::class, 'document_id');
    }

    public function stateParticipants(?string $event = null): array
    {
        return $event === 'updated' && array_keys($this->getChanges()) === ['combined_read_count']
            ? [(int) auth()->id()]
            : [];
    }

    public function renditions(): array
    {
        $renditions = collect([$this->file, ...($this->extra_files ?? [])])
            ->filter()
            ->unique()
            ->values()
            ->map(fn($path) => [
                'path' => $path,
                'ext' => $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION)),
                'kind' => static::renditionKind($ext),
            ]);

        $totals = $renditions->countBy('kind');
        $seen = [];

        return $renditions
            ->map(function (array $rendition) use ($totals, &$seen) {
                $kind = $rendition['kind'];
                $seen[$kind] = ($seen[$kind] ?? 0) + 1;

                return $rendition + ['n' => $seen[$kind], 'of' => $totals[$kind]];
            })
            ->all();
    }

    public function downloadNameFor(string $path): string
    {
        $rendition = collect($this->renditions())->firstWhere('path', $path);

        if (!$rendition) {
            return basename($path);
        }

        return FileNamer::download(
            $rendition['ext'],
            $this->code,
            $this->version ? 'v' . $this->version : null,
            $rendition['kind'],
            $rendition['of'] > 1 ? $rendition['n'] : null,
        );
    }

    public static function renditionKind(?string $ext): string
    {
        return match (strtolower($ext ?? '')) {
            'pdf' => 'pdf',
            'xlsx', 'xls', 'csv' => 'excel',
            'docx', 'doc' => 'word',
            default => 'file',
        };
    }

    protected function readerNamesTooltip(): Attribute
    {
        return Attribute::make(get: function (): ?string {
            $readerIds = $this->reads->pluck('user_id')->unique()->values();

            if ($readerIds->isEmpty()) {
                return null;
            }

            $names = array_filter(array_map(fn($id) => static::userNames()[$id] ?? null, $readerIds->all()));

            return implode(' ┆ ', $names) ?: null;
        });
    }

    public function scopeNonSystematic($query)
    {
        return $query->where('type', false);
    }

    public function scopeSystematic($query)
    {
        return $query->where('type', true);
    }

    public function users(): Collection
    {
        if (empty($this->users)) return new Collection();

        return once(fn() => User::whereIn('id', $this->users)->get());
    }

    private static function forgetListCaches(): void
    {
        Cache::forget('dms_document_counts');
        Cache::forget(DmsKeyGrouper::CACHE_KEY);
    }

    public static function notifyFields(): array
    {
        return [
            'status' => \App\Enums\DocumentStatus::class,
            'combined_read_count' => 'number',
        ];
    }

    protected function casts(): array
    {
        return [
            'owners' => 'array',
            'users' => 'array',
            'extra' => 'array',
            'extra_files' => 'array',
            'tags' => 'array',
            'type' => 'boolean',
        ];
    }
}
