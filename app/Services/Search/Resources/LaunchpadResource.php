<?php

namespace App\Services\Search\Resources;

use App\Models\Launchpad;
use App\Services\Search\Contracts\SearchResource;
use Illuminate\Database\Eloquent\Builder;

class LaunchpadResource extends SearchResource
{
    protected string $type = 'launchpad';
    protected string $group = 'پیشخوان برنامه‌ها';
    protected string $icon = 'rocket_launch';
    protected string $model = Launchpad::class;
    protected array $columns = ['title', 'description'];
    protected ?string $titleField = 'title';
    protected ?string $subtitleField = 'description';

    public function action($row): string
    {
        return 'url:' . route('launchpad', $row->kind === 'link' ? ['q' => $row->title] : ['a' => $row->getKey()], false);
    }

    protected function selectList(): string
    {
        return '`id`, `title`, `description`, `kind`';
    }

    protected function scope(Builder $query): void
    {
        $query->visibleTo(auth()->user());
    }
}
