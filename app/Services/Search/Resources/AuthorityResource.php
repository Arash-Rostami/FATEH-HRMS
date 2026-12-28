<?php

namespace App\Services\Search\Resources;

use App\Models\Authority;
use App\Models\Department;
use App\Services\Search\Contracts\SearchResource;
use Illuminate\Database\Eloquent\Builder;

class AuthorityResource extends SearchResource
{
    protected string $type = 'authority';
    protected string $group = 'اختیارات';
    protected string $icon = 'verified_user';
    protected string $model = Authority::class;
    protected array $columns = ['details'];
    protected ?string $subtitleField = 'details';

    protected function titleFor($row): string
    {
        return (string) Department::getCachedOptions()->get($row->department_id, $this->group);
    }

    protected function applyTokenFilter(Builder $builder, array $tokens): void
    {
        foreach ($tokens as $token) {
            $builder->search($this->like($token));
        }
    }

    protected function subtitleFor($row): string
    {
        $details = $row->details ?? [];
        $duty = is_array($details) && is_scalar($details['duty'] ?? null) ? (string) $details['duty'] : '';

        $sub = superClean($duty, 120);

        return $sub !== '' ? $sub : $this->group;
    }

    public function action($row): string
    {
        return $this->route('authority', $row->getKey());
    }
}
