<?php

namespace App\Http\Controllers;

use App\Livewire\Dashboard\Form\Actions\DownloadFormFileAction;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class FormFileController extends Controller
{
    public function __invoke(Request $request, DownloadFormFileAction $action, string $id, string $file): Response
    {
        abort_if(tenantOff('forms'), 404);

        try {
            $response = $action->execute($request->user(), (int) $id, $file);
        } catch (RuntimeException) {
            abort(404);
        }

        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
