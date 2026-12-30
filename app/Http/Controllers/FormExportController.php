<?php

namespace App\Http\Controllers;

use App\Filament\Resources\FormSubmissionResource;
use App\Livewire\Dashboard\Form\Actions\ExportSubmissionsAction;
use App\Services\Form\SubmissionProjection;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FormExportController extends Controller
{
    public function __invoke(Request $request, ExportSubmissionsAction $action, SubmissionProjection $projection, int $form): StreamedResponse
    {
        abort_unless($request->user()->canAccessPanel(Filament::getPanel('admin')) && FormSubmissionResource::canViewAny(), 403);

        $table = $request->query('table');
        $root = is_array($table) ? null : $projection->root($form);

        abort_unless($root, 404);

        return $action->execute($root, $table, $request->user());
    }
}
