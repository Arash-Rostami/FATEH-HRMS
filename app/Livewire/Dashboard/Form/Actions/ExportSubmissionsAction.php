<?php

namespace App\Livewire\Dashboard\Form\Actions;

use App\Models\Form;
use App\Models\User;
use App\Services\Form\SubmissionProjection;
use App\Support\FormAccessPolicy;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportSubmissionsAction
{
    public function __construct(private readonly SubmissionProjection $projection)
    {
    }

    public function execute(Form $root, ?string $table, User $user): StreamedResponse
    {
        abort_unless(FormAccessPolicy::canExport($user), 403);

        $dataset = $this->projection->dataset($root, $table);

        abort_if($dataset === null, 404);

        return response()->streamDownload(
            fn() => $this->projection->csv($dataset),
            implode('-', array_filter(['form', $root->id, $table])) . '.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }
}
